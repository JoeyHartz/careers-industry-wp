# Code notes

Possible bugs, comments or words that disagree with the code, dead code and other findings, from `docs/site/src/data/code-notes.json`. By status, then file. This list holds no hashes: to see which notes the code has changed under since they were written, run `cd docs/site && npm run index && npm run coverage`.

## Open

### .github/workflows/docs.yml

- `jobs.deploy`, **comment-mismatch, open** (`docs-deploy-pending-main-cancelled`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The concurrency comment says a deploy of main is never cancelled, but a main deploy that is waiting behind a running one is cancelled when a newer push queues.

  With `cancel-in-progress: false`, GitHub doesn't stop the running deploy, but it keeps only one pending run per concurrency group and cancels the older pending one when another is queued. So with three quick pushes to `main`, the middle one's deploy is cancelled. The newest push still deploys, so the live site ends up right; only the comment overstates. The docs.yml page says this.

  Evidence: .github/workflows/docs.yml:14 comment "a deploy of main is never cancelled"; :15 group `docs-${{ github.event_name }}-${{ github.event.pull_request.number || github.ref_name }}` is `docs-push-main` for every push; :16 `cancel-in-progress` false for pushes.
- `jobs.deploy`, **question, open** (`docs-preview-alias-length`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The preview alias is worked out from the branch name without any length limit; if Cloudflare Pages shortens long branch aliases, the Access check and the preview link in the summary name a different address from the one deployed.

  To confirm against Cloudflare's documentation: Pages has been documented to truncate branch aliases (to 28 characters). If so, a long branch name gives a wrong preview link, and the Access check tests an address no deploy uses (it would still pass if the Access application covers every `*.pages.dev` subdomain, so the gate isn't weakened, but the link is wrong).

  Evidence: .github/workflows/docs.yml:69 `ALIAS="$(printf '%s' "$HEAD_REF" | tr '[:upper:]' '[:lower:]' | sed -E 's/[^a-z0-9]+/-/g; s/^-+|-+$//g')"`, added to HOSTS at :71 and checked by `node scripts/access-gate.mjs` at :74, and used at :91 for the `Preview: https://${ALIAS}.${PAGES_HOST}` summary line.

### .github/workflows/e2e-suite.yml

- `jobs.shards`, **comment-mismatch, open** (`e2e-suite-tree-same-only-if-main-unchanged`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The comment says the tested tree is the same for the pull request and its squash-merge on main; that holds only when main has not changed between the test and the merge.

  On `pull_request`, `actions/checkout` checks out GitHub's merge of the pull request into `main` as `main` was then. If `main` gets another commit before this one is merged, the squash-merge's tree differs and `plan` finds no matching `wp-tested-<tree>-newest`, so Release runs the tests again. The fallback is safe; the comments describe only the usual case. The e2e.yml page already says "when main had not changed in the meantime".

  Evidence: .github/workflows/e2e-suite.yml:45 "its git tree, the same for the pull request and its squash-merge on main"; .github/workflows/release.yml:13-15 "a pull request's run tests the code its squash-merge puts on main".

### .github/workflows/release.yml

- `jobs.plan`, **performance, open** (`release-plan-no-version-format-check`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): plan does not check VERSION's shape, so a malformed VERSION runs the checks and the whole end-to-end suite before jobs.release rejects it.

  A VERSION such as `1.6` is never released, so `plan` says publish and about an hour of end-to-end runner time (tests/e2e/shard.sh: about 3,030 seconds of tests across the six shards, plus each job's start) is spent before the release job stops with "VERSION must look like 1.2.3". Moving the same check into `plan` would fail in seconds.

  Evidence: .github/workflows/release.yml:33 `V="$(tr -d ' \n\r' < VERSION)"` then :36 `gh release view "v$V"` with no format check; the check `^[0-9]+\.[0-9]+\.[0-9]+$` is only at :83, in `jobs.release`, after `checks` and `e2e`.
- `jobs.release`, **question, open** (`release-runs-from-any-branch`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): Release can be started by hand on any branch, and then publishes that branch's code as the release.

  The `push` trigger is limited to `main`, but **Run workflow** can pick any branch. If that branch's `VERSION` isn't released yet, `plan` says publish, the checks and end-to-end tests run on that branch, and `jobs.release` tags and publishes it. `gh release create` marks a new release Latest by default (GitHub decides by date and version), so live sites would offer code that never reached `main`. It needs write access to start, and the checks still gate it. A guard such as `if: github.ref == 'refs/heads/main'` on `plan` would close it, if that is the intent.

  Evidence: .github/workflows/release.yml:8 `workflow_dispatch:` with no branch check anywhere in the file; :161 `gh release create "v$V" ... --target "$GITHUB_SHA"` (the tip of whichever branch was run); careers-industry/inc/updater.php:64 sites install from `/releases/latest`.

### careers-industry-core/assets/relationships-knowledge.js

- `drawList`, **question, open** (`knowledge-search-lost-on-reload`, found relationships phase 10, Task 4): The Knowledge screen keeps the search and the segment only in memory, so a reload (or leaving the tab and coming back) starts again with All and no search.

  The search words, the segment and how many rows show are in the script's state, not in the address or the browser's storage. Only an open page (`#kn-{id}`) survives a reload. Decide whether the search should be kept the way the tab's other state is, or left as is.

  Evidence: careers-industry-core/assets/relationships-knowledge.js, `drawList`, `show` and `address` (the address carries only `#kn-{id}`).
- `openPage`, **question, open** (`knowledge-open-missing-page-moves-no-focus`, found relationships phase 10, Task 4): `openPage()` with an ID that isn't in the loaded list shows the list and the line "That page isn’t there any more." but moves no focus.

  A `#kn-{id}` in the address for a page that has gone, or a link to one, lands on the list with the line set in the count and the focus wherever it was. The callers that need a focus (back, delete) set it themselves; this path doesn't.

  Evidence: careers-industry-core/assets/relationships-knowledge.js, `openPage` (the `!p` branch).
- `relKpFormat`, **bug, open** (`knowledge-text-empty-heading-or-item`, found relationships phase 10, Task 4): A line of just "## " or "- " in a knowledge page's text draws an empty heading or list item.

  `relKpFormat()` tests a line with `/^## /` and `/^- /` and cuts the marker, so a line of only the marker and nothing after it gives an empty `<h3></h3>` or `<li></li>`. Nothing unsafe: it is only a gap in the reading view, and a screen reader may announce an empty heading.

  Evidence: careers-industry-core/assets/relationships-knowledge.js, `relKpFormat` (the `/^## /` and `/^- /` tests).
- `segs`, **bug, open** (`knowledge-segment-count-contrast`, found relationships phase 10, Task 4): The count in each segment button ("How-to 3") is drawn with `.cic-rel__n` at reduced opacity, which gives about 3.8:1 under the test admin colour scheme, below the 4.5:1 WCAG 2.2 AA asks for text.

  The same class is used for counts elsewhere in the Relationships app. The ratio depends on the admin colour scheme in use; 3.8:1 is what the end-to-end site's scheme gives.

  Evidence: careers-industry-core/assets/relationships.css (`.cic-rel__n`); careers-industry-core/assets/relationships-knowledge.js, `segs`.

### careers-industry-core/careers-industry-core.php

- `cic_activate`, **question, open** (`activate-flush-drops-plugin-rewrites`, found batch 4 (rest of the plugin)): `flush_rewrite_rules()` in `cic_activate` saves WordPress's address rules without the plugin's own (Event pages, Pathway and Industry pages, Review Event pages, `/site-calendar.ics`), and on a re-activation nothing in the plugin saves them again, so those addresses appear to stop working until a permalink save or a base change.

  Not confirmed in a running WordPress. If it holds, clearing those three options in `cic_activate` (or in `cic_deactivate`) instead of flushing would make the next request save the full set. A first activation on a new site is unaffected, because the options are empty then.

  Evidence: careers-industry-core/careers-industry-core.php:80. The rules are added only in `init` callbacks: inc/events/routes.php:171-178 and :180-190 (flush only when option `cic_event_rewrite` differs from its signature), inc/events/calendar.php:310, inc/pathway-pages.php:184-197 (`cic_pp_rewrite`), inc/reviews/events.php:122-134 (`cic_rev_rewrite`). On the activation request the plugin's file is included after `init` (and `wp_loaded`) has fired, so none of those rules are registered when `flush_rewrite_rules` rebuilds and saves `rewrite_rules`; the collections' post types and `ci_major` have `rewrite => false` (inc/collections.php:140-190). `cic_deactivate` does not clear `cic_event_rewrite`, `cic_pp_rewrite` or `cic_rev_rewrite`, so after Deactivate then Activate the signatures still match and no later request flushes.
- `cic_activate`, **dead-code, open** (`activated-at-option-unread`, found batch 4 (rest of the plugin)): `cic_activate` writes the option `cic_activated_at` on every activation, but nothing in the repository reads it.

  Evidence: careers-industry-core/careers-industry-core.php:86; `grep -rn cic_activated_at` over the repository (outside docs/) finds only that line. (The constant `CIC_FILE`, :20, is likewise defined and never read.)
- `cic_schedule_cron`, **comment-mismatch, open** (`readme-says-jobs-refresh-every-10-min`, found batch 4 (rest of the plugin)): README.md says the job board feed refreshes every 10 minutes, but the 10-minute task reads the feed only when `cic_jobs_fresh()` is false, i.e. once the cached copy has outlived the Job Board's "Refresh every" time (15 minutes by default) or the last read failed, so with no visitors it is read about every 20 minutes.

  A visitor's request after the copy expires also schedules an immediate one-off refresh (`cic_jobs_refresh`) when a last good copy exists, so on a busy site it is closer to the cache time.

  Evidence: careers-industry-core/careers-industry-core.php:97 (`cic_cron_feeds` on `cic_10min`) and :124-126 (`if ( ! cic_jobs_fresh() ) cic_jobs_fetch( true );`); careers-industry-core/inc/jobs.php:15 (`'cache' => 15`), :52-53 (`cic_jobs_fresh`), :108 (transient lifetime = cache minutes). careers-industry-core/README.md Feeds table ("Refreshed every 10 min in the background") and Background tasks ("Every 10 minutes: the job feed refreshes").

### careers-industry-core/inc/accounts/actas.php

- `cic_actas_button`, **text-mismatch, open** (`actas-blocked-list-incomplete`, found batch 3 (Accounts)): The button's description and the file's top comment name three things nobody can do while acting, but the REST filter refuses seven.

  Staff aren't told that a student's sharing, an alum's public profile, the student information terms and agreeing to the privacy notice and terms can't be changed on someone's behalf either. The e2e test `08-security.spec.js` checks `/me/share`, `/me/public` and `/me/agree` too.

  Evidence: careers-industry-core/inc/accounts/actas.php:140 (and the header comment actas.php:3-6) name the password, two-step verification and deleting the account; actas.php:108 also refuses `/ci/v1/me/share`, `/ci/v1/me/public`, `/ci/v1/me/agree` and `/ci/v1/directory/terms`.
- `cic_actas_start`, **question, open** (`actas-start-ignores-status`, found batch 3 (Accounts)): cic_actas_start doesn't check the account's status, so a crafted form can act as a declined, suspended or removed account; only the button hides it.

  Low risk, since only an Administrator can send it with a valid `cic_actas` nonce, but the rule lives in the screen, not in the function that acts.

  Evidence: careers-industry-core/inc/accounts/actas.php:36 checks `manage_options`, existence, Administrator and self only; admin.php:806-808 shows `cic_actas_button` only for status `approved` or `pending`; the admin_init closure at actas.php:120-134 passes any `cic_actas_start` ID.
- `cic_actas_start`, **dead-code, open** (`ext-login-constant-no-effect`, found batch 3 (Accounts)): Defining CIC_EXT_LOGIN in cic_actas_start appears to have no effect: its only reader is external.php's authenticate filter, and wp_set_auth_cookie never runs that filter.

  The same holds for external.php's own definitions in `cic_ext_signin_done` and the `/me/password` route, which also sign in with `wp_set_auth_cookie`. The `authenticate` guard itself still matters for wp-login.php.

  Evidence: careers-industry-core/inc/accounts/actas.php:40-42 `define( 'CIC_EXT_LOGIN', true )`; the only check is external.php:601 inside `add_filter( 'authenticate', … )`; actas.php:53 signs in with `wp_set_auth_cookie`, which applies `attach_session_information` and `auth_cookie_expiration` but not `authenticate`. Nothing in the plugin calls `wp_signon` or `wp_authenticate`. external.php:739-743 (cic_ext_signin_done) and 1409-1411 (/me/password).

### careers-industry-core/inc/accounts/admin.php

- `cic_accounts_actions`, **question, open** (`edit-role-skips-approval-facts`, found batch 3 (Accounts)): Edit details can move an account from Pending (waiting, declined, suspended or removed) to an approved role, with status 'approved', without setting cic_approved_at and without an organization for Employer or Community Partner, unlike cic_acct_decide.

  An account approved this way is missing from the Reports measures and from Home's "new accounts" count, and a partner can hold `ci_employer` with no organization. A suspended or removed account moved back this way also keeps its `cic_prev_role`, which Reactivate (`cic_acct_suspend`) deletes and `cic_expo_kind` still reads. The screen says the change sends no email, so the silence is intended. The missing facts may not be.

  Evidence: careers-industry-core/inc/accounts/admin.php:212-219; careers-industry-core/inc/accounts/core.php:742-754 (cic_acct_decide requires an organization for partner roles and sets cic_approved_at); careers-industry-core/inc/accounts/reports.php:422 and careers-industry-core/inc/accounts/dashboard.php:211 (count by cic_approved_at).
- `cic_accounts_activity`, **question, open** (`activity-filter-misses-actions`, found batch 3 (Accounts)): The Activity log's filter lists 58 actions by hand (the four Relationships ones, the four Contact ones, touchpoint_deleted, note_deleted and task_deleted, rel_import and rel_export, plan_template_deleted and plan_template_applied, people_logged, saved_export and knowledge_deleted were added). It leaves out actions the plugin logs, including ones this file writes (details_changed, org_left, job_closed) and reactivated, org_linked, emp_decided, org_list_approved and waitlist_promoted. Those can be seen only under All activity.

  Building the list from `cic_log_label`'s keys would keep it complete.

  Evidence: careers-industry-core/inc/accounts/admin.php:871 (the list); :237, :243, :309 (this file's cic_log actions); careers-industry-core/inc/accounts/core.php:823 (reactivated); careers-industry-core/inc/accounts/orgs.php:128 (org_linked), :592 (emp_decided); careers-industry-core/inc/accounts/org-public.php:670; careers-industry-core/inc/accounts/signups.php:466.
- `cic_accounts_one`, **text-mismatch, open** (`account-activity-capped-at-50`, found batch 3 (Accounts)): The heading 'Activity (last 90 days)' sits over a query that stops at the newest 50 lines. A busy account's older lines within the 90 days are not shown, and the page doesn't say so.

  The same pattern was fixed for All accounts (the comment there says it "stopped at 500 before, without saying so").

  Evidence: careers-industry-core/inc/accounts/admin.php:844-845 (LIMIT 50, heading 'Activity (last 90 days)'); admin.php:592.
- `cic_accounts_one`, **question, open** (`status-label-classes-unstyled`, found batch 3 (Accounts)): The status labels on the account screens use the classes cic-st and cic-st--<status>, but no stylesheet has a rule for them. The badges they seem meant to be show as plain text.

  The pages describe the labels without colors because of this. Either add the rules to admin.css or drop the classes.

  Evidence: careers-industry-core/inc/accounts/admin.php:385 ('Personal email'), :661 (All accounts status), :678 (status beside the name), :1163 (checked-in tick); `grep -rn cic-st` finds the classes only in admin.php; no stylesheet in careers-industry-core/assets/ has a rule for them.
- `cic_signups_page`, **question, open** (`checkin-resubmits-on-refresh`, found batch 3 (Accounts)): The Check in and Undo forms are handled while the page is drawn, not redirected with a one-time notice like the other staff forms. Refreshing the page after Check in sends the form again, saves a new check-in time and writes another checked_in log line.

  It does little harm, since the person stays checked in, but the time changes and the log gets a duplicate line.

  Evidence: careers-industry-core/inc/accounts/admin.php:1048-1050 (handled in the page, no redirect); careers-industry-core/inc/accounts/signups.php:730-733 (overwrites checked_in, logs again); careers-industry-core/inc/helpers.php:276-279 and careers-industry-core/inc/admin-menu.php:261-264 (the 1.21.0 pattern that stops a refresh from repeating an action).

### careers-industry-core/inc/accounts/alumni.php

- `cic_alum_missing`, **comment-mismatch, open** (`alum-missing-docblock-says-string`, found batch 3 (Accounts)): The docblock says the function returns `''` when the profile is complete. It returns an array of missing parts, which is empty when the profile is complete.

  Evidence: careers-industry-core/inc/accounts/alumni.php:40 ("What's missing before an alum can go public: '' when complete."), 43 (`$m = [];`), 56 (`return $m;`). Callers treat the result as an array: alumni.php:284-285 (`implode( ', ', $m )`), accounts/admin.php:815, accounts/rest.php:180.
- `cic_photo_store`, **question, open** (`photo-metadata-imagick`, found batch 3 (Accounts)): The comment says re-saving as JPEG drops camera metadata, but the function has no step of its own that removes metadata. It relies on WordPress's image editor (GD or Imagick, chosen by the host), whose code isn't in this repository, so the claim is unconfirmed.

  Worth confirming on the production host: upload a photo with GPS EXIF data and check that the served file has none. A public photo can be fetched by anyone.

  Evidence: careers-industry-core/inc/accounts/alumni.php:131 ("re-saved as JPEG (drops camera metadata)"), 147-154 (`wp_get_image_editor`, `crop( …, 600, 600 )`, `set_quality`), 164 (`save`). Nothing in the function calls a strip step.
- `cic_photo_url`, **question, open** (`public-photo-cached-after-private`, found batch 3 (Accounts)): A public profile's photo is served with `Cache-Control: public, max-age=86400`, and its address changes only when the photo changes. After an alum makes the profile private, browsers and shared caches may keep serving the photo for up to a day.

  Question for the owner: is a lag of up to a day acceptable after a profile is made private? The alternatives are serving the photo as `private`, or putting the public state into `v`.

  Evidence: careers-industry-core/inc/accounts/alumni.php:66 (`v` is the md5 of the file name only), 125 (`public, max-age=86400` while public), 116 (later requests are refused, but nothing asks a cached copy).

### careers-industry-core/inc/accounts/convert.php

- `cic_accounts_graduating`, **text-mismatch, open** (`graduating-missing-includes-unconfirmed`, found batch 3 (Accounts)): The Graduating tab heads the `missing` list "No personal email yet" and says everyone "with a personal email" converts, but `missing` also holds students whose personal email is not confirmed, and only confirmed ones convert; the run's log line, the Settings label and the reminder email say the same.

  Staff could think a listed senior has never added an email when they only need to open the confirmation link, and the "Email them a reminder now" button (`cic_convert_actions`, `remind`) sends those seniors a reminder to add an address they already added.

  Evidence: careers-industry-core/inc/accounts/convert.php:30 (ready needs `cic_pemail_confirmed`), convert.php:236 ('everyone with a personal email becomes an Alumni account automatically'), convert.php:253 ('No personal email yet'), convert.php:169 ('without a personal email'); admin.php:894 ('Convert graduating seniors with a personal email'); the reminder `alumni_add_personal_email` (seniors.php:35) says 'Add a personal email'.
- `cic_convert_actions`, **question, open** (`graduating-remind-no-limit`, found batch 3 (Accounts)): "Email them a reminder now" queues `alumni_add_personal_email` to every missing senior on each press, with no cap and without setting `cic_senior_mailed`, so repeated presses (or a press the same month as the cron reminder) email students again.

  Evidence: careers-industry-core/inc/accounts/convert.php:213-228 (loop over `cic_seniors()['missing']`, `cic_email_queue` each time); compare seniors.php:54-68 `cic_seniors_daily`, which skips anyone whose `cic_senior_mailed` is this month and sets it after sending.
- `cic_convert_run`, **question, open** (`convert-runs-once-a-year`, found batch 3 (Accounts)): `cic_convert_last` records the year on every run, even when nobody converted and whoever started it, so the daily June code converts at most once a year, and not at all in a year when staff pressed "Convert all" earlier; seniors who confirm their personal email afterwards stay students until staff convert them. Is that intended?

  The file's header says seniors without a personal email stay students so an Administrator can handle them later, which may cover the late-confirmer case, but not the early staff run cancelling June.

  Evidence: careers-industry-core/inc/accounts/convert.php:158-168 (option saved with `year` always); convert.php:190-194 (daily code returns when `$last['year'] === $y`); convert.php:210-211 (staff's `all` calls the same `cic_convert_run`); convert.php:264 ('Normally this runs by itself in June. Run it early only if you’re sure') does not say the June run is then skipped.
- `cic_convert_to_alumni`, **question, open** (`convert-wp-email-change-notice`, found batch 3 (Accounts)): Changing the account's email with `wp_update_user` makes WordPress send its own "Email Changed" notice to the old NetID address at every conversion, directly and outside the mail queue; nothing in the plugin turns `send_email_change_email` off. Is that wanted?

  In June the conversion run sends one such WordPress email per converted senior synchronously, besides the queued `alumni_welcome`.

  Evidence: careers-industry-core/inc/accounts/convert.php:81-86 (`wp_update_user( [ 'ID' => $uid, 'user_email' => $email ] )`); `grep -rn 'send_email_change_email' careers-industry careers-industry-core` finds nothing (only the e2e mu-plugin hooks `pre_wp_mail`).
- `cic_seniors`, **comment-mismatch, open** (`seniors-docblock-omits-confirmation`, found batch 3 (Accounts)): The file header and cic_seniors' docblock say a senior with a personal email is converted ("ready"), but cic_seniors and cic_convert_to_alumni also require the personal email to be confirmed.

  Addresses saved before confirmation existed (no `cic_pemail_ok` meta) still count as confirmed, by design (`cic_pemail_confirmed`).

  Evidence: convert.php header: "In June, every senior with a personal email becomes an Alumni account ... Seniors without a personal email stay as students"; cic_seniors docblock: "split into ready (personal email) and missing". Code: ready only when `cic_pemail_confirmed( $u->ID )`; cic_convert_to_alumni returns WP_Error "They haven't confirmed their personal email yet".

### careers-industry-core/inc/accounts/core.php

- `cic_acct_install_roles`, **dead-code, open** (`kind-capabilities-never-checked`, found batch 3 (Accounts)): The capabilities cic_student, cic_faculty, cic_partner and cic_alumni, and the Administrator's cic_manage_accounts, are granted, but nothing in the theme or plugin ever checks them.

  The kind of account comes from the role, through `cic_user_kind`. `cic_manage_accounts` is also in the uninstall list `CIC_WIPE_CAPS`, which removes it and does not check it. The other six capabilities (`cic_events`, `cic_track_jobs`, `cic_submit_jobs`, `cic_propose`, `cic_directory`, `cic_invite`) are checked in rest.php, perms.php, directory.php, invites.php, external.php and events/store.php.

  Evidence: Granted at careers-industry-core/inc/accounts/core.php:129, 137, 148, 159, 170 and 184. `grep -rn "'cic_student'\|'cic_faculty'\|'cic_partner'\|'cic_alumni'\|cic_manage_accounts" careers-industry careers-industry-core tests dev` finds cic_student, cic_faculty, cic_partner and cic_alumni only in core.php; cic_manage_accounts also in inc/uninstall-wipe.php:20.
- `cic_acct_retention`, **question, open** (`acct-daily-drifts-after-daylight-saving`, found batch 9 (Learn lessons: parts 1–4 and 6)): `cic_acct_daily` is first scheduled for 7:00 am Chicago time, then repeats on WordPress's fixed `daily` interval of 86,400 seconds. After a daylight-saving change, the daily task (Event reminders, senior reminders, `cic_rev_remind`, retention) runs at 6:00 or 8:00 am Central until it is scheduled again. Is the 7 am time meant to hold?

  The scheduler is an anonymous `init` function, so this note sits on `cic_acct_retention`, which the daily task runs. Its comment ("7:00 am Central tomorrow (or today if still before 7)") describes only the first run. The Expo's daily task does the same, but its doc comment already says "WordPress's daily interval can drift from it".

  Evidence: careers-industry-core/inc/accounts/core.php:504-519 (wp_schedule_event( $d->getTimestamp(), 'daily', 'cic_acct_daily' )), 523-538 (the cic_acct_daily handler); careers-industry-core/inc/expo/program.php:1142, 1151-1163.
- `cic_acct_retention`, **performance, open** (`retention-deletes-user-data-twice`, found batch 3 (Accounts)): For each expired declined account, the clean-up calls cic_acct_delete_user_data itself and then wp_delete_user. wp_delete_user fires delete_user, whose closure in this file calls cic_acct_delete_user_data again, so all its deletes and both Expo erasers run twice per account. The direct first call also deletes the Expo Attendee rows before inc/privacy.php's delete_user function can take them under each Expo's lock.

  WordPress's `wp_delete_user` calls `do_action( 'delete_user', … )` before deleting. The second pass finds nothing to delete, but `cic_expo_erase_person` and `cic_expo_erase_after` look up and lock each Expo again. The comment in the `delete_user` closure says the privacy eraser takes the attendee rows under the lock first. That holds for other deletions, because privacy.php hooks `delete_user` at priority 5, but not here.

  Evidence: careers-industry-core/inc/accounts/core.php:572-573 (cic_acct_delete_user_data( $uid ); wp_delete_user( $uid );), core.php:597 (the comment), core.php:611-617 (add_action( 'delete_user', … cic_acct_delete_user_data( $uid ); cic_log( 'deleted', $uid ); )); expo/program.php:446 (cic_expo_erase_person); expo/survey.php:1006 (cic_expo_erase_after); privacy.php:1154-1173.
- `cic_log`, **dead-code, open** (`log-detail-encoded-twice`, found batch 3 (Accounts)): The first line of the function already turns `$detail` into a string, so the second `is_string( $detail ) ? $detail : wp_json_encode( $detail )` in the insert always takes its first branch.

  It does no harm, and one of the two can go.

  Evidence: careers-industry-core/inc/accounts/core.php:336 ($detail = is_string( $detail ) ? $detail : wp_json_encode( $detail );) and core.php:348 (the same test again).
- `cic_log_label`, **text-mismatch, open** (`log-actions-without-labels`, found batch 3 (Accounts)): Several actions that other files log have no label, so the Activity log, its filter and the dashboard show staff the raw key. Examples: rev_shift, rev_event, advising_move_undo_failed, expo_survey_sent, expo_survey_reminded, expo_survey_failed, expo_returns_sent, expo_returns_failed, expo_cancelled, expo_day_before, expo_review, expo_places, expo_reg_create, expo_reg_update, expo_pitch_create and expo_pitch_resubmit, plus the expo_reg_*, expo_reg_pay_* and expo_pitch_* keys built at run time.

  For example, the advising move route writes `advising_move_undo_failed` when it can't release its new time, and `cic_log_label` has only `advising_cancelled` and `advising_moved` among the advising keys, so `?? $action` falls back to the key, which the account dashboard then shows. `dev/checks.php` checks labels only for the actions the org*.php files log.

  Evidence: The labels are at careers-industry-core/inc/accounts/core.php:375-473, and the function falls back to the key at :474. Unlabeled keys are logged in reviews/lifecycle.php:106 and expo/review.php:250 (rev_shift), events/booking.php:98, 214, 224, 318 and events/lifecycle.php:640 (rev_event, rev_shift), accounts/manage.php:208 (advising_move_undo_failed), expo/survey.php, expo/returns.php, expo/day.php, expo/myexpo.php, expo/registrations.php and expo/pitches.php. accounts/dashboard.php:238 shows the label. dev/checks.php:1078-1086.
- `cic_user_kind`, **comment-mismatch, open** (`user-kind-docblock-misses-kinds`, found batch 3 (Accounts)): The docblock says the function returns admin, student, faculty, pending or '', but it also returns employer, community and alumni.

  Evidence: careers-industry-core/inc/accounts/core.php:244 (docblock) vs core.php:260-268 (returns 'employer', 'community', 'alumni').
- `cic_user_status`, **comment-mismatch, open** (`user-status-docblock-misses-statuses`, found batch 3 (Accounts)): The docblock says pending | approved | declined, but the function also returns unverified, suspended and removed from `cic_status`, and '' when there is no such account.

  Evidence: careers-industry-core/inc/accounts/core.php:275 (docblock) vs core.php:279 (return '') and core.php:287 (in_array( $s, [ 'declined', 'unverified', 'suspended', 'removed' ] )).

### careers-industry-core/inc/accounts/directory.php

- `cic_dir_viewer`, **comment-mismatch, open** (`directory-admins-skip-terms`, found batch 3 (Accounts)): The comment says the directory is for approved faculty, partners, alumni and Administrators "(who have also agreed to the terms)", but any account with manage_options gets in without having agreed.

  The behavior looks intended, since the account page also lets an Administrator in without asking. If so, the comment (and the perms.php safeguard wording) should say Administrators don't need to agree. If not, the code is too lenient.

  Evidence: careers-industry-core/inc/accounts/directory.php:31 (comment) vs :36 `return ! $need_terms || cic_student_terms_ok( $uid ) || user_can( $uid, 'manage_options' );`. careers-industry/assets/js/account.js:1143 also treats kind `admin` as agreed. perms.php:5-6 lists "after the viewer agrees to the student information terms" as a safeguard fixed in code.

### careers-industry-core/inc/accounts/external.php

- `cic_ext_create`, **question, open** (`join-invite-role-error-on-email-field`, found batch 3 (Accounts)): When an invitation is for a different kind of account, the Join route shows `cic_invite_allows`' message ("This invitation is for a … account.") under the email field, not the role field.

  Evidence: careers-industry-core/inc/accounts/external.php:925-927 (`$e['email'] = $why` for any invitation mismatch); careers-industry-core/inc/accounts/invites.php:44-46 (the role mismatch message).
- `cic_ext_create`, **question, open** (`join-login-is-email-length-and-cleaning`, found batch 3 (Accounts)): The account's login name is its email address, but Join checks only `is_email`. `wp_insert_user` refuses a login over 60 characters, and the visitor then sees "Your account couldn’t be created. Username may not be longer than 60 characters." That message is about a username they never chose.

  `wp_insert_user` refuses a `user_login` over 60 characters with `user_login_too_long`, and the route adds WordPress's message after its own. WordPress also cleans the login strictly (`sanitize_user( …, true )` keeps only letters, digits, space, `_`, `.`, `-` and `@`), so an address with `+` gets a login without it. If that cleaned login already belongs to another account, the visitor sees "Sorry, that username already exists!". That answer also tells them that the other address has an account, which is the thing the duplicate check tries to hide.

  Evidence: careers-industry-core/inc/accounts/external.php:391 (user_login = email), 897 (is_email only), 947-952 (the error message is added to the answer).
- `cic_ext_ready_for_review`, **question, open** (`confirmed-without-2fa-never-cleaned`, found batch 3 (Accounts)): An account that confirmed its email but never set up two-step verification stays `unverified` for good. The daily clean-up deletes only unconfirmed accounts, and it looks at only the first 200 `unverified` accounts, so these accounts can crowd out older unconfirmed sign-ups.

  The `cic_acct_daily` callback asks `get_users` for 200 IDs with role `ci_pending` and status `unverified`, in the default order (by login). It deletes only those with no `cic_email_ok` that joined more than 7 days ago. Confirmed accounts with no two-step verification are never deleted and never reach `pending`. Once 200 or more of them sort first, the unconfirmed sign-ups after them are never looked at.

  Evidence: careers-industry-core/inc/accounts/external.php:1527-1550 (the clean-up); external.php:458 (ready_for_review needs a 2FA method).
- `cic_link_make`, **comment-mismatch, open** (`link-section-comment-reset-30-min`, found batch 3 (Accounts)): The section comment above the one-time link functions says a password reset link lasts 30 minutes, but reset links last `CIC_PW_LINK_TTL`, which is 2 hours.

  The comment reads "One-time links (email verification 24 h, 2FA reset 30 min, password reset 30 min)". `/auth/forgot` calls `cic_link_make( $u->ID, 'pw', CIC_PW_LINK_TTL )`, and `dev/checks.php` checks that `CIC_PW_LINK_TTL` is 7200. The `/auth/forgot` route's comment ("2 hours, works once") and the email `signin_password_reset` ("The link works once, for 2 hours.") agree with the constant, whose own comment explains the 2 hours (long enough to arrive through the mail queue). The 24 h and 2FA 30 min parts of the section comment are right.

  Evidence: careers-industry-core/inc/accounts/external.php:300 (comment), 315 (CIC_PW_LINK_TTL = 2 hours), 798 (email body), 1330 (cic_link_make with CIC_PW_LINK_TTL); dev/checks.php:2415.
- `cic_link_make`, **question, open** (`reset-link-can-expire-in-mail-queue`, found batch 9 (Learn lessons: parts 1–4 and 6)): A password reset link lasts 2 hours from when `/auth/forgot` makes it, but its email waits in the mail queue until WP-Cron runs. On a site with no visits and no server cron, the email can arrive after the link has expired.

  `/auth/forgot` (an anonymous route callback) calls `cic_link_make( $u->ID, 'pw', CIC_PW_LINK_TTL )`, which sets `exp` to time() + 2 hours, then queues `signin_password_reset` with `cic_email_queue`. The constant's comment says 2 hours is "long enough to arrive through the mail queue behind other mail", which holds only while WP-Cron runs. The plugin README calls a server cron optional unless `DISABLE_WP_CRON` is set ("makes the timing exact on a site that gets very little traffic"). Worth asking whether low-traffic hours (overnight) matter here.

  Evidence: careers-industry-core/inc/accounts/external.php:302-315 (cic_link_make, CIC_PW_LINK_TTL), 1329-1346 (/auth/forgot queues the email); careers-industry-core/inc/accounts/core.php:493-510 (cic_acct_mailq every 5 minutes via WP-Cron); careers-industry-core/README.md:251.
- `cic_mail_h`, **dead-code, open** (`mail-heading-helper-unused`, found batch 3 (Accounts)): `cic_mail_h` is never called. The emails get their headings from a paragraph that starts with `# `, which `emails.php` styles the same way.

  Evidence: grep for `cic_mail_h` across careers-industry, careers-industry-core, dev, tests and tools finds only its definition at careers-industry-core/inc/accounts/external.php:41. careers-industry-core/inc/emails.php:121-122 makes the identical heading.
- `cic_mail_system`, **question, open** (`system-emails-reply-without-reply-to`, found batch 3 (Accounts)): Several system emails tell the owner to "reply to this email", but `cic_mail_system` sets no From or Reply-To header. A reply goes to whatever sender WordPress or a mail plugin on the server uses, which may not reach Industry Relations.

  `cic_mail_system` passes only `Content-Type` to `wp_mail`, and nothing in the repository filters `wp_mail_from`. Without a mail plugin that forces a From address, WordPress's default sender is used. (The dashboard recommends an SMTP plugin such as WP Mail SMTP, which may set one.) `signin_password_changed`, `signin_password_changed_account`, `signin_2fa_changed` and `signin_2fa_was_reset` all ask the owner to reply if it wasn't them, and all are sent with `system => true`. Only `signin_2fa_was_reset` also gives an address (`{ir_email}`).

  Evidence: careers-industry-core/inc/accounts/external.php:38-40 (cic_mail_system); external.php:524, 817, 833, 843 (the bodies that say to reply); careers-industry-core/inc/emails.php:155-156 (system emails go to cic_mail_system); careers-industry-core/inc/helpers.php:133-138 (cic_mail adds From, cic_mail_system doesn't); careers-industry-core/inc/admin-menu.php:477; grep for wp_mail_from finds nothing.
- `cic_password_problem`, **question, open** (`password-symbol-rule-counts-space`, found batch 3 (Accounts)): The symbol rule accepts any character that is not a letter or a digit, so a space (or an emoji) counts as "a symbol". The section comment says the rules match Password Policy Manager's defaults, and nothing in the repository can confirm that.

  Evidence: careers-industry-core/inc/accounts/external.php:100 (comment), 129 (`/[^\p{L}\d]/u`).

### careers-industry-core/inc/accounts/files.php

- `cic_file_can_view`, **comment-mismatch, open** (`file-can-view-stage-2-done`, found batch 3 (Accounts)): The docblock says "stage 2 adds people the student shares with", but that is already done: `directory.php` and `reviews/sessions.php` both add to the `cic_file_can_view` filter.

  The plugin's README ("Private files: … Links last 10 minutes, work only for the owner and Administrators") is out of date in the same way: directory viewers see a shared resume or portfolio, and Reviewers a booked student's portfolio, including a Reviewer without an account through `cic_file_anon_ok`.

  Evidence: careers-industry-core/inc/accounts/files.php:164; careers-industry-core/inc/accounts/directory.php:49-56; careers-industry-core/inc/reviews/sessions.php:447-454, 470-480; careers-industry-core/README.md:158.
- `cic_file_url`, **comment-mismatch, open** (`file-header-says-every-opening-logged`, found batch 3 (Accounts)): The file's header says "every opening is logged", but the file route logs `file_viewed` only when someone other than the owner opens the file.

  The route runs `cic_log( 'file_viewed', … )` only `if ( get_current_user_id() !== $owner )`. The plugin's README says "every opening by someone else is logged", which matches the code. The note sits on `cic_file_url` because the route itself is an anonymous function with no unit.

  Evidence: careers-industry-core/inc/accounts/files.php:8, 229-231; careers-industry-core/README.md:158.
- `cic_private_dir`, **question, open** (`private-folder-foreign-mark-used`, found batch 3 (Accounts)): A folder whose `.cic-private` mark belongs to another site is still used as this site's private folder (only not recorded), so two sites that resolve to the same folder share per-account subfolders.

  The loop returns the first writable candidate whatever its mark; the mark only decides whether `cic_private_dir_used` is saved. A staging copy installed beside the live site (both with the same parent folder) would pick the same `cic-private`, and since account IDs match in a copy, its uploads replace and delete the live site's files (`cic_file_store` unlinks the old file named in its own copy of `cic_files`; `cic_files_delete_all` empties the whole `/<id>/` folder). Because the option is never set in that case, the `admin_init` function also calls `cic_private_dir` on every dashboard page. Question for the owner: should a foreign mark make the candidate be skipped?

  Evidence: careers-industry-core/inc/accounts/files.php:35-37, 54-79 (the loop at 71-78), 128, 157-160.

### careers-industry-core/inc/accounts/org-move.php

- `cic_org_move_run`, **text-mismatch, open** (`org-move-count-says-organizations`, found batch 3 (Accounts)): The message after a move says "Moved N organizations", but N counts the entries moved, not organizations: two old entries moved onto one organization say "Moved 2 organizations".

  tests/e2e/specs/32-partner-orgs.spec.js expects "Moved 3 organizations" for three entries going to three different organizations, so it doesn't catch it.

  Evidence: careers-industry-core/inc/accounts/org-move.php:286-288 (`$n = count( $plan )`, one item per entry, then `'organization' : 'organizations'`); org-move.php:250-259 builds `$plan` from every entry, and several may pick the same organization.

### careers-industry-core/inc/accounts/org-public.php

- `cic_org_clean_details`, **comment-mismatch, open** (`org-website-non-ascii-gets-http`, found batch 3 (Accounts)): The docblock says a website without a scheme gets https://, but a bare host that isn't plain ASCII (for example bücher.de) gets http:// from esc_url_raw instead.

  The case is rare, and the address still works. Either allow `\x80-\xff` in the bare-host regex or narrow the comment.

  Evidence: careers-industry-core/inc/accounts/org-public.php:23 ("A website without a scheme gets https://") vs :39, where the bare-host regex `#^(?:www\.)?[a-z0-9-]+(?:\.[a-z0-9-]+)+…#i` matches ASCII only. Anything else goes to esc_url_raw (:42), which keeps bytes \x80-\xff and adds `http://` to an address with no `:`. The host check at :43 accepts \x80-\xff, so `http://bücher.de` is saved.
- `cic_org_logo_store`, **dead-code, open** (`org-logo-extra-expo-bust`, found batch 3 (Accounts)): The explicit cic_expo_front_bust() call after cic_bust_site_data() changes nothing: deleting the cic_site_data transient already runs cic_expo_front_bust through expos.php's delete_transient_cic_site_data hook.

  Harmless. `dev/checks.php` (P1) requires exactly one `cic_expo_front_bust();` in this function, so removing the call means updating that check too.

  Evidence: careers-industry-core/inc/accounts/org-public.php:213-216; careers-industry-core/inc/site-data.php:10-11 (`delete_transient( 'cic_site_data' )`); careers-industry-core/inc/expo/expos.php:43 `add_action( 'delete_transient_cic_site_data', 'cic_expo_front_bust' );` (WordPress's delete_transient fires that action every time, and the hook is registered whenever the function_exists guard would pass); dev/checks.php:2727.
- `cic_org_set_listed`, **bug, open** (`org-set-listed-misses-requests-past-200`, found bulk actions phase 1, docs close-out (2026-12-17)): Turning Listed on asks `cic_org_list_requests` whether a request waits, and that reads at most 200 Organizations with a request, so past 200 a waiting request is missed: the Organization is Listed at once (even a Draft) and the request deleted, with no approval email to the Member.

  `cic_org_list_requests` asks `get_posts` for 200 `ci_org` IDs with the meta `cic_org_list_req`, by ID, then drops those already Listed. An Organization past those 200 isn't in its answer, so `cic_org_set_listed( $oid, true )` takes the no-request branch: it deletes the request and sets `cic_org_listed`, without `cic_org_list_blocked` (a Draft is Listed) or `cic_org_list_decide` (no `org_listing_approved` email, no `org_list_approved` log line). Bulk actions' Turn Listed on asks the same list once (`cic_rel_bulk_route`), so `cic_rel_bulk_judge` doesn't skip such a Draft either. The limit was there before (the edit screen's tick read the same list); Bulk actions make it easier to reach. It only matters with more than 200 Organizations holding a request meta. Reading the one Organization's `cic_org_list_req` directly would avoid it.

  Evidence: careers-industry-core/inc/accounts/org-public.php#cic_org_list_requests (`'numberposts' => 200`), #cic_org_set_listed (`$waiting = ! $was && ! empty( cic_org_list_requests()[ $oid ] )`), careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org.
- `cic_org_unlist`, **question, open** (`member-can-unlist-without-staff`, found batch 3 (Accounts)): CONTEXT.md says Members may ask to be Listed or removed and only staff decide, but cic_org_unlist lets a Member take a Listed organization off the page at once, with staff only told afterwards.

  It deletes the `cic_org_listed` and `cic_org_list_req` post meta, then emails `org_unlisted` to `cic_notify_to( 'accounts' )`. Either CONTEXT.md should say removal needs no decision, or the code differs from the intended rule. The tour describes what the code does.

  Evidence: CONTEXT.md, Listed: "Members may ask to be listed or removed; only staff decide." careers-industry-core/inc/accounts/org-public.php, cic_org_unlist's docblock: "A Member takes the organization off the page: unlisted at once, any waiting request removed, staff told."

### careers-industry-core/inc/accounts/orgs.php

- `cic_emp_decide`, **question, open** (`emp-decide-allows-community-org`, found batch 3 (Accounts)): Approving an alum's Employer Partner request accepts any organization, including a community one, so an alum can become an Employer Partner Member of a community organization.

  Evidence: careers-industry-core/inc/accounts/orgs.php:601 checks only `get_post_type( $oid ) !== 'ci_org'`; careers-industry-core/inc/accounts/admin.php:433-435 (`cic_org_select`) offers every organization; `cic_org_for_email` (orgs.php:101-112) may suggest a community one by domain.
- `cic_emp_req`, **comment-mismatch, open** (`emp-req-comment-misses-fields`, found batch 3 (Accounts)): The comment above `cic_emp_req` lists the request's fields as company, email, status, at and note, but the request also holds `title`, and `decided` once staff decide.

  Evidence: careers-industry-core/inc/accounts/orgs.php:374 (the comment); orgs.php:446-451 (saves `title`); orgs.php:590 (`decided`).
- `cic_org_public_fields`, **dead-code, open** (`org-box-id-check-unreachable`, found batch 3 (Accounts)): The Organization box checks `$p->ID` before drawing the public details and the Members table, but on WordPress's edit screen the post always has an ID: Add organization saves an auto-draft before the screen opens. The fallback `?: [ 'type' => 'employer', 'domains' => [] ]` after `cic_org_get` is unreachable there too.

  The check sits in an anonymous function, so the note is on `cic_org_public_fields`, the function it guards. Harmless, but the check suggests a new organization has no public details yet, which isn't so.

  Evidence: careers-industry-core/inc/accounts/orgs.php:194-204 (the anonymous meta box callback: `cic_org_get( $p->ID ) ?: […]`, `if ( $p->ID )`, `$p->ID ? cic_org_members( $p->ID ) : []`); WordPress's post-new.php calls `get_default_post_to_edit( $post_type, true )`, which inserts an auto-draft, and `cic_org_get` returns an array for any `ci_org` post whatever its status.
- `cic_org_remove_member`, **question, open** (`removing-alum-member-demotes-account`, found batch 3 (Accounts)): Removing a Member who is an alum (linked through an approved Employer Partner request) moves their whole account to Pending with the status `removed`, so they lose their alumni account too, not only the organization. Their `cic_emp_req` stays `approved`.

  Question for the owner: should an alum who leaves their company keep their alumni account (unlink and end their employer status only)?

  Evidence: careers-industry-core/inc/accounts/orgs.php:141-147 demotes everyone who isn't an Administrator, with no check of their kind; orgs.php:131-153 never touches `cic_emp_req`; `cic_emp_decide` (orgs.php:585-591) links an alum with `cic_org_link` while they keep the Alumni role and sets the request to `approved`. The file's top comment says only 'When someone leaves, they lose access'.

### careers-industry-core/inc/accounts/perms.php

- `cic_can`, **question, open** (`alum-employer-features-from-employer-column`, found batch 3 (Accounts)): An alum approved as an Employer Partner takes job, project and invite_employer only from the Employer Partners column, so switching one on for Alumni but off for Employer Partners takes it away from them alone.

  The comment ("unless switched off for Employer Partners") matches the code, but the screen's "also get" reads as an addition to what alumni have. With Post jobs on for Alumni and off for Employer Partners, every alum can post jobs except those approved as Employer Partners.

  Evidence: careers-industry-core/inc/accounts/perms.php:93-95 returns `! empty( $p['employer'][ $feature ] )` without looking at `$p['alumni']`; perms.php:227 tells staff these alumni "also get" the features when on for Employer Partners; perms.php:39 (the comment).

### careers-industry-core/inc/accounts/policies.php

- `cic_policy_pages_install`, **question, open** (`policy-pages-flag-set-on-failure`, found batch 3 (Accounts)): The `init` closure sets `cic_policy_pages_v` to `1` whether or not `cic_policy_pages_install` made both pages. If `wp_insert_post` fails, that page isn't tried again until someone reactivates the plugin, and `cic_policy_url` points at an address with no page.

  Evidence: careers-industry-core/inc/accounts/policies.php:61-63 (a failed insert is skipped silently) and 74-82 (the closure sets cic_policy_pages_v to '1' every time). The fallback is in cic_policy_url at policies.php:19.
- `cic_policy_version`, **comment-mismatch, open** (`policy-header-wrong-menu-path`, found batch 3 (Accounts)): The file's header comment says to choose Accounts › Settings › "Ask everyone to agree again", and that this applies "at their next sign-in". The button is under Careers & Industry › Settings › Accounts, and people are asked to agree on their next visit to the account page.

  Evidence: careers-industry-core/inc/accounts/policies.php:3-5. The menu: careers-industry-core/inc/admin-menu.php:59 and 63 (Settings is a sibling of Accounts), 289 (its Accounts tab is cic_accounts_settings). The button: careers-industry-core/inc/accounts/admin.php:905-907. Staff's message: admin.php:266 ("at their next visit to their account"). account.js:129.
- `cic_user_needs_agreement`, **question, open** (`agreement-checked-only-by-account-page`, found batch 3 (Accounts)): Only the account page's script asks people to agree to a new privacy notice or terms version. No server route checks `cic_user_needs_agreement`, so someone who hasn't agreed again can keep using every other route (saving jobs, Event sign-ups, submissions, the directory).

  The notice's own wording says people will be told "when you next sign in" and asked to agree again. Is anything on the server meant to wait until they do?

  Evidence: Its only callers are careers-industry-core/inc/accounts/rest.php:125 (needsAgreement in the account data), 398 and 418 (onboard) and 438 (agree). careers-industry/assets/js/account.js:129, 207 and 210 show the agree screen. site.js and signin.php's cic_me_front never look at it. policies.php:157, 204 (the notice's wording).

### careers-industry-core/inc/accounts/reports.php

- `cic_admins_actions`, **question, open** (`admin-promotion-overwrites-prev-role`, found batch 3 (Accounts)): Making a suspended account an Administrator overwrites the role suspension saved in cic_prev_role, and removing them later gives back the Pending role with status approved, which reads as Pending.

  An edge case (promoting a suspended or Pending account), but the account's original role is lost and it lands back in Needs review rather than in its old group. The two features share one meta key without knowing about each other.

  Evidence: careers-industry-core/inc/accounts/reports.php:47-52 saves `reset( $u->roles )` (here `ci_pending`) to `cic_prev_role` and sets `cic_status` to `approved`; core.php:753-758 suspension keeps the real role in the same `cic_prev_role` key; reports.php:103-106 restores `ci_pending` because it is a real role; core.php:281-287 `cic_user_status` gives `pending` for the Pending role with status `approved`.
- `cic_report`, **question, open** (`approval-time-negative-waits`, found batch 3 (Accounts)): The two approval-time figures differ: `accounts` floors each wait at 0 days, `measures` does not, so the measure can average in negative waits.

  When `cic_onboarded` is later than `cic_approved_at`, the Measures of success average (and the dashboard's copy of it, kept for an hour in the transient `cic_dash_measures`) is pulled down, while the New accounts report shows 0 for the same account.

  Evidence: careers-industry-core/inc/accounts/reports.php:185 `max( 0, ( $ap - $st ) / DAY_IN_SECONDS )` in `accounts`; reports.php:433 `$d[] = ( $ap - $s0 ) / DAY_IN_SECONDS;` in `measures`.
- `cic_report`, **question, open** (`profile-views-report-capped-5000`, found batch 3 (Accounts)): The "Who viewed student profiles" report and its CSV stop at the newest 5000 views without saying so.

  For a busy 90 days the table and the downloaded CSV would be silently incomplete for the older part of the range.

  Evidence: careers-industry-core/inc/accounts/reports.php:313 `... ORDER BY id DESC LIMIT 5000`; reports.php:320 the description mentions only the 90-day log limit.
- `cic_report`, **question, open** (`report-jobs-approved-by-submission-date`, found batch 3 (Accounts)): "Partner and faculty jobs approved" counts jobs submitted in the range that later went live, not jobs approved in the range, and includes jobs from any submitter.

  A job submitted before the range and approved inside it is not counted; one submitted at the end of the range and approved later is. `cic_live_at` holds the approval time and could be compared instead. Alumni approved as Employer Partners can also submit jobs (`CIC_ALUM_EMPLOYER_FEATURES`), so the count isn't only partners and faculty.

  Evidence: careers-industry-core/inc/accounts/reports.php:395-413: `ci_job_sub` posts with `cic_live_at` EXISTS and a `date_query` on `post_date` (the submission date); reports.php:460 labels it "Partner and faculty jobs approved" with a per-month rate over the range; submissions.php:634-636 sets `cic_live_at` to the approval time.
- `cic_report`, **text-mismatch, open** (`report-org-member-not-approved`, found batch 3 (Accounts)): The measure "Organizations with an approved member" counts organizations with any linked account, approved or not.

  An organization whose only linked account is suspended or still Pending is counted. The label promises an approved member.

  Evidence: careers-industry-core/inc/accounts/reports.php:394 counts `cic_members_by_org()` keys that are organizations; admin.php:65-73 `cic_members_by_org` reads every `cic_org` user meta with no status or role check; core.php:758-759 suspending sets the role to `ci_pending` and status `suspended` but keeps `cic_org`; admin.php:230-233 staff can link any account, a Pending one too, to an organization; reports.php:459 (the label).

### careers-industry-core/inc/accounts/rest.php

- `cic_me_data`, **dead-code, open** (`senior-banner-month-test-always-true`, found batch 3 (Accounts)): `seniorBanner` is `cic_is_senior( $uid ) && (int) wp_date( 'n' ) >= 1`. Every month number is 1 or more, so the second test is always true and `seniorBanner` always equals `senior`.

  Either the month check was meant to be something else (a later start month for the banner), or it can go and `seniorBanner` can be dropped in favor of `senior`.

  Evidence: careers-industry-core/inc/accounts/rest.php:127-128. cic_is_senior already limits it to January to June (`$m <= 6`), careers-industry-core/inc/accounts/core.php:308-316. account.js reads `seniorBanner` only at line 160 (the personal-email banner) and `senior` at 387, 649 and 842.
- `cic_me_inquiries`, **dead-code, open** (`inquiry-followup-regex-unused`, found batch 3 (Accounts)): The second regular expression cuts off anything after a `--- Follow-up` line in an inquiry's text, "because follow-ups are listed separately". Nothing in the code writes such a line today: follow-ups go only into the post meta `ci_followups`.

  It may be left over for inquiries saved by an earlier version that appended follow-ups to the text. If no such inquiries remain, the second `preg_replace` can go.

  Evidence: careers-industry-core/inc/accounts/rest.php:302. The /me/inquiry/followup route in careers-industry-core/inc/accounts/manage.php:252-257 appends to `ci_followups` and leaves post_content unchanged. The contact form's body in inc/contact.php:160 has no such line. A grep for `--- Follow-up` finds only rest.php:302.

### careers-industry-core/inc/accounts/seniors.php

- `cic_seniors_daily`, **question, open** (`senior-reminder-manual-and-daily-overlap`, found batch 3 (Accounts)): Staff's "send reminders" button in Accounts › Graduating sends the same email without reading or setting `cic_senior_mailed`, so a senior can get the manual reminder and the automatic one in the same month, or on the same day.

  The two also greet people differently: the button uses `first_name` or the whole display name, while the daily run uses `first_name`, else the first word of the display name, else "there".

  Evidence: careers-industry-core/inc/accounts/convert.php:213-229 (cic_convert_actions 'remind': cic_email_queue( 'alumni_add_personal_email', … ) for each cic_seniors()['missing'], no meta written; convert.php:216 the greeting) vs seniors.php:56 and :69 (the daily run's monthly mark, now written only when the email was queued) and seniors.php:59 (its greeting).
- `cic_seniors_daily`, **comment-mismatch, open** (`seniors-comment-says-conversion-later`, found batch 3 (Accounts)): The file's top comment says "The June conversion to Alumni comes in stage 3", but the conversion now exists in convert.php.

  Evidence: careers-industry-core/inc/accounts/seniors.php:5; convert.php:2-10 and cic_convert_run (convert.php:146).
- `cic_seniors_missing_email`, **question, open** (`seniors-missing-query-duplicated`, found batch 3 (Accounts)): This function repeats the query and the test of cic_seniors() in convert.php (its 'missing' list), so the two can drift apart. The daily email could use cic_seniors()['missing'] instead.

  Evidence: careers-industry-core/inc/accounts/seniors.php:11-26 (get_users role ci_student, meta cic_grad_year = wp_date('Y'), kept when ! is_email( personal_email ) || ! cic_pemail_confirmed) vs convert.php:17-41 (the same get_users arguments plus orderby display_name, and the same test split into ready and missing).

### careers-industry-core/inc/accounts/signin.php

- `cic_account_url`, **comment-mismatch, open** (`signin-dashboard-open-to-edit-posts`, found batch 3 (Accounts)): The file header and the `admin_init` comment say only Administrators reach the WordPress dashboard, but the code also lets in anyone with `edit_posts` (WordPress's Editor, Author and Contributor roles), and shows them the admin bar; yet `login_redirect` still sends those accounts to the account page after sign-in, because it only spares `manage_options`.

  The note sits on `cic_account_url`, the redirect target, because the hook functions are anonymous. No role this plugin creates has `edit_posts`. perms.php's file header makes the same claim. Question for the owner: is the `edit_posts` allowance intended (then fix the comments), and should an Editor land on the dashboard after signing in?

  Evidence: careers-industry-core/inc/accounts/signin.php:4 and 121 (comments), 128 (`current_user_can( 'manage_options' ) || current_user_can( 'edit_posts' )`), 142 (admin bar), 108 (login_redirect uses cic_is_admin_user = manage_options, careers-industry-core/inc/accounts/core.php:241-242); core.php:123-125; careers-industry-core/inc/admin-menu.php:57 (menus for edit_posts) and careers-industry-core/inc/helpers.php:257-258 (mentions Editors and Authors).

### careers-industry-core/inc/accounts/signups.php

- `cic_signup_open_copy`, **dead-code, open** (`signup-test-event-started-unreachable`, found batch 3 (Accounts)): For the test Event the `started` refusal can't happen: the list it is found in always gives the test Event a start still to come, because cic_test_event_ts moves a passed start three days ahead, so a started test Event is not found and gets the 404 "isn’t open" answer instead.

  Harmless (bar a race of under a second). Noted so nobody relies on the 409 for the test Event.

  Evidence: careers-industry-core/inc/accounts/signups.php:284-288 (lookup in the list, then `(int) $e['ts'] < time() ? 'started'`), 21-26 (cic_test_event_ts renews a start that has passed), 43 (the filter builds the entry from cic_test_event_ts()).
- `cic_signup_promote`, **dead-code, open** (`signup-promote-send-now-path-unused`, found batch 3 (Accounts)): The send-at-once path (no `$mails` list) is never used: both callers pass `$mails`, so promotion emails always go after the lock.

  The docblock still offers it. Sending under the lock is what P5 avoids, so a future caller using it would bring the problem back.

  Evidence: careers-industry-core/inc/accounts/signups.php:413 (cic_signup_cancel_locked passes $mails), 430 (cic_signup_promote_now passes $mails), 468-472 (the unused branch); grep for cic_signup_promote( finds no other caller in careers-industry-core, careers-industry, dev or tests.
- `cic_signup_promote`, **text-mismatch, open** (`signup-promoted-email-says-someone-cancelled`, found batch 3 (Accounts)): The "Off the waitlist" email (event_promoted) says "someone cancelled, so you’ve moved off the waitlist", but people also move up when staff raise the limit, when an account is deleted, and when a person's data is erased.

  Staff can reword it under Settings › Emails, but the default wording is wrong when a place opens because the limit was raised.

  Evidence: careers-industry-core/inc/accounts/signups.php:539 (body); careers-industry-core/inc/events/lifecycle.php:157-158 (promote after a save, e.g. a higher limit); careers-industry-core/inc/accounts/core.php:585-591; careers-industry-core/inc/privacy.php:346-351; tests/e2e/specs/34-event-sign-ups.spec.js:616 ("raising the limit moves the next person off the waitlist and sends them the usual email").
- `cic_signup_queue_reminders`, **question, open** (`signup-reminder-marked-when-not-queued`, found batch 3 (Accounts)): Each row that is not skipped is marked `reminded = 1` even when no reminder was queued (no account, an invalid address, or `cic_email_queue` returning false), so a reminder that failed to queue is never tried again.

  For a deleted account this is harmless. For a queue insert that failed, the person silently gets no reminder. Question for the owner: mark only when queued?

  Evidence: careers-industry-core/inc/accounts/signups.php:707-711 (the update runs outside the `if ( $m && is_email( $m[1] ) )` and ignores cic_email_queue's result); careers-industry-core/inc/emails.php:161-167 (cic_email_queue can return false).
- `cic_signup_when`, **text-mismatch, open** (`signup-email-samples-short-dates`, found batch 3 (Accounts)): The sample values of the six sign-up emails (seen by staff in Settings › Emails) write the time as "Thu, Dec 3 · 6–8 pm", but the real `event_when` from cic_signup_when is "Thursday, December 3 · 6–8 pm"; and event_reminder's `to` points at "Settings › Accounts › Reminders", while the setting is "Event reminders" on Settings › Accounts.

  Only the preview is affected; real emails use the stored copy.

  Evidence: careers-industry-core/inc/accounts/signups.php:250 (format 'l, F j'), 495-497, 523-525, 549-551, 575-577, 603-608, 630-632 (samples); 562 (event_reminder `to`); careers-industry-core/inc/accounts/admin.php:895 (the setting's label "Event reminders"); careers-industry-core/inc/admin-menu.php:289 ("Accounts"); dev/checks.php:1473 expects "Tuesday, March 16 · 6–8 pm".

### careers-industry-core/inc/accounts/submissions.php

- `cic_job_status`, **question, open** (`expired-pending-job-can-be-approved`, found batch 3 (Accounts)): A pending job whose apply-by date passes while it waits can still be approved: it is saved as `live` and its sender is told "Your job is live", but `cic_job_status` reports it `closed` at once, so it never appears on the job board.

  The form refuses a past date only when the job is sent (`cic_job_fields`). `cic_job_status` turns only `live` jobs into `closed` by date, so the queue still shows the expired job as pending (with "by <date>"), and `cic_sub_decide` approves it without looking at the date, sending `job_live` with ", until its apply-by date". Question for the owner: should the queue mark or refuse such jobs?

  Evidence: careers-industry-core/inc/accounts/submissions.php:80-87, 280-281, 630, 649; careers-industry-core/inc/accounts/admin.php:511.

### careers-industry-core/inc/admin-help.php

- `cic_help_tabs`, **question, open** (`help-orgs-tab-on-every-partners-tab`, found bulk actions phase 1, docs close-out (2026-12-17)): The Partners Help tabs "Organizations" and "Contacts", about each list's Bulk actions and Trash, both show on every Partners tab: Organizations, Contacts, Tasks, Proposals, Import and export and Settings, also to an Administrator without Manage relationships, who can't open the Contacts list.

  The `current_screen` code picks the help by the address's `page` alone, and every Partners tab is `page=cic-orgs`. Staff on Tasks or Proposals read about the lists' checkboxes, and an Administrator without Manage relationships reads the Contacts tab about a list they can't open (the plan's builder ruled this acceptable in bulk actions phase 2, since the text names no record). Keying the part by `page` and `tab`, or by capability, would avoid it.

  Bulk actions phase 2 (2026-12-17) added the Contacts tab and gave the Contacts list its checkboxes, so the Contacts tab no longer reads only about a list it doesn't have; the rest still holds.

  Evidence: careers-industry-core/inc/admin-help.php (the `current_screen` closure reads only `$_GET['page']`; `cic_help_tabs()['cic-orgs']` with 'Organizations' and 'Contacts'), careers-industry-core/inc/admin-menu.php#cic_orgs_tabs (every tab under `cic-orgs`).

### careers-industry-core/inc/admin-menu.php

- `cic_dashboard_health`, **performance, open** (`dashboard-health-waits-on-feeds`, found batch 4 (rest of the plugin)): Opening Home can wait on outside requests, one after another, each with a 12-second timeout: the advising calendar and GitHub's releases, and the job feed only on a site that has never imported it.

  Each is cached. Since IA phase 4 (2026-12-15) the job feed row reads the stored jobs (cic_jobs_active, cic_jobs_state), which fetch the feed only for the first import, on a site that has none yet. The calendar reads synchronously only when there is no young-enough last good copy (cic_feed_copy) and no failure recorded in the last 5 minutes; otherwise it serves the copy and refreshes in the background. GitHub is asked when its saved release has run out. So an Administrator's Home normally waits on two outside requests at most, and on a site that has never imported the feed, three, which can take over 30 seconds while slow feeds time out.

  Evidence: careers-industry-core/inc/admin-menu.php#cic_dashboard_health (lines 3-6) calls cic_jobs_state(), cic_jobs_active() (whose cic_jobs_first_import() calls cic_jobs_fetch() only while the option cic_jobs_import is unset, jobs-store.php) and cic_adv_fetch(), which reads its feed with cic_http_get( …, 12 ) (advising.php); its line 18 calls CI_GitHub_Updater::status(), whose release() uses wp_remote_get with a 12-second timeout (updater.php).
- `cic_hub`, **dead-code, open** (`hub-account-handler-loop-unreachable`, found batch 4 (rest of the plugin)): The account-handler loop in `cic_hub` can never produce a message, so its notices (an error for a WP_Error, a success notice otherwise) never show; on a POST to a tabbed screen it only calls each handler a second time.

  On a GET each handler returns '' at once (its POST field is empty). On a POST, admin_init has already run them before the page draws; if any had a message the request redirected, so the second calls from `cic_hub` again find nothing. The notices that follow the loop are therefore unreachable from this path. (If any handler had a branch that did work and returned '', it would do that work twice; none of the current branches do.)

  Evidence: careers-industry-core/inc/admin-menu.php#cic_hub runs "foreach ( [ 'cic_accounts_actions', 'cic_perms_actions', 'cic_convert_actions', 'cic_admins_actions' ] as $f )"; the file's `admin_init` hook runs the same four on every POST from a `manage_options` user and calls `cic_flash_back` (redirect and exit, careers-industry-core/inc/helpers.php#cic_flash_back) whenever one returns a message or WP_Error.

### careers-industry-core/inc/admin.php

- `cic_smtp_ready`, **question, open** (`smtp-ready-counts-any-phpmailer-hook`, found batch 4 (rest of the plugin)): `has_action( 'phpmailer_init' )` is true for any plugin that hooks `phpmailer_init` for any reason, so the Dashboard can say "An SMTP mailer is active" when no SMTP mailer is set up.

  The first four tests look for named mail plugins. The fifth counts any hook on `phpmailer_init`: a plugin that only logs mail or adds a header would make the Dashboard report working SMTP.

  Evidence: careers-industry-core/inc/admin.php:30; the Dashboard's Email line is built at careers-industry-core/inc/admin-menu.php:477. Nothing in this repository adds a lasting phpmailer_init hook (cic_mail adds and removes its own around each send).

### careers-industry-core/inc/advising.php

- `cic_adv_admin_page`, **text-mismatch, open** (`adv-screen-names-wrong-sender`, found batch 4 (rest of the plugin)): The Advising screen says emails and invites come from the cic_adv_org() address, and Advising › Settings says the mail relay must be allowed to send as "Invites come from". But the From header of advising emails comes only from Settings › Emails (`cic_mail_from`). cic_adv_org() is used only for the ORGANIZER line inside the calendar file.

  When Advising › Settings › Invites come from differs from Settings › Emails › Emails come from, the email's sender and the invite's organizer differ, and the screen's claim is wrong. The same happens when Settings › Emails is empty: cic_adv_org then falls back to the adviser's notify address, and the mail goes out from WordPress's default sender.

  Evidence: advising.php:1693 ("Emails and invites come from <b>name <email></b>"), :1892 ("Your mail relay must be allowed to send as this address"); :777-784 cic_adv_org; :1062-1096 cic_adv_mail_confirmed passes only ical, ical_method and reply_to to cic_email (no 'from'); helpers.php:133-151 cic_mail sets From from get_option('cic_mail_from') unless $args['from'] is given.
- `cic_adv_create_locked`, **dead-code, open** (`adv-create-locked-unused-opts`, found batch 4 (rest of the plugin)): cic_adv_create_locked reads the settings into $o with cic_adv_opts() and never uses them.

  Evidence: advising.php:589 `$o  = cic_adv_opts();`; no later use of $o in :590-648.
- `cic_adv_link`, **comment-mismatch, open** (`adv-link-docblock-names-who`, found batch 4 (rest of the plugin)): cic_adv_link's docblock says "$who = adviser | student", but the function has no $who argument. Its second argument is $action (confirm, decline or cancel).

  Evidence: advising.php:526-527 "/** Signed action link. $who = adviser | student. */ function cic_adv_link( $id, $action )".
- `cic_adv_link`, **question, open** (`spec03-forged-advising-link-never-reaches-signature`, found batch 8b (Checking & shipping: the end-to-end test specs)): Spec 03's "a forged advising link is refused" never reaches the signature check. It asks for request 1, which isn't an advising request, so the 403 comes from cic_adv_req finding nothing.

  The test asks for `/?cic_adv=confirm&r=1&s=forged`. The template_redirect handler in careers-industry-core/inc/advising.php runs `$r = cic_adv_req( $id )` and refuses with 403 when `! $r || ! in_array( $action, … ) || ! cic_verify( … )`. On the test site, post 1 is WordPress's first post, not a `ci_adv_request`, so `cic_adv_req( 1 )` returns null and the condition is true before `cic_verify` runs. The test would still pass if the signature check were removed. A stronger test would tamper with the `s` of a real link from the adviser's email, as spec 08 does for resume links. The note is anchored to cic_adv_link because the spec has no named unit and cic_adv_link makes the signature the test means to check.

  Evidence: tests/e2e/specs/03-forms.spec.js:49 `request.get('/?cic_adv=confirm&r=1&s=forged')`; careers-industry-core/inc/advising.php:1462-1463 (`$r = cic_adv_req( $id ); if ( ! $r || … || ! cic_verify(…) )`); cic_adv_req returns null unless post_type is ci_adv_request (advising.php:481-485)
- `cic_adv_mail_confirmed`, **text-mismatch, open** (`adv-confirm-page-says-accept-invite`, found batch 4 (rest of the plugin)): After the adviser confirms from the email link, the page says "Calendar invites are on their way to you and NAME. Accept yours so the time shows as busy". But when the adviser is the organizer (cic_adv_self), they get a PUBLISH "add to calendar" copy with nothing to accept.

  Evidence: advising.php:1508 (the template_redirect success message); :1082-1093 the cic_adv_self() branch sends adv_confirmed_adviser_self with ical_method PUBLISH; :839-844 a PUBLISH file gets no ATTENDEE lines.
- `cic_adv_public`, **comment-mismatch, open** (`spec03-confirmed-time-withheld-comment-unchecked`, found batch 8b (Checking & shipping: the end-to-end test specs)): Spec 03's comment "the time is no longer offered to the next student" doesn't match the step under it. That step only opens the confirm link again and expects "Already confirmed".

  The last step of "an advising request is held, then confirmed from the adviser's email" never reads the open times (`/ci/v1/advising`, which cic_adv_public answers, or the `.slot` buttons). So nothing here checks that a confirmed time is withheld from the next student. The note is anchored to cic_adv_public, the function that would withhold the time, because the spec has no named unit.

  Evidence: tests/e2e/specs/03-forms.spec.js:43 `// the time is no longer offered to the next student`, then :44-45 `page.goto(link)` / `toContainText(/Already confirmed|already confirmed/)`
- `cic_adv_sample_details`, **comment-mismatch, open** (`adv-mail-vars-docblock-misplaced`, found batch 4 (rest of the plugin)): Two docblocks are stacked above cic_adv_sample_details. The first, "Placeholders every advising email can use.", describes cic_adv_mail_vars, which follows with no docblock of its own.

  Evidence: advising.php:878-879 two /** */ lines before function cic_adv_sample_details at :880; :898 function cic_adv_mail_vars.
- `cic_adv_slots`, **question, open** (`adv-grid-lead-time-hides-holds`, found batch 4 (rest of the plugin)): A time inside the lead time is marked 'soon' before holds are checked. So on the Advising screen's grid, a pending or confirmed appointment within the next `lead` hours (24 by default) shows as "Inside lead time", not Pending or Confirmed. Is that intended?

  Evidence: advising.php:371-380: blocked first, then `elseif ( $s < $earliest ) $status = 'soon'`, and the holds loop only in the else branch; :1663 the screen uses cic_adv_slots( true ); legend at :1683.
- `cic_ics_fold`, **question, open** (`ics-fold-loops-on-invalid-utf8`, found batch 4 (rest of the plugin)): cic_ics_fold never ends if the 74 bytes after a line's first byte are all UTF-8 continuation bytes, which only invalid UTF-8 can have. $cut steps back to 0, nothing is consumed, and the while loop repeats for ever. Callers clean their text first; should the function guard itself?

  Evidence: advising.php:767-772 (while strlen > 74, step back while (ord & 0xC0) === 0x80 and $cut > 0, then substr( $line, $cut ) with $cut 0); events/calendar.php:20 comment: "no run of stray bytes can reach cic_ics_fold(), which steps back over them and would never end".
- `cic_mtg_sample_details`, **comment-mismatch, open** (`mtg-emails-comment-names-organization-placeholder`, found batch 4 (rest of the plugin)): The comment above the meetings' emails says their placeholders are the advising email's "plus {organization}". No {organization} placeholder is defined or filled in: the organization appears only as a row of the details table.

  Evidence: advising.php:1288-1291 comment; :898-909 cic_adv_mail_vars has no 'organization'; :1323-1327 the loop only renames advising_url to booking_url and rewrites the descriptions.

### careers-industry-core/inc/collections.php

- `cic_clean_field`, **comment-mismatch, open** (`clean-field-url-comment-protocols`, found batch 4 (rest of the plugin)): The comment on the `url` case says "http(s) and mailto only", but `esc_url_raw` called with no protocol list keeps every protocol WordPress allows (`ftp`, `tel`, `sms` and more), and adds `http://` to an address without one.

  `return esc_url_raw( (string) $v ); // http(s) and mailto only; javascript: and data: come back empty`. With no second argument, `esc_url_raw` uses `wp_allowed_protocols()`. So `javascript:` and `data:` do come back empty, but `ftp:`, `tel:`, `sms:`, `news:` and the rest are kept. Compare `cic_job_fields` in accounts/submissions.php, which passes `[ 'http', 'https', 'mailto' ]` explicitly.

  Evidence: careers-industry-core/inc/collections.php:359, cic_clean_field, case 'url': `esc_url_raw( (string) $v )` with no protocols argument; inc/accounts/submissions.php cic_job_fields: `esc_url_raw( $link, [ 'http', 'https', 'mailto' ] )`.
- `cic_ensure_majors`, **comment-mismatch, open** (`ensure-majors-docblock-term-meta`, found batch 4 (rest of the plugin)): The docblock says it makes both majors "with degree + typical roles as term meta", but it only creates the two terms; `cic_seed_majors` in seed.php sets the degree (term meta `ci_degree`) and the typical roles (the term's description, not term meta).

  Evidence: careers-industry-core/inc/collections.php:458-471; careers-industry-core/inc/seed.php:30-39
- `cic_register_collections`, **comment-mismatch, open** (`collections-meta-rest-comment-unreachable`, found batch 4 (rest of the plugin)): The comment on `sanitize_callback` says REST saves skip the edit screen's cleaning, but the collections' fields are never in the REST API: the post types don't support `custom-fields`, so `show_in_rest` on their meta has no effect.

  `supports` is `[ 'title', 'thumbnail', 'page-attributes' ]` (collections.php:149). WordPress's posts controller adds the `meta` field only for post types that support `custom-fields`, so `show_in_rest` (collections.php:211-216) and `auth_callback` (218) are never reached through REST. The end-to-end test says so itself: "the collections' fields aren't in the REST API (no custom-fields support)" (tests/e2e/specs/37-pathways.spec.js:159). The sanitize callback still matters, because every `update_post_meta` runs it (for example `cic_pathways_convert` relies on it at pathways.php:238-241, and `cic_seed_post` in seed.php stores `ci_pathway_<major>` through it). Either the comment and the REST settings should go, or `custom-fields` support is missing.

  Evidence: careers-industry-core/inc/collections.php:149, 211-218; tests/e2e/specs/37-pathways.spec.js:159
- `cic_render_field`, **dead-code, open** (`collections-checks-type-and-default-unused`, found batch 4 (rest of the plugin)): The `checks` field type and the `default` key are handled but never used: no field in `cic_fields` has type `checks` or a `default`, and the type list in `cic_fields`'s docblock leaves out `note`, which is used.

  `cic_render_field` has a `default` branch for new entries (lines 278-280) and a `checks` case (299-306); `cic_clean_field` (371) and `cic_register_collections` (205) handle `checks` too. `cic_fields` (16-139) defines only text, url, number, textarea, select, bool, pick, relation and note fields. The docblock on line 15 lists `checks` but not `note`. (The starting value from the address that IA phase 3 added beside the `default` branch, lines 281-284, is for `pick` fields and is used.)

  Evidence: careers-industry-core/inc/collections.php:15, 16-139, 205, 278-284, 299-306, 371
- `cic_role_sync_majors`, **question, open** (`role-major-box-editable`, found batch 4 (rest of the plugin)): A Role Title's Major box is still shown and can be ticked, though its major is meant to follow its Pathways: on the edit screen the ticks are silently replaced on Update, and from Quick Edit (or Bulk Edit) they stick, so the major can disagree with the Pathway fields until the next full save.

  `ci_major` is registered with `show_ui` and `hierarchical` on `ci_role` (collections.php:181-197), so the Major box and Quick Edit's Majors list appear; nothing removes them for Role Titles. The `save_post` code calls `cic_role_sync_majors` only when the Details box's nonce `cic_fields_nonce` is present (lines 384, 401-403), which Quick Edit and Bulk Edit don't send. The Role Title screen's help says "Major is set automatically from the two Pathway fields" (line 109). Should the Major box be hidden for Role Titles, or the sync run on every Role Title save?

  Evidence: careers-industry-core/inc/collections.php:106-110, 181-197, 384, 401-403

### careers-industry-core/inc/coming-soon.php

- `cic_soon_lets_in`, **text-mismatch, open** (`coming-soon-edit-posts-lets-in-authors`, found Coming Soon mode phase 1 docs (2026-12-16)): The Coming soon setting says only Approved accounts, Administrators and Editors can use the site, but the code lets in anyone who can `edit_posts`, which in WordPress also includes the Author and Contributor roles.

  The rule follows the program's Decision 1 ("anyone with `edit_posts` (Editors…)"), and the plugin removes neither role, so an account given Author or Contributor in Users would see the site while the mode is on, though the setting's words don't name them. Either the words or the rule may want to change; the owner decides.

  Evidence: careers-industry-core/inc/coming-soon.php#cic_soon_lets_in (`user_can( $u, 'edit_posts' )`) and careers-industry-core/inc/accounts/admin.php#cic_accounts_settings ("On: only Approved accounts, Administrators and Editors can use the site.").

### careers-industry-core/inc/contact.php

- `cic_inquiry_confirm_fill`, **text-mismatch, open** (`inquiry-confirm-fill-help-names-only-links`, found audit 2026-12-13 fixes): The settings help says only a name or organization that looks like a link or an email address is left out of the confirmation, but `cic_inquiry_confirm_fill` also leaves out a first name over 40 characters, a name or organization over 80, and any with a dot between letters (`St.Clair`), and removes only a comma before the placeholder.

  So a template like "Hi {first_name}!" becomes "Hi !" when the name is left out; the default "Thanks, {first_name}." becomes "Thanks.".

  Evidence: careers-industry-core/inc/contact.php:30-48 (the limits, the pattern `~[:/@\\\\]|www|\w\.\p{L}{2,}~iu`, and `/,\s*\{key\}/`); the help text at contact.php:316.
- `cic_inquiry_recipients`, **question, open** (`inquiry-copy-save-unchecked`, found batch 4 (rest of the plugin)): The inquiry route never checks whether `wp_insert_post` saved the private copy. If saving fails, Industry Relations is still emailed and the visitor still gets 201, and no copy is kept, although the file says the copy is there in case an email goes missing.

  The route is an anonymous function, so this note sits on the recipients function it emails. Logging the failure, or passing `true` as `wp_insert_post`'s second argument and acting on the `WP_Error`, would make a lost copy visible.

  Evidence: careers-industry-core/inc/contact.php:162-172 (the result of `wp_insert_post` is ignored); contact.php:2-4 (the file comment: keeps a private copy "in case an email goes missing"); contact.php:184-197 and 220-228 (email and 201 follow either way).
- `cic_inquiry_settings_form`, **question, open** (`inquiry-cleanup-200-a-day`, found batch 4 (rest of the plugin)): The clean-up deletes at most 200 old inquiries a day. The settings screen says "Older inquiries are deleted automatically", but a backlog of more than 200 (for example after staff shorten "Keep inquiries for") takes several days to clear.

  The transient is set for a whole day even when a run found exactly 200, so the next 200 wait a day. Is the cap meant? If personal data must be gone by the stated time, the run could go again while it keeps finding 200. The note sits on the settings screen, whose help text makes the promise, because the clean-up is an anonymous function.

  Evidence: careers-industry-core/inc/contact.php:309-334 (`numberposts` 200, guarded by the one-day transient `cic_inq_purged`, set before the query); contact.php:290 (the help text). The hook `cic_cron_advising` runs every 5 minutes (careers-industry-core/careers-industry-core.php:100); the transient makes the clean-up daily.
- `cic_inquiry_settings_form`, **comment-mismatch, open** (`inquiry-route-comment-old-sender-label`, found batch 4 (rest of the plugin)): A comment in the inquiry route says the confirmation comes from the "Personal emails come from" address. No setting has that name: the setting is "Emails come from" in Settings › Emails, which is what this screen's own help text says.

  The code is right: cic_mail uses the option `cic_mail_from`. Only the comment uses an old label (the same old label is in comments in accounts/core.php and accounts/external.php). The route is an anonymous function, so this note sits on the settings screen, whose text names the real label.

  Evidence: careers-industry-core/inc/contact.php:198 (the comment) against contact.php:288 ("Sent from Settings › Emails › Emails come from.") and careers-industry-core/inc/emails.php:316 (the label "Emails come from").
- `cic_site_opts`, **question, open** (`site-opts-bust-before-save`, found batch 4 (rest of the plugin)): The cic_site cleaning callback clears the theme's 12-hour site data copy before WordPress saves the new settings. A page built by another request between the two can store the old topics, hints, follow-up time and public email for up to 12 hours.

  The window is very short, so this is unlikely on a quiet site. Clearing the copy on `update_option_cic_site` (after the save) instead of in the sanitize callback would close it.

  Evidence: careers-industry-core/inc/contact.php:249-251 (`cic_bust_site_data()` inside the `sanitize_callback`, which `update_option` runs before it writes); careers-industry-core/inc/site-data.php:121-146 (cic_site_data reads cic_site_opts and saves `cic_site_data` for 12 hours).

### careers-industry-core/inc/emails.php

- `cic_email_check`, **comment-mismatch, open** (`email-required-placeholders-subject-counts`, found batch 9 (Learn lessons: parts 1–4 and 6)): The file's header says required placeholders must stay in the body (a sign-in link or code), but cic_email_check also accepts one that appears only in the subject, and many required placeholders are neither links nor codes.

  Either the comment should say "in the subject or the body" and drop or widen "(a sign-in link or code)", or the check should look in the body only.

  Evidence: emails.php header: "required  placeholders that must stay in the body (a sign-in link or code), so an edit can't break it". cic_email_check searches `strpos( $subject . "\n" . $body, '{' . $v . '}' )`, so an edit that moves `{cancel_url}` (advising.php, required) or `{rebook_link}` (reviews/notify.php) from the body into the one-line plain-text subject passes the check, and the body loses its link. Also, required lists include non-link names such as `reviewer`, `when`, `where`, `event`, `schedule` (reviews/notify.php).
- `cic_email_edit_page`, **question, open** (`email-test-uses-other-sender`, found batch 4 (rest of the plugin)): Send me a test always sends through `cic_mail`, with the 'Emails come from' sender. Real sign-in emails go out through `cic_mail_system` (`system`), which uses the SMTP plugin's address. So a test of a sign-in email comes from a different sender than the real one.

  Evidence: careers-industry-core/inc/emails.php:282 (`cic_mail( wp_get_current_user()->user_email, '[Test] ' . $s, $h )`, in the admin_init handler behind this screen's Send me a test button) vs :155-157 in `cic_email` (`$args['system']` → `cic_mail_system`). The Sending help text at :326 says sign-in emails use the SMTP plugin's address.
- `cic_email_fill`, **comment-mismatch, open** (`email-fill-comment-says-escaped`, found batch 4 (rest of the plugin)): The comment says text placeholders are 'escaped', but `cic_email_fill` returns values raw. Its callers do the escaping: `cic_email_text_html` with `esc_html`, `cic_email_inline` with `esc_url`/`esc_html`, and the subject with `wp_strip_all_tags`.

  Evidence: careers-industry-core/inc/emails.php:71 ('Text placeholders in one line: escaped.') vs :80, which returns `(string) $v` with no escaping.
- `cic_email_note`, **comment-mismatch, open** (`email-note-comment-names-reviewer-message`, found batch 4 (rest of the plugin)): The comment gives 'a reviewer's message' as an example, but no caller passes a Reviewer's message. In the review emails the note is the student's booking note, the fixed CIC_REV_HIDDEN_TOLD text, or a description of what changed.

  Evidence: careers-industry-core/inc/emails.php:65 vs the callers: reviews/notify.php:648 (`CIC_REV_HIDDEN_TOLD`) and :659 (`$c['s']['note']`, the student's note from reviews/sessions.php:132), and reviews/change.php:804 (`$m['changed']`).
- `cic_notify_to`, **comment-mismatch, open** (`notify-to-docblock-omits-expo`, found batch 2 (Expo)): `cic_notify_to`'s docblock lists only the keys accounts, submissions and reviews, but the code also passes 'expo', and Settings › Emails has an Illinois Design Expo field for it.

  Found while checking review.php and notify.php. The code works, and only the comment is out of date.

  Evidence: The docblock of cic_notify_to in careers-industry-core/inc/emails.php names accounts, submissions and reviews. The Who gets notified loop in emails.php (around lines 230 and 322) has 'expo' => [ 'Illinois Design Expo', ... ]. cic_notify_to( 'expo' ) is called in review.php (cic_expo_review_kept_alert), notify.php, program.php and myexpo.php.

### careers-industry-core/inc/events.php

- `cic_events_for_site_build`, **question, open** (`event-rows-default-img-unused`, found batch 7 (theme styles, data, templates and patterns)): Every listed Event with no photo gets a default picture address in its row's `img`, but none of the lists the theme draws shows a picture.

  The rows also go out through `GET /ci/v1/events` (events.php:141-150, `cic_events_for_lists()`), so something outside the theme may read them. If nothing does, the filter call and the field could go. If the lists should show pictures, the theme doesn't draw them yet.

  Evidence: careers-industry-core/inc/events.php:73 runs apply_filters('cic_event_default_img', '', $facts['type']) for each listed Event; careers-industry-core/inc/events/rules.php:270 copies it into the row as 'img'. A grep of careers-industry/assets/js (site.js, sections/*.js, account.js) finds no read of a row's img. The only picture drawn is on an Event's own page (careers-industry/inc/event-page.php:41), fed by cic_event_view (events/store.php:112), not by these rows.

### careers-industry-core/inc/events/booking.php

- `cic_event_rev_ensure`, **comment-mismatch, open** (`event-rev-ensure-deletes-settings-on-failed-insert`, found pilot (Events)): `_cic_ev_rev_settings` is deleted after the insert even when the insert failed for a reason other than a duplicate key, so the comment's "applied, or another save made the row first" misses a case: a duplicate's carried booking settings can be lost.

  `suppress_errors( true )` hides database errors so that a second insert of the same primary key fails quietly. Any other insert failure (a database error, for example) is just as quiet. Line 96 deletes the meta whatever `$ok` is, so the next save makes the row with `cic_rev_settings_defaults()` and not the original's settings. Deleting it only when `$ok` is true, or when `cic_event_rev()` finds the row, would match the comment.

  Evidence: careers-industry-core/inc/events/booking.php:77-101.
- `cic_event_rev_follow`, **question, open** (`event-rev-follow-set-update-unchecked`, found pilot (Events)): On the `set` path the `$wpdb->update` result is never checked, so the function returns true and the save reports success even when the Review Event kept its old times.

  A later save would probably catch up, because the times would still differ and `cic_event_rev_move_kind` would give `set` again. Is that self-healing enough, or should a failed write come back as a WP_Error with `time` set, so that `cic_event_after_save` puts the time back? The update of the copied words and the `moved` mark (line 202) is unchecked too: if it fails on a `move`, `event_moved` is still asked for a row that was never marked.

  Evidence: careers-industry-core/inc/events/booking.php:152-182, 193-204.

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
- `cic_expo_do_pay`, **question, open** (`expo-pay-table-editable-when-cancelled`, found batch 2 (Expo)): `cic_expo_do_pay` and `cic_expo_do_table` have no closed check, and their forms are drawn whatever the Expo's state. So payment and table labels can be changed on a Cancelled Expo too. The notice saying they can still be changed is shown only for an Expo that is over, not for a cancelled one. Is that intended?

  Evidence: careers-industry-core/inc/expo/admin.php:532-569 (do_pay and do_table, no cic_expo_is_closed), 993-1003 (notice only when over), 1721-1741 (pay and table forms drawn unconditionally).
- `cic_expo_do_save`, **comment-mismatch, open** (`expo-admin-header-names-one-email`, found batch 2 (Expo)): The file's header comment says the one email started here is the attendee-moved mail. `cic_expo_do_save` also starts the Program Item moved mail (`cic_expo_items_moved_mail`), and through `cic_expo_review_follow` it sends Review Event moved invites.

  Evidence: careers-industry-core/inc/expo/admin.php:7-9 (header comment), 362-365 (calls cic_expo_items_moved_mail), 374-376 (calls cic_expo_review_follow).

### careers-industry-core/inc/expo/attendees.php

- `cic_expo_students_viewer`, **text-mismatch, open** (`expo-students-cancelled-says-30-days`, found batch 2 (Expo)): For a Cancelled Expo, anyone signed in who isn't staff gets `cic_expo_dir_over`. That code's message says students are shown until 30 days after the Expo, which is not why the list is hidden.

  On a cancelled Expo's page, every signed-in non-student who isn't staff (an Exhibitor's member, attending faculty or alumni, or anyone else, because this check comes before the who-may-look check) reads a sentence about the 30-day window, not about the cancellation.

  Evidence: cic_expo_students_viewer returns cic_expo_dir_over when cic_expo_students_over( end_ts, time(), status ) is true, which rules.php makes true for status 'cancelled'. This check runs before the Exhibitor and attending faculty/alum check. cic_expo_students_message gives 'Attending students are shown until 30 days after the Expo.' for that code. cic_expo_pick_current (rules.php) can make a cancelled Expo current (cancelled_from 'published'). In expo-live.js, attInner hides the box only for cic_expo_dir_not_yours and cic_expo_dir_signin, and otherwise prints ATT.err.message.

### careers-industry-core/inc/expo/day.php

- `cic_expo_day_before_for`, **text-mismatch, open** (`expo-day-before-recipients-promise-more`, found batch 2 (Expo)): The `expo_day_before` definition tells staff each presenter and accepted Panelist gets the email at 9:00. Presenters and Panelists with no account who aren't Representatives get nothing, and the email goes at the first hourly run after 9:00.

  The Settings › Emails recipients line staff read promises more than the code sends. A presenter row with no `user_id` is never matched to an account by its address in `cic_expo_people`, so even someone whose account uses that address gets nothing unless they are also an Expo Attendee or a Representative.

  Evidence: careers-industry-core/inc/expo/notify.php:914 (the definition's `to`) against careers-industry-core/inc/expo/day.php:485-490 (null for anyone who is neither an account attending or presenting nor a Representative with a link). cic_expo_day_before_send runs only from cic_expo_hourly_tick (survey.php:970), a WordPress 'hourly' cron event (survey.php:992).

### careers-industry-core/inc/expo/expos.php

- `cic_expo_package_delete`, **comment-mismatch, open** (`expo-package-delete-docblock-says-deactivates`, found batch 2 (Expo)): The docblock says a package in use 'is deactivated instead', but the function only returns false and deactivates nothing.

  Evidence: careers-industry-core/inc/expo/expos.php:272 comment; expos.php:287-289 returns false when any registration uses it; admin.php:491 cic_expo_do_package_delete tells staff 'Untick Active to stop offering it.'

### careers-industry-core/inc/expo/myexpo.php

- `cic_expo_member_reg`, **question, open** (`expo-pending-member-counts-as-exhibitor`, found batch 2 (Expo)): An approved Member of an organization whose Table Registration is only pending, or waiting on a withdrawal, counts as an `exhibitor_member`. That makes them taking part: they see My Expo and the program times, and they see Schedule Entries for the audience labelled 'Exhibitors'. CONTEXT.md says an Exhibitor needs a confirmed registration, and the code's other 'exhibitors' rule (`cic_expo_show_match`, through `cic_expo_is_exhibitor`) also asks for confirmed.

  The constant's comment says "pending is enough", so this may be intended; the question is whether the Exhibitors-only entries should show before staff confirm. `cic_expo_people` (day.php) counts the same pending Members as members.

  Evidence: careers-industry-core/inc/expo/myexpo.php:15 (CIC_EXPO_MEMBER_STATUSES = [ 'pending', 'confirmed', 'withdraw_req' ]), 30-37 (cic_expo_member_reg), 98 (exhibitor_member => null !== $reg, ORed into taking_part); rules.php:619-637 (cic_expo_entry_visible shows 'exhibitors' entries on exhibitor_member); schedule.php cic_expo_audience_label shows that audience as 'Exhibitors'; registrations.php:566-574 (cic_expo_is_exhibitor counts only 'confirmed').
- `cic_expo_release_stale`, **comment-mismatch, open** (`expo-release-stale-comment-past`, found batch 2 (Expo)): The comment says the current Expo can be cancelled or past and nothing opens up there, but the guard checks only status 'published'; a published Expo whose day has ended is still current (until staff mark it past) and is still released and promoted into.

  Evidence: careers-industry-core/inc/expo/myexpo.php:544-545 (if ( ! $expo || 'published' !== $expo['status'] ) with the comment "the current Expo can be cancelled or past (R17)"); rules.php:43 ("a published Expo whose day has ended counts as past" but keeps status published); grep finds no code that sets an Expo's status to 'past' by itself: it is one of the statuses staff choose (expos.php:10, admin.php:119).
- `cic_expo_viewer`, **dead-code, open** (`expo-viewer-never-called`, found batch 2 (Expo)): Nothing in the repository calls `cic_expo_viewer`; its would-be callers use `cic_expo_who()['viewer']` directly.

  Evidence: careers-industry-core/inc/expo/myexpo.php:118-120; grep for cic_expo_viewer across careers-industry-core, careers-industry, dev and tests finds only the definition.

### careers-industry-core/inc/expo/pitches.php

- `cic_expo_pitch_act`, **question, open** (`expo-pitch-withdraw-after-close`, found batch 2 (Expo)): Nothing checks the Expo's state for a withdrawal: an owner can withdraw a waiting pitch after the Expo is over or cancelled, while staff can no longer act on pitches then.

  Probably harmless (it only marks the pitch declined with `(withdrawn)` and sends no email), but it changes a closed Expo's record, which staff's screen treats as read-only, and it shifts the after-Expo report's pitch counts (day.php counts withdrawn apart).

  Evidence: careers-industry-core/inc/expo/pitches.php:351-419 reads no Expo; the withdraw route (rest.php:386-405) checks only cic_expo_rest_my_pitch, i.e. that the pitch's Expo is cic_expo_current(), which an ended Published Expo stays (cic_expo_pick_current's latest past) until another is current. Staff's cic_expo_do_pitch refuses on cic_expo_is_closed (admin.php:1433-1435).
- `cic_expo_pitch_create`, **question, open** (`expo-pitch-create-attend-kept-on-refusal`, found batch 2 (Expo)): An alum not yet attending is signed up (with its confirmation email) before the lock; if the pitch is then refused under the lock, the sign-up stays.

  Possibly intended (attending is harmless), but the person asked to pitch, not to attend, and gets an attending confirmation for a pitch that was refused.

  Evidence: careers-industry-core/inc/expo/pitches.php:184-189 calls cic_expo_attend before cic_expo_locked; cic_expo_attend (attendees.php:99-101) sends expo_attend_confirmed after its own lock; pitches.php:194-201 can refuse under the lock (pitch_can again, or the 5-pitch cap in a race), and a busy lock or failed insert (pitches.php:223) also refuses. Nothing undoes the sign-up.
- `cic_expo_pitch_status_label`, **dead-code, open** (`expo-pitch-statuses-constant-unused`, found batch 2 (Expo)): The constant `CIC_EXPO_PITCH_STATUSES`, set beside the status labels, is never read anywhere.

  Evidence: careers-industry-core/inc/expo/pitches.php:16 const CIC_EXPO_PITCH_STATUSES = [...]; grep over the theme, plugin, dev, tests and tools (*.php, *.js) finds no other use. The statuses are written out in cic_expo_pitch_status_label (pitches.php:20-25) and rules.php cic_expo_pitch_next.
- `cic_expo_pitch_update`, **question, open** (`expo-pitch-resubmit-cancelled-expo`, found batch 2 (Expo)): Resubmitting accepts `pitch_can`'s 'closed', which also covers an Expo that isn't Published (e.g. cancelled); the lock checks only `end_ts`, so a pitcher can resubmit to a cancelled Expo, alerting staff, who can no longer act on it.

  Evidence: careers-industry-core/inc/expo/pitches.php:247-249 allows '' and 'closed'; pitches.php:68 'closed' includes 'published' !== $expo['status']; pitches.php:265 checks only time() > end_ts. The PATCH route's cic_expo_rest_my_pitch (rest.php:72-76) only needs the pitch's Expo to be the current one, which a cancelled Expo (cancelled_from published) is until its day ends. admin.php:135-137 cic_expo_is_closed is true for cancelled, and cic_expo_do_pitch refuses then (admin.php:1433-1435).

### careers-industry-core/inc/expo/program.php

- `cic_expo_copresenter_pitches`, **question, open** (`expo-copresenter-like-misses-escaped-slash`, found batch 2 (Expo)): The narrowing LIKE runs on the raw JSON column. `wp_json_encode` writes '/' as '\/', so an address with '/' in it (allowed in a local part) would never match, and would be neither exported nor erased.

  Rare in practice. The exact comparison afterwards is on the decoded values, so only the LIKE pre-filter is affected.

  Evidence: careers-industry-core/inc/expo/program.php:413; careers-industry-core/inc/expo/pitches.php:214 and 279 (co-presenters stored with wp_json_encode).
- `cic_expo_erase_person`, **comment-mismatch, open** (`expo-erase-person-daily-release-current-only`, found batch 2 (Expo)): The comment says that after an account deletion finds the Expo busy, 'the daily task releases what's left'. But `cic_expo_release_stale` only looks at the current, published Expo, so choices at any other Expo stay.

  With `$must`, a failed `cic_expo_release_try` alerts staff and moves on. The work under the lock that follows deletes pitches and people rows, but not choices. Choices (and Workshop Places) of a deleted account at an Expo that isn't the current published one are never released by the daily task.

  Evidence: careers-industry-core/inc/expo/program.php:468-469; careers-industry-core/inc/expo/myexpo.php:551-556 (cic_expo_release_stale returns unless cic_expo_current() is published).
- `cic_expo_format_label`, **dead-code, open** (`expo-item-statuses-constant-unused`, found batch 2 (Expo)): The constant `CIC_EXPO_ITEM_STATUSES` is defined but never read. Every status check writes the words out itself.

  Attached to `cic_expo_format_label`, the nearest unit, because constants are not units.

  Evidence: careers-industry-core/inc/expo/program.php:23; grep finds no other use in careers-industry, careers-industry-core, dev, tests or tools.
- `cic_expo_person_set_moderator`, **question, open** (`expo-moderator-any-status-busy-same-false`, found batch 2 (Expo)): Any Panelist row can be made moderator whatever its status, including one still invited or one who declined. A busy Expo also returns the same false as a wrong person.

  The only check is role in (panelist, moderator). A moderator who hasn't accepted is shown nowhere (`cic_expo_person_shown` needs accepted), so the public Program can end up with no visible moderator. When `cic_expo_locked` returns `cic_expo_busy`, `true === $ok` is false and staff see the wrong-person message.

  Evidence: careers-industry-core/inc/expo/program.php:539; careers-industry-core/inc/expo/admin.php:1540-1551 (Make moderator is offered on every Panelist row), 1359-1360 (false shows 'Only a Panel’s Panelists can moderate it.').

### careers-industry-core/inc/expo/registrations.php

- `cic_expo_reg_act`, **question, open** (`expo-reg-reopen-sends-no-email`, found batch 2 (Expo)): Reopening a declined or withdrawn Table Registration sends no email to the partner, unlike every other staff action here; the switch has no 'reopen' case.

  Evidence: careers-industry-core/inc/expo/registrations.php:428-450 (switch over confirm, decline, approve_withdraw, refuse_withdraw, withdraw); admin.php:503 ('reopen' => 'Reopened %s. It’s waiting for you to confirm it.').
- `cic_expo_reg_create`, **question, open** (`expo-reg-create-lock-uses-outer-expo`, found batch 2 (Expo)): The closure run under the lock decides with the `$expo` read before the lock (status, end, reg_close, early window), contrary to `cic_expo_locked`'s docblock that what runs under the lock reads the Expos again.

  Evidence: careers-industry-core/inc/expo/registrations.php:15-16 (cic_expo_locked docblock), 203-224 (the closure uses the outer $expo for cic_expo_can's close time and cic_expo_early_on); myexpo.php:344-347 (cic_expo_choose likewise checks the Expo only before the lock).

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

- `cic_expo_show_match`, **dead-code, open** (`expo-show-match-only-reference`, found batch 2 (Expo)): No plugin or theme code calls `cic_expo_show_match`; it exists only as the PHP reference for site.js `ciShowMatch`, tested by dev/checks.php.

  Evidence: careers-industry-core/inc/expo/rules.php:364-375 docblock describes it as the rule for a Group block's Show to; grep finds no caller outside dev/checks.php (lines 792-856, which also run ciShowMatch with node and compare); careers-industry/assets/js/site.js:1330-1332 ciShowMatch does the showing.

### careers-industry-core/inc/expo/schedule.php

- `cic_expo_copy_schedule`, **comment-mismatch, open** (`expo-copy-schedule-no-lock`, found batch 2 (Expo)): `cic_expo_copy_schedule` stores entries with `cic_expo_entry_put` without holding the Expo's lock, but `entry_put`'s docblock says its caller holds that lock.

  In practice this is safe, because the target Expo was created a moment before. But the code doesn't keep the docblock's contract, and a copy into an existing Expo would not be serialized with staff's edits.

  Evidence: careers-industry-core/inc/expo/schedule.php:209: "the caller has checked it and holds the Expo's lock". schedule.php:483-519 calls cic_expo_space_save and cic_expo_entry_put, and never cic_expo_locked. Its only caller is admin.php:427 (cic_expo_do_new), on an Expo created earlier in the same request.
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

- `cic_list_pager`, **comment-mismatch, open** (`list-pager-docblock-says-nothing-printed`, found batch 4 (rest of the plugin)): The doc comment says the pager prints "nothing when everything fits on one page", but it then prints a line with the item count ("N items").

  The code prints `<p class="cic-pager description">` with "1 item" or "N items" when there is one page or none.

  Evidence: careers-industry-core/inc/helpers.php:320 (comment) against helpers.php:324-326.
- `cic_rate_ok`, **question, open** (`rate-ok-window-restarts-each-try`, found batch 2 (Expo)): Each counted try sets the transient again with the full window, so the count only expires after a whole window with no tries. It doesn't count "N tries in the last window", as the callers' comments say.

  Suppose bad survey links come in from one connection less than an hour apart. Then they add up past 30 even when no hour holds 30 of them. The survey answering page says the count is kept in a transient that lasts an hour, and the facts say "kept for an hour from the last one". `cic_rate_ok` also returns false when its own lock is busy, so a caller can answer 429 below the limit.

  Evidence: cic_rate_ok runs set_transient( $key, $n + 1, $window ) on every try it allows, which restarts the expiry. The docblock of cic_expo_survey_find (survey.php) says "once 30 have failed in an hour the answer is 429".
- `cic_send_cap`, **question, open** (`send-cap-counts-without-lock`, found batch 4 (rest of the plugin)): `cic_send_cap` counts without a lock, unlike `cic_rate_ok`, so parallel requests can each read the same count and send past the cap.

  A burst of simultaneous submissions to one address could exceed the per-address cap by the number of requests in flight. The public forms also run cic_rate_ok, so the overshoot is small, but the cap is not strict.

  Evidence: careers-industry-core/inc/helpers.php:122-128 read and write the two transients with no lock. Compare helpers.php:95-111, where cic_rate_ok takes cic_lock first, as its comment at :93 explains.

### careers-industry-core/inc/ics.php

- `cic_ics_rrule_unsupported`, **comment-mismatch, open** (`ics-header-overstates-rule-check`, found batch 4 (rest of the plugin)): The file's top comment says the reader handles FREQ, INTERVAL, COUNT, UNTIL, BYDAY and BYMONTHDAY and that a rule with any other part is reported. In fact a yearly BYMONTH that is the start's month alone and most WKST values are accepted, and a part the check doesn't know at all (like `RSCALE` or an `X-` part) is never reported.

  Accepting a yearly BYMONTH that matches the start, and a WKST that changes nothing, is right. An unknown part passing silently is the one case where the comment's promise matters: such a rule could be placed on the wrong days. Either the comment should list what is checked, or unknown parts should be reported.

  Evidence: careers-industry-core/inc/ics.php:4-5 (the header) against ics.php:279-283 (only six named parts are refused), ics.php:297-300 (a yearly BYMONTH passes when it is one value, DTSTART's month) and ics.php:318-324 (WKST is reported only for INTERVAL>1 with days on both sides of it). Run with CIC_TESTING: `FREQ=WEEKLY;RSCALE=HEBREW;X-FOO=1` gives cic_ics_unsupported [].

### careers-industry-core/inc/inquiries-admin.php

- `cic_inq_fields`, **question, open** (`inquiry-followups-not-on-staff-screen`, found batch 4 (rest of the plugin)): Follow-ups a partner adds from their account are saved on the inquiry but never shown on the staff Inquiry screen, and they leave its status as it was.

  The `/me/inquiry/followup` route in `accounts/manage.php` appends to the post meta `ci_followups` and emails Industry Relations the "Follow-up to an inquiry" email (`partner_inquiry_followup`), whose "Open the inquiry" link goes to the inquiry's edit screen. That screen's Inquiry box is built only from `cic_inq_fields`, which reads `post_content`, so the follow-up isn't there. Only `cic_me_inquiries` in `accounts/rest.php` reads `ci_followups`. The route also leaves `ci_inq_status` alone, so an inquiry marked Replied or Closed doesn't go back to New when the person writes again. Is that intended?

  Evidence: grep -rn ci_followups careers-industry-core: written only in inc/accounts/manage.php (the /me/inquiry/followup route, update_post_meta( $id, 'ci_followups', $f )), read only in inc/accounts/rest.php (cic_me_inquiries). The add_meta_boxes_ci_inquiry box in inc/inquiries-admin.php uses cic_inq_fields( $post ) and cic_inq_status only; the route never calls cic_inq_set_status.
- `cic_inq_new_count`, **question, open** (`inquiries-views-drop-trash`, found batch 4 (rest of the plugin)): The status links above the Inquiries list replace WordPress's own links instead of adding to them. The Trash, Mine and Private links disappear, so staff can reach trashed inquiries only by typing `post_status=trash` into the address.

  Merging WordPress's `trash` entry back (`$out + array_intersect_key( $views, [ 'trash' => 1 ] )`) would keep the Trash reachable. The note sits on cic_inq_new_count, which that filter calls, because the filter itself is an anonymous function.

  Evidence: careers-industry-core/inc/inquiries-admin.php:197-209: the `views_edit-ci_inquiry` filter builds `$out` (All, New, Replied, Closed) and returns it without `$views`. Administrators can still trash inquiries (`delete_posts` maps to `manage_options` through cic_admin_only_caps, careers-industry-core/inc/helpers.php:262-270).

### careers-industry-core/inc/jobs.php

- `cic_jobs_key`, **comment-mismatch, open** (`jobs-key-carries-fetch-docblock`, found batch 4 (rest of the plugin)): The docblock above `cic_jobs_key` describes `cic_jobs_fetch` (fetch, cache, last good copy, returns postings or WP_Error), not this function.

  Evidence: careers-industry-core/inc/jobs.php:45-48: the comment 'Fetch + cache. On failure, returns the last good copy…' sits directly above `function cic_jobs_key()` at :49. `cic_jobs_fetch` at :55 has no comment of its own.

### careers-industry-core/inc/pathways.php

- `cic_pathways_convert`, **performance, open** (`pathways-convert-retries-every-request`, found batch 4 (rest of the plugin)): A conversion that can't finish runs again in full on every request (front-end visits included), clears the saved site data each time, and leaves `cic_site_data` unable to cache, with nothing telling staff.

  When `$failed` is set (a `wp_insert_post` failure at line 222, or a `ci_pathway_<major>` value the field's cleaning refuses at line 239), `cic_pathways_v` is never set (lines 249-273). The function is on `init` (line 278), so every later request takes the lock, reads every Role Title and Pathway, retries, and calls `cic_bust_site_data()` unconditionally (line 274). `cic_site_data` only saves its transient when `cic_pathways_v === '1'` (site-data.php:138), so the whole site data is also rebuilt every time it is asked for. A failure that keeps happening (for example a value the `pick` cleaning always refuses) would make this permanent, and the only signal is the `done: false` it returns, which nothing but the test route in tests/e2e/mu-plugins/ci-e2e.php reads.

  Evidence: careers-industry-core/inc/pathways.php:154, 222-224, 239-241, 249, 274, 278; careers-industry-core/inc/site-data.php:138

### careers-industry-core/inc/privacy.php

- `cic_priv_groups`, **question, open** (`priv-export-mixes-utc-and-local-times`, found batch 4 (rest of the plugin)): Several export groups print stored UTC datetimes as they are, with no zone named (consent When, Event sign-up Signed up, invitation Sent, Reviewer sign-up Signed up, Review Session Booked, waitlist Joined, email Queued and Sent, activity When). The Expo group converts its UTC times to Chicago or the site's zone, so one export mixes clocks.

  The Expo part's comment (R6, R11, R14) says stored UTC times are shown in the site's zone, and the end-to-end test checks that for the Expo. The other groups' values are written with `current_time( 'mysql', true )` (UTC) and exported raw. `cic_priv_date` uses WordPress's zone for timestamps.

  Evidence: careers-industry-core/inc/privacy.php:254, 336, 561, 683, 745, 801, 1089-1090, 1122 (raw values) vs privacy.php:855, 871, 883, 958-967 (converted); accounts/core.php:355 (log `at`), 460 (mail queue `created`), 498 (`sent_at`); accounts/rest.php:633 (consent `at`); accounts/signups.php:337; reviews/reviewers.php:193 and 212; reviews/change.php:701 and 712; reviews/sessions.php:333 (waitlist); accounts/invites.php:265 (all `current_time( 'mysql', true )`).
- `cic_priv_groups`, **question, open** (`priv-log-eraser-matches-substring`, found batch 4 (rest of the plugin)): The cic-log eraser blanks the detail of every activity log row whose detail contains the address anywhere, so erasing one address also empties rows about longer addresses that contain it (erasing `ann@…` also matches `joann@…`).

  Evidence: careers-industry-core/inc/privacy.php:1140 (`UPDATE … SET detail = '' WHERE detail LIKE %s` with `'%' . $wpdb->esc_like( $email ) . '%'`).
- `cic_priv_groups`, **question, open** (`priv-rev-erasers-count-failures-as-busy`, found batch 4 (rest of the plugin)): The rev_reviewers and rev_sessions erasers count any cic_rev_change error other than cic_rev_none as busy. So a failed write (cic_rev_save) or a data-rule error is reported to staff as CIC_PRIV_REV_BUSY. During account deletion ($must), rev_sessions then returns early and leaves the student's sessions in place, pointing at an account that is about to be deleted.

  With `force`, `cic_rev_with_event` never returns `cic_rev_busy`, so during account deletion only a real failure can reach this branch. The delete_user closure ignores the eraser's answer, so nothing runs it again.

  Evidence: careers-industry-core/inc/privacy.php:711-713 and 771-774 (`is_wp_error( $ok ) && 'cic_rev_none' !== $ok->get_error_code()` counts as busy; `return [ false, false, [ CIC_PRIV_REV_BUSY ], false ]`); privacy.php:1223 ignores the eraser's answer; reviews/change.php:50-52 (force skips the busy error) and 67-68 (cic_rev_change can return cic_rev_rule, cic_rev_cause or cic_rev_save, a rolled-back write).
- `cic_priv_groups`, **dead-code, open** (`priv-secret-meta-constant-unused`, found batch 4 (rest of the plugin)): Nothing reads CIC_PRIV_SECRET_META. Its comment ("erased, never exported") is only half true: cic_2fa, cic_2fa_secret, cic_2fa_step and cic_fails are also in CIC_PRIV_KEEP_META, so the account eraser keeps them.

  Secrets stay out of the export only because the account export reads just `cic_profile` and the `cic_` keys of CIC_PRIV_LABELS. The account eraser deletes every `cic_` user meta that is not in CIC_PRIV_KEEP_META (and is not `cic_files` or `cic_photo`), so of this list it erases only `cic_2fa_new`, `cic_ecode` and `cic_actas`. The end-to-end test expects `cic_2fa_secret` to survive erasing.

  Evidence: careers-industry-core/inc/privacy.php:15-16 (the constant and its comment); privacy.php:33-36 (the same keys in CIC_PRIV_KEEP_META); privacy.php:223 (the eraser's test uses only CIC_PRIV_KEEP_META); grep finds no other use of CIC_PRIV_SECRET_META in careers-industry, careers-industry-core, dev or tests; tests/e2e/specs/16-privacy.spec.js:38 (expects ['cic_2fa_secret', 'cic_status'] after erasing).
- `cic_privacy_settings`, **text-mismatch, open** (`privacy-settings-list-leaves-out-groups`, found batch 4 (rest of the plugin)): Settings › Personal data says the export and erase tools cover "the account and profile, uploaded files, consent, event sign-ups, saved jobs, advising requests, inquiries, invitations, Contacts staff keep about the person, emails sent and the activity log". They also cover job postings and studio proposals, the four portfolio review groups and the Illinois Design Expo.

  Evidence: careers-industry-core/inc/privacy.php:1249 (the note); groups added in cic_priv_groups but not named there: cic-submissions (privacy.php:500), rev_answers (579), rev_reviewers (651), rev_sessions (718), rev_waitlist (782), cic-expo (815). The wp_privacy_personal_data_exporters and _erasers filters register every group.

### careers-industry-core/inc/relationships/admin.php

- `cic_plan_lines`, **bug, open** (`plan-box-esc-html-entity-in-title`, found relationships phase 10, Task 2 review): The Plan box, the Expo's Plan section and the task pickers print each task title and the template's name with `esc_html`, which doesn't encode an entity again, so a title typed as `Book A &amp; B` shows as "Book A & B", not as typed.

  Task titles and template names are kept as written (`cic_tp_text`), so `&amp;` is stored as those five characters. `esc_html` (`_wp_specialchars` with double encoding off) leaves an existing entity as it is, and the browser then reads it as `&`. Tasks (Partners › Tasks) draws the same title with `relEsc` (`relationships.js`), which encodes every `&`, so it shows as typed there and not in the box. Only the display is wrong: nothing unsafe gets through. `cic_kp_box_list` in `knowledge.php` had the same pattern and now uses `htmlspecialchars( …, ENT_QUOTES, 'UTF-8', true )`; doing the same in `cic_plan_lines` would close it. Two more places print a task's title in an `<option>` with `esc_html( $t['title'] )` and decode the same way: `cic_plan_select` (admin.php:185, the Plan box's task select) and `cic_plan_new_expo_field` (admin.php:286, the new Expo's task field).

  Evidence: careers-industry-core/inc/relationships/admin.php, `cic_plan_lines` (`esc_html( $t['title'] )` and `esc_html( 'Plan from ' . $steps[0]['plan']['templateName'] )`), and :185 and :286 (`esc_html( $t['title'] )` in an `<option>`); careers-industry-core/inc/relationships/tasks.php, `cic_task_clean` (`cic_tp_text`); careers-industry-core/assets/relationships-tasks.js (`relEsc( t.title )`).

### careers-industry-core/inc/relationships/import.php

- `cic_imp_plan_contact`, **question, open** (`import-tag-typed-amp-split-at-semicolon`, found WordPress 7.2 end-to-end failures): A tags cell that holds a typed `&amp;` is split at its semicolon, so `R &amp; D` becomes two tags, `R &` and `D`.

  Tags are separated by semicolons or commas, and the split doesn't know about entities. A tag typed as `R & D` is one tag, as expected; only the literal text `&amp;` is split. Re-importing the same file or its export still changes nothing. Recognising `&amp;` (or decoding entities before splitting) would keep it one tag.

  Evidence: careers-industry-core/inc/relationships/import.php, `cic_imp_plan_contact` (`cic_imp_list( $in['tags'] ?? '', true )`); careers-industry-core/inc/relationships/csv.php, `cic_imp_list` (`preg_split( '/[;,]/', … )`). Spec 44 imports `E2E Imp x<y; E2E Imp R &amp; D` and gets three tags.
- `cic_imp_values`, **question, open** (`imp-list-cell-separator-in-a-name`, found relationships phase 5, task 2 (export)): An export joins a Contact's past Organizations and tags with "; ", and nothing stops an Organization name holding a semicolon, or a tag holding a semicolon or a comma (an import splits tags on both), so such a record would not come back the same from its own export. The same holds for a plan template step's checklist items and link labels, joined with "; " too.

  The plan's ruling 9 chose semicolons because Organization names can hold commas. A name like "Smith; Jones" is still allowed by `cic_org_create` and the edit screen, and a tag like "Board, alumni" by the Tags screen. Rare at this site's size; the import reports the pieces of such a past Organization as Organizations it can't find (a problem on the row), and adds such a tag as two tags. Escaping the separator, or refusing it in names and tags, would close it.

  Evidence: careers-industry-core/inc/relationships/import.php, `cic_imp_values` (`implode( '; ', ... )` for `past_organizations` and `tags`); careers-industry-core/inc/relationships/csv.php, `cic_imp_list` (splits on `;`, and on `,` when asked); import.php, `cic_imp_plan_contact` (past Organizations on semicolons only, tags on both); import.php, `cic_imp_values` and `cic_imp_link_cell` (a step's `checklist` and `links`), read back by `cic_imp_plan_step` on semicolons. `docs/editing.md` names the step case under Limits.

### careers-industry-core/inc/relationships/knowledge.php

- `cic_kp_event_box`, **question, open** (`knowledge-event-box-stale-after-first-save`, found relationships phase 10, Task 4): In the block editor, a new Event's Knowledge pages box keeps the auto-draft version (no Add a page) after the first save, until the screen is reloaded.

  The box is drawn by PHP when the edit screen loads, from the post's status then (`auto-draft`). The block editor saves without reloading, so the box isn't drawn again and the missing Add a page stays until a reload. Nothing wrong is shown, but staff may not see why the link is missing.

  Evidence: careers-industry-core/inc/relationships/knowledge.php, `cic_kp_event_box` (the `auto-draft` test).
- `cic_kp_events`, **performance, open** (`knowledge-event-picker-loads-all-events`, found relationships phase 10, Task 4): `cic_kp_events()` loads every Event (`numberposts` -1) and sorts them all before keeping the first 500, so a site with many Events loads them all on each load of a screen the Relationships app draws.

  The 500 limit (Ruling 7) is applied after the sort, which is what puts the newest first, so a query-level limit would need the sort in the query (by `cic_ev_start` meta). The Events are loaded with their term cache off, but every post and its start meta is still read.

  Evidence: careers-industry-core/inc/relationships/knowledge.php, `cic_kp_events` (`get_posts` with `numberposts` -1, then `array_slice( $out, 0, 500 )`).

### careers-industry-core/inc/relationships/page.php

- `cic_rel_page_config`, **dead-code, open** (`rel-config-trashurl-bulkmax-unread`, found bulk actions phase 1, docs close-out (2026-12-17)): `cicRel.trashUrl` and `cicRel.bulkMax` are sent to the page but no script reads them.

  The plan put them in the config for the Bulk actions script. `relationships-bulk.js` never reads either: the Trash link staff use is the header's "Trash ({n})" from `cic_orgs_tabs`, and "Select all {N} matching" can select more than `bulkMax`, which the route then refuses with "Too many at once: choose 5000 or fewer." in the notice. Either use them (link the notice to the Trash, warn before Apply) or drop them.

  Evidence: careers-industry-core/inc/relationships/page.php#cic_rel_page_config (`'trashUrl'`, `'bulkMax'`); no `trashUrl` or `bulkMax` in careers-industry-core/assets/ or tests/.

### careers-industry-core/inc/relationships/plan-follow.php

- `cic_plan_moved`, **question, open** (`plan-moved-date-removed-then-set-keeps-old-dues`, found relationships phase 7, task 4 review): Removing an Event's or Expo's date and then setting a new one leaves its open plan steps due on the dates the old date gave them.

  Removing the date moves nothing (`$to_day` empty). The next save comes from no old day, so `$days` is 0 and only a step with no due date gets one (`cic_plan_due` from `cic_task_offset`); a step whose due date was computed from the removed date keeps it, as does any date staff gave it. The site can't tell a due date computed from the old date from one staff typed. Staff move those steps by hand. Remembering the last real day (in meta, when the date is removed) would let the next date move them by the real difference.

  Evidence: careers-industry-core/inc/relationships/plan-follow.php, `cic_plan_moved` (returns at once for an empty `$to_day`; with an empty `$from_day` it sets a due date only where `cic_task_due` is empty).

### careers-industry-core/inc/relationships/rest.php

- `cic_rel_contact_save`, **bug, open** (`contact-tags-saved-by-name-slug-first`, found bulk actions phase 2, branch review (2026-12-17)): A Contact's Tags are saved by name, and WordPress finds a Tag by its slug first, so where two Tags share a slug ("A B" and "A & B", "Cafe" and "Café", "RD" and "R&D") saving can give the Contact the other one.

  `cic_rel_contact_save` passes the Tags' names to `wp_set_object_terms`, which looks each one up with `term_exists`: by `sanitize_title( $name )` first, and by name only when no slug matches. "A & B" and "A B" both give the slug `a-b`, so the first Tag made wins. Every save sends the Contact's whole Tag list, so a panel Save details, and a bulk Add tag or Remove tag (`cic_rel_bulk_contact`, which goes through the same function on purpose: Global constraint 1 of the bulk actions brief), can swap an untouched Tag for its slug-twin. The bulk route's exact-name check (`cic_rel_bulk_route`) only picks the Tag the person meant; the save can still write the other. Writing Tags by term ID (`wp_set_object_terms` with IDs, or `wp_add_object_terms` / `wp_remove_object_terms`) in both the panel and bulk, or refusing a new Tag whose slug another has, would avoid it. Found in bulk actions phase 2's branch review; left for the owner.

  Evidence: careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save (`wp_set_object_terms( $cid, $tags, 'ci_contact_tag' )` with names), careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact (`cic_rel_contact_save( $cid, [ 'tags' => … ], false )`).

### careers-industry-core/inc/reviews/admin.php

- `cic_rev_admin_reviewers`, **performance, open** (`rev-admin-reviewers-reads-twice`, found batch 1 (Reviews)): It reads the Reviewers a second time only to see whether there are none.

  Evidence: careers-industry-core/inc/reviews/admin.php:700, admin.php:741.
- `cic_rev_clock`, **dead-code, open** (`rev-clock-never-called`, found batch 1 (Reviews)): Nothing in the repository calls `cic_rev_clock`.

  Evidence: careers-industry-core/inc/reviews/admin.php:85-87 (a repository-wide search finds only its definition).
- `cic_rev_do_reviewer`, **dead-code, open** (`rev-do-reviewer-unused-wpdb`, found batch 1 (Reviews)): It declares `global $wpdb` but never uses it.

  Evidence: careers-industry-core/inc/reviews/admin.php:298.
- `cic_rev_do_status`, **text-mismatch, open** (`rev-status-message-says-emailed-when-unchanged`, found batch 1 (Reviews)): The message says "They’ve been emailed." even when the status was already the one asked for and no email went out.

  When the status does not change, `cic_rev_set_status` returns `true` and queues no email (its locked closure returns `null`). That is not a `WP_Error`, so the success message is still shown, for example after the same button is pressed twice in two tabs.

  Evidence: careers-industry-core/inc/reviews/admin.php:335-342; careers-industry-core/inc/reviews/reviewers.php:467-468, reviewers.php:484-486.
- `cic_rev_do_status`, **question, open** (`rev-status-no-action-back-to-pending`, found batch 1 (Reviews)): No staff action sets a Reviewer's sign-up back to pending, though `cic_rev_set_status` accepts `pending`.

  Only `approve`, `reinstate` and `decline` are taken, and the Reviewers table only offers those buttons.

  Evidence: careers-industry-core/inc/reviews/admin.php:327-342, admin.php:720-725; careers-industry-core/inc/reviews/reviewers.php:455.

### careers-industry-core/inc/reviews/change.php

- `cic_rev_change`, **comment-mismatch, open** (`rev-change-docblock-omits-event`, found batch 1 (Reviews)): `cic_rev_change`'s docblock says it returns `[ 'sessions' => … ]`, but it also returns `event`: the Review Event's ID, or its new ID after a rekey.

  Evidence: careers-industry-core/inc/reviews/change.php:67-68, careers-industry-core/inc/reviews/change.php:114-117.
- `cic_rev_change_facts`, **performance, open** (`rev-change-facts-reads-waitlist-for-every-cause`, found batch 1 (Reviews)): `cic_rev_change_facts` reads the waitlist for every event cause (`event_cancelled`, `event_moved`, `zoom_changed`, `event_place_changed`), but only `event_cancelled` uses `waiting`.

  Evidence: careers-industry-core/inc/reviews/change.php:173-177, careers-industry-core/inc/reviews/change.php:682-686.
- `cic_rev_change_plan`, **text-mismatch, open** (`rev-cancelled-email-to-text-misses-pending-and-waitlist`, found batch 1 (Reviews)): The `rev_event_cancelled` email's "to" text says "Everyone booked, and the approved Reviewers", but the plan also emails pending Reviewers and the students on the waitlist.

  Evidence: careers-industry-core/inc/reviews/notify.php:336, careers-industry-core/inc/reviews/change.php:677-686.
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

- `cic_rev_takes_changes`, **comment-mismatch, open** (`rev-lifecycle-only-file-comparing-status-untrue`, found batch 1 (Reviews)): lifecycle.php's top comment says "Only this file compares a Review Event's status", but other files compare it too.

  For example: the `event_moved` plan in change.php (`'moved'`), `cic_rev_other_dates_pick` (`'active'`), admin.php (`'moved'`) and `events/booking.php` (`'moved'`).

  Evidence: careers-industry-core/inc/reviews/lifecycle.php:4-5, careers-industry-core/inc/reviews/change.php:457, careers-industry-core/inc/reviews/reviewers.php:649, careers-industry-core/inc/reviews/admin.php:636, careers-industry-core/inc/events/booking.php:180.

### careers-industry-core/inc/reviews/notify.php

- `cic_rev_remind`, **comment-mismatch, open** (`rev-daily-lock-comment-reason-wrong`, found batch 1 (Reviews)): The comment on the `rev_daily` lock says an overlapping run would send each Reviewer a partial schedule. But each Reviewer is claimed (`scheduled` 0 to 1) before their list is read, so only one run ever sends a given Reviewer's schedule, even without the lock.

  Only the run whose `UPDATE ... SET scheduled = 1 WHERE ... scheduled = 0` changes the row goes on to read that Reviewer's booked sessions and send. Student reminders are claimed the same way. The lock still saves duplicate work, but the reason the comment gives does not hold.

  Evidence: careers-industry-core/inc/reviews/notify.php:702-705,766-772.
- `cic_rev_remind_run`, **text-mismatch, open** (`rev-reminders-setting-label-omits-reviews`, found batch 1 (Reviews)): The "Event reminders" setting ("Email people the day before an event they signed up for") also turns off the students' Portfolio review reminders and the Reviewers' schedules, but its label says nothing about Portfolio reviews.

  `cic_rev_remind_run` returns at once when `cic_acct_opts()['reminders']` is empty. The Session Survey and its reminder (`cic_rev_survey_tick`) do not read the setting.

  Evidence: careers-industry-core/inc/reviews/notify.php:716-718; careers-industry-core/inc/accounts/admin.php:895; careers-industry-core/inc/reviews/survey.php:227-231.
- `cic_rev_remind_run`, **text-mismatch, open** (`rev-student-reminder-can-be-two-days-early`, found batch 1 (Reviews)): When a Review Event's booking closes more than 24 hours before it starts, a student's reminder can go out up to 36 hours ahead, two calendar days early, but the email says "Your portfolio review is tomorrow".

  `cic_rev_timing`'s `remind` is `now >= min( close, start - 86400 )`, so with `close_hours` over 24 (staff can set up to 168) it is true from close. The query then takes every booked session starting within `CIC_REV_REMIND_AHEAD` (36 hours), and the hourly run sends as soon as a session enters that window. Example: with `close_hours` 48, a 9 am Monday review is reminded at about 9 pm on Saturday. With the default `close_hours` of 24, the reminder waits until 24 hours before the event starts.

  Evidence: careers-industry-core/inc/reviews/notify.php:257-260,691,724,731; careers-industry-core/inc/reviews/lifecycle.php:36; careers-industry-core/inc/reviews/admin.php:36; careers-industry-core/inc/reviews/events.php:50.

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
- `cic_rev_reviewer_can`, **question, open** (`rev-reviewer-can-claims-on-permission-check`, found batch 1 (Reviews)): `cic_rev_reviewer_can` is a permission check, and it runs even for GET requests, but it can write to the database: through `cic_rev_claim` it links an unclaimed sign-up to the signed-in account and blanks its token.

  It is the `permission_callback`, through `cic_rev_rest_can` and `cic_rev_rest_session_can`, of `GET /ci/v1/reviews/reviewer/(?P<rid>\d+)` and the other sign-up and session routes. It is surprising for a permission check to change who owns a row and switch off the private link. `cic_rev_mine` and `cic_rev_reviewing` also claim when they only read.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:428, careers-industry-core/inc/reviews/reviewers.php:348-370, careers-industry-core/inc/reviews/rest.php:109.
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
- `cic_rev_session_update`, **question, open** (`rev-session-update-outside-lock`, found batch 1 (Reviews)): Changing what a student shares writes to the sessions table outside the event's lock, and returns `true` whatever the update did.

  The docblock of `cic_rev_with_event` calls it "the one lock every change to a Review Event, its Reviewers' times or its sessions takes". This update touches no time or status, so going without the lock may be on purpose. `$wpdb->update`'s result is not checked either.

  Evidence: careers-industry-core/inc/reviews/sessions.php:249-260; careers-industry-core/inc/reviews/change.php:36-37.

### careers-industry-core/inc/reviews/survey.php

- `cic_rev_survey_tick`, **question, open** (`rev-survey-tick-skipped-rows-block-limit`, found batch 1 (Reviews)): The first survey query takes at most 500 rows, lowest ID first, and rows skipped without a claim stay `survey = 0` forever. Example: a booked session at a cancelled event (the event cancel leaves past sessions `booked`). If more than 500 of these pile up, sessions that are due would never be surveyed.

  Rows at a cancelled or missing event are `continue`d before the claim, so they are read again every hour and keep their place at the front of `ORDER BY id LIMIT 500`. `event_cancelled` only cancels sessions still to come, so a session that ended less than an hour before the cancel stays `booked` with `survey = 0`. Rows whose real end is later than the 5-minute bound are only skipped for a while.

  Evidence: careers-industry-core/inc/reviews/survey.php:236-242; careers-industry-core/inc/reviews/change.php:638-652.

### careers-industry-core/inc/security.php

- `cic_login_limit`, **question, open** (`login-limit-window-restarts`, found batch 4 (rest of the plugin)): Below 10, each wrong try at wp-login.php starts the 15 minutes again, so 10 wrong tries with gaps under 15 minutes lock the connection out, though the comment says '10 … in 15 minutes'. Tries refused while locked out are not counted, so the lockout ends 15 minutes after the 10th.

  The count is keyed by client address (`cic_client_ip`), so on a shared campus or office address everyone's wrong tries count together. Since the audit fixes (finding 9) a refused try while locked out no longer adds to the count or restarts the window, so a lockout always ends; the window below 10 still slides. That may be intended, but it isn't what the wording says.

  Evidence: careers-industry-core/inc/security.php:144-149 in `cic_login_limit`: at 10 or more it refuses without writing; otherwise a WP_Error `$user` writes `set_transient( $k, $n + 1, 15 * MINUTE_IN_SECONDS )`, which resets the expiry.

### careers-industry-core/inc/seed.php

- `cic_seed_post`, **comment-mismatch, open** (`seed-header-says-never-overwrites`, found batch 4 (rest of the plugin)): The file header says each seed part "never overwrites edits", but when a post with the same title already exists, `cic_seed_post` writes every given field over it with `update_post_meta` (for Role Titles, their `ci_pathway_id` / `ci_pathway_gd` links).

  Only matters for a site where staff made a same-titled post before the part ran. Majors passed in are merged, not overwritten (:65-67).

  Evidence: careers-industry-core/inc/seed.php:3 ("Each part runs once and never overwrites edits"), :42-51 (finds an existing post by title), :62-64 (`update_post_meta( $id, 'ci_' . $k, $v )` regardless), :111 (Role Titles seeded with Pathway meta, then `cic_role_sync_majors` replaces their majors).
- `cic_seed_samples`, **comment-mismatch, open** (`readme-says-one-sample-portfolio`, found batch 4 (rest of the plugin)): careers-industry-core/README.md says "A sample draft is added for Featured portfolios" (one), and careers-industry/README.md says activation adds "a sample Featured portfolios draft", but `cic_seed_samples` adds a Draft for each of the eight entries in its list.

  Evidence: careers-industry-core/README.md, Collections › Starter content: "A sample draft is added for Featured portfolios. … replace its details"; careers-industry/README.md:14 ("plus a sample Featured portfolios draft"). careers-industry-core/inc/seed.php:139-148 (eight entries) and :149-164 (one `cic_seed_post` per entry, status `draft`).

### careers-industry-core/inc/uninstall-wipe.php

- `cic_uninstall_wipe`, **dead-code, open** (`wipe-clean-post-cache-zero-no-op`, found batch 4 (rest of the plugin)): `clean_post_cache( 0 )` clears nothing: WordPress's `clean_post_cache` looks the post up with `get_post`, and ID 0 names no post (with no global post while uninstalling), so it returns at once.

  Harmless, but the line suggests the post cache is cleared there. It could be removed, relying on the later `wp_cache_flush()`.

  Evidence: careers-industry-core/inc/uninstall-wipe.php:118. The object cache is emptied anyway by `wp_cache_flush()` at :174.
- `cic_uninstall_wipe`, **comment-mismatch, open** (`wipe-comment-says-attachments-go`, found batch 4 (rest of the plugin)): The comment says revisions and attachments of the plugin's posts are deleted with them, but the query takes only revisions, so attachments (an Event's photo, for example) stay in the Media Library after a full wipe.

  Either the comment (and README) should say attachments stay, or the query should also take `post_type = 'attachment'` children (and their files on disk, which a direct SQL delete would not remove).

  Evidence: careers-industry-core/inc/uninstall-wipe.php:109-110: comment "revisions and attachments of these posts go too (their parent)"; the query is `post_type IN ($types) OR post_parent IN (SELECT ID … WHERE post_type IN ($types)) AND post_type = 'revision'`. AND binds tighter than OR, so a child counts only when it is a revision. careers-industry-core/README.md (Personal data and uninstalling) also says the posts are removed without mentioning that their uploads stay.
- `cic_uninstall_wipe`, **comment-mismatch, open** (`wipe-header-says-direct-queries-for-roles`, found batch 4 (rest of the plugin)): The file header says posts, terms and roles are removed with direct queries; roles are removed with WordPress's own `remove_role`, `WP_User::remove_role` and `WP_Role::remove_cap`, and the policy pages with `wp_delete_post`.

  Evidence: careers-industry-core/inc/uninstall-wipe.php:4-5 ("posts, terms and roles are removed with direct queries") vs :140-163 (get_users / remove_role / remove_cap) and :115-117 (wp_delete_post).
- `cic_wipe_private_dirs`, **question, open** (`wipe-private-dir-mark-tied-to-site-url`, found batch 4 (rest of the plugin)): The folder's mark includes an md5 of the site address, so after a site moves to a new address the mark no longer matches and "Also delete all of its data" silently leaves students' resumes, portfolios and photos on disk.

  Is this the intended trade-off (never delete a folder that might belong to another site)? If so, the wipe could report the kept folder (the dry run already returns `folders`), or files.php could rewrite the mark when the recorded folder's mark is this site's old one.

  Evidence: careers-industry-core/inc/uninstall-wipe.php:34 (mark from `get_option( 'siteurl' )`) and :46 (folder kept only when `.cic-private` equals the mark). careers-industry-core/inc/accounts/files.php:28-30 and :72-77: the mark file is written only when missing, so an old mark is never updated, and `cic_private_dir_used` is updated only when the mark matches.

### careers-industry-core/inc/updater.php

- `CI_GitHub_Updater::release`, **dead-code, open** (`updater-release-force-unused`, found batch 4 (rest of the plugin)): `release( $force )` has a `$force` argument that skips the cached copy, but no caller passes it; Check again works by deleting the transient instead.

  Evidence: careers-industry-core/inc/updater.php:68-69; every call is `self::release()` (:123, :241, :263, :284) or `CI_GitHub_Updater::status()` (inc/admin-menu.php:955); grep for `release( true` finds nothing. The same file is copied in careers-industry/inc/updater.php.

### careers-industry/assets/js/account.js

- `advisingTab`, **comment-mismatch, open** (`account-advising-tab-comment-says-faculty-inquiries`, found batch 6 (theme JavaScript)): The comment says faculty see inquiries, but the function returns before the inquiries part for faculty, and faculty have no Advising tab at all.

  Evidence: careers-industry/assets/js/account.js:614 ("faculty: inquiries"), 616 and 625 (`if (k === 'student' || k === 'faculty') return out;`). careers-industry-core/inc/accounts/rest.php (`if ( 'faculty' !== $k )` before the advising tab).
- `appsTab`, **dead-code, open** (`account-apps-tab-order-unused`, found batch 6 (theme JavaScript)): appsTab builds `order`, the list of stage keys, and never uses it.

  Evidence: careers-industry/assets/js/account.js:486 (`var order = STAGES.map(...)`); nothing in appsTab (483-497) reads `order`.
- `jobsTab`, **question, open** (`account-opts-sub-labels-unguarded`, found batch 6 (theme JavaScript)): jobsTab and propsTab read `D.opts.subLabels` without checking D.opts, which cic_me_data sends as null when CIC_JOB_PROGRAMS isn't defined. The form lines guard with `D.opts || {}`.

  This only matters if submissions.php isn't loaded while the person still has a job or proposal. That is unlikely in practice, but the two guards disagree.

  Evidence: careers-industry/assets/js/account.js:1215 vs 1227, and 1254. careers-industry-core/inc/accounts/rest.php:192 (`'opts' => defined( 'CIC_JOB_PROGRAMS' ) ? [...] : null`). The constant is defined in submissions.php:15.
- `overviewTab`, **dead-code, open** (`account-overview-tab-faculty-admin-branches-unused`, found batch 6 (theme JavaScript)): overviewTab's Administrator cases never run. renderTab calls it only for a student or an Administrator, and an Administrator always gets adminTab first. (Its faculty branch, which never ran either, was removed in Site tour phase 1, Decision 16.)

  Two Administrator cases are left in overviewTab: the empty list of Next steps (`steps = k === 'admin' ? [] : [...]`) and the Administrator tools section drawn when there are no steps. For the same reason, expoInvitesCard's Administrator check never matches from either caller (overviewTab is student-only in practice, overview2 is never for an Administrator), and profileTab's `std` never covers an Administrator.

  Evidence: renderTab in careers-industry/assets/js/account.js (`std` is student or admin; an Administrator returns adminTab unless TAB is students), overviewTab's `k === 'admin' ? []` and its `sec('Administrator <i>tools</i>', …)` when `steps` is empty. The faculty branch (`if (k === 'faculty') { … 'Coming next' … }`) is gone, and `dev/checks.php` checks it stays gone.
- `profileTab`, **text-mismatch, open** (`account-sharing-form-says-partners-open-soon`, found batch 6 (theme JavaScript)): The sharing form always says "Partner and alumni accounts open soon. Until then, only ID and GD faculty and Industry Relations can see what you share.", whatever CI.acct.extOpen says. Invited partners and alumni with directory access can already see shared profiles.

  Evidence: careers-industry/assets/js/account.js:663. careers-industry-core/inc/accounts/perms.php:32 (directory is on by default for faculty, employer, community and alumni), rest.php (Students tab for any approved user with cic_directory), and renderJoin's invitation path at account.js:1005-1016.
- `reviewsTab.item`, **question, open** (`account-pill-withdrawn-uncolored`, found batch 7 (theme styles, data, templates and patterns)): `account.css` colors `.ac-pill` for only eight statuses: pending, waitlist, approved, confirmed, declined, cancelled, expired and closed. A Reviewer's offer can be 'withdrawn', and that pill has the pill's shape but no background or color of its own.

  `reviewsTab.item` builds the pill's class straight from the server's status. CSS files have no units, so the note sits here.

  Evidence: account.css:62-65; account.js:516 (REV_STATUS includes withdrawn: 'Withdrawn') and 569 ('<span class="ac-pill ' + esc(x.status) + '">'). The Core plugin sets Reviewer status 'withdrawn' (careers-industry-core/inc/reviews/change.php:612).
- `siRender`, **dead-code, open** (`account-si-render-focus-unused`, found batch 6 (theme JavaScript)): No caller ever passes siRender's `focus` parameter.

  Evidence: careers-industry/assets/js/account.js:982 and 986. All 11 calls in the file are `siRender()`.
- `stat`, **dead-code, open** (`account-css-weights-overridden`, found batch 7 (theme styles, data, templates and patterns)): `account.css`'s block 'weights: big numbers light, titles medium' uses `!important` to set font-weight 300 on `.ac-stat .v` and 500 on `.ac-item h3`, `.ac-sec h2` and `.ac-empty b`. So the 800 and 700 weights the same file sets earlier never apply.

  CSS files have no units, so this note sits on `stat`, which draws `.ac-stat .v`.

  Evidence: account.css's block at the end (`.ac-stat .v { font-weight: 300 !important; }`, `.ac-item h3, .ac-sec h2 { font-weight: 500 !important; }`, `.ac-empty b { font-weight: 500 !important; }`) overrides the weights in the earlier font shorthands of `.ac-sec > h2` (800), `.ac-stat .v` (800), `.ac-item h3` (700) and `.ac-empty b` (700); account.js#stat draws `.ac-stat .v`.
- `tabsFor`, **dead-code, open** (`account-fallback-tab-lists-unused-and-drifted`, found batch 6 (theme JavaScript)): The fallback tab lists in tabsFor and tabsFor2 run only when D.tabs is empty, which cic_me_data never sends for a signed-in account. They have also drifted from cic_account_tabs: the student fallback has no Portfolio reviews tab, and tabsFor2 adds Portfolio reviews for booked sessions without the approved-Reviewer check.

  Evidence: careers-industry/assets/js/account.js:105-109 and 1070-1085. careers-industry-core/inc/accounts/rest.php:13-91 (cic_account_tabs) and rest.php:109 (`'tabs' => array_map(..., cic_account_tabs( $uid ))`, empty only when the user can't be found).
- `tsMount.go`, **performance, open** (`account-turnstile-mount-retries-forever`, found batch 6 (theme JavaScript)): When the Turnstile script never loads (blocked, or offline), go tries again every 250 ms for as long as the page is open. Each siRender or renderJoin drawing starts another such loop for the box it shows. Loops for replaced cards keep their old, detached box and draw a widget into it if the script ever arrives.

  Evidence: careers-industry/assets/js/account.js:904-907 (`if (!window.turnstile) return setTimeout(go, 250);`), 903 (tsMount stops when the step has no #ts-<id> box), 985 (siRender calls tsMount for si, fg and rs, and only the box on the card mounts), 99, 1003 and 1036.

### careers-industry/assets/js/block-options.js

- `apply`, **question, open** (`block-options-dark-preview-new-iframe`, found batch 6 (theme JavaScript)): Preview in dark mode sets data-theme only on the documents present at the click; a canvas iframe made later (for example after switching device preview) lacks it while the switch stays on.

  Evidence: careers-industry/assets/js/block-options.js:100-105 - `apply` runs only from the toggle's onChange; nothing applies it again when the editor-canvas iframe is made again.
- `showLabel`, **comment-mismatch, open** (`block-styles-comment-misses-social-links`, found batch 9 (Learn lessons: parts 1–4 and 6)): The comment in block-styles.php's init code says block-options.js removes WordPress's own button, separator, quote, image and table styles, but block-options.js also removes the social-links styles (logos-only, pill-shape, default).

  Minor: the comment's list is incomplete. The codebase page for block-styles.php already lists social links correctly. Neither the comment (in an anonymous `init` function in block-styles.php, which has no units) nor the list (in an anonymous `wp.domReady` function) is in a named function, so the note sits on `showLabel`, the first named function in block-options.js.

  Evidence: careers-industry/inc/block-styles.php:100, in the anonymous `init` function after the register_block_style loop: `// core's own button, separator, quote, image and table styles are removed in assets/js/block-options.js (they're registered there)`. careers-industry/assets/js/block-options.js:13-17, inside `wp.domReady`, the list passed to `wp.blocks.unregisterBlockStyle` also holds `['core/social-links', ['logos-only', 'pill-shape', 'default']]`.

### careers-industry/assets/js/editor.js

- `FieldsCards`, **dead-code, open** (`editor-pg-page-keys-tiles-twice`, found batch 6 (theme JavaScript)): PG_PAGE_KEYS, which FieldsCards reads, lists 'tiles' twice.

  Evidence: careers-industry/assets/js/editor.js:144 - 'tiles' is the first and the last entry.
- `ResumeGuideWindow.showB`, **dead-code, open** (`editor-show-b-left-set-twice`, found batch 6 (theme JavaScript)): The bullet toolbar's left position is set twice; the first value is always overwritten.

  Evidence: careers-industry/assets/js/editor.js:599 `bBar.style.left = (pg.l + 4) + 'px'` then :600 `bBar.style.left = Math.max(pg.l + 4, q.l - 4) + 'px';`
- `ResumeLayoutPanel`, **text-mismatch, open** (`editor-resume-layout-notice-says-side`, found batch 6 (theme JavaScript)): The notice says to tick "Side" but the checkbox is labeled "Side column".

  Evidence: careers-industry/assets/js/editor.js:350 'Tick “Side” on the sections that go in the side column.' vs :343 label 'Side column'.
- `ResumeLayoutPanel.row`, **dead-code, open** (`editor-panel-css-unused-rl-classes`, found batch 7 (theme styles, data, templates and patterns)): `editor-panel.css` styles `.ci-rl-pin`, `.ci-rl-num`, `.ci-rl-ask` and `.ci-rl-co`, but no script draws these classes. `editor.js` and `guide-editor.js` use the other `ci-rl-*` classes.

  CSS files have no units, so this note sits on `ResumeLayoutPanel.row`, which draws the panel's only built `ci-rl` class.

  Evidence: editor-panel.css:40-43 (.ci-rl-pin, .ci-rl-num), 55-56 (.ci-rl-ask), 59-60 (.ci-rl-co). A whole-word grep over careers-industry and careers-industry-core *.js/*.php finds 0 hits for each. The only built ci-rl class is 'ci-rl-row' + ' off'/' over'/' sel' (editor.js:331).
- `SectionEdit`, **dead-code, open** (`editor-section-edit-example-mark-always-false`, found batch 6 (theme JavaScript)): `mark: !RO && guide !== 'portfolio'` for the guide's example document is always false, so the example document is never editable in place.

  Evidence: careers-industry/assets/js/editor.js:258; `guide` is only 'resume' or 'portfolio' there (GUIDES at :208, and the memo returns early at :257 when there is no guide), and RO is true for 'resume'.
- `StepEdit`, **question, open** (`editor-step-edit-counts-default-process-steps`, found batch 6 (theme JavaScript)): Step numbering counts a process-steps block as the theme default Product Design number of process steps, for every design type and whatever the block's own wording says.

  Evidence: careers-industry/assets/js/editor.js:845-846 `var proc = (META.processSteps('id') || []).length;` used for every step with `process`; META is drawn with no block wording (editor.js:24), and processSteps reads `G.PGP[prog] || G.PGP.id` (site.js:1736).
- `isHtml`, **question, open** (`editor-is-html-key-tag-test`, found batch 6 (theme JavaScript)): For a key missing from FIELDS, isHtml tests the key text itself for a tag, which no wording key contains, so it always gives false.

  Evidence: careers-industry/assets/js/editor.js:87 `return f ? !!f.html : /<[a-z]/i.test(String(k));`; no key in careers-industry/inc/site-text.json contains a tag.
- `lib`, **dead-code, open** (`editor-lib-ci-editor-flag-no-effect`, found batch 6 (theme JavaScript)): `window.CI_EDITOR = true` in lib changes nothing: site.js reads it only once, as it loads, and sections.php has already set it before site.js loads.

  Evidence: careers-industry/assets/js/editor.js:21; careers-industry/assets/js/site.js:1740 `if (!window.CI_EDITOR) window.CI_SITE(window.CI);` is the only read; careers-industry/inc/sections.php:173 adds `window.CI_EDITOR = true;` before ci-site-lib. Inside CI_SITE it is `CI.editor` (site.js:55, 1733) that makes it hand back editorApi.

### careers-industry/assets/js/field-editor.js

- `clone`, **dead-code, open** (`field-editor-exports-unused`, found batch 6 (theme JavaScript)): CIFields exports clone, same, lab, show and el, which no other file reads; editor.js uses only .editor and .labels.

  Evidence: careers-industry/assets/js/field-editor.js:116 `window.CIFields = { editor, el, labels: partsLabels, show, clone, same, lab }`; the only reads are editor.js:188, :190 and :866 (CIFields.labels and CIFields.editor).
- `editor`, **dead-code, open** (`field-editor-group-help-unused`, found batch 6 (theme JavaScript)): GROUP_HELP, set as the file loads, is never read.

  Evidence: careers-industry/assets/js/field-editor.js:26-29 define GROUP_HELP; grep finds no other use in the repository.
- `grp`, **dead-code, open** (`field-editor-grp-unused`, found batch 6 (theme JavaScript)): grp is defined but never called or exported.

  Evidence: careers-industry/assets/js/field-editor.js:39 defines it; it is not in window.CIFields (field-editor.js:116) and nothing in the file calls it.

### careers-industry/assets/js/guide-editor.js

- `GuideLayoutEditor`, **comment-mismatch, open** (`guide-editor-perf-comment-names-tests`, found batch 6 (theme JavaScript)): The comment on `PERF` says the tests read it, but no test in the repository reads `PERF` or `window.CIGuideEditor.perf`.

  `PERF.draw` is written by the redraw effect in `GuideLayoutEditor`, and `PERF.moves`/`moveMs` by `move`. No end-to-end spec opens the layout editor.

  Evidence: careers-industry/assets/js/guide-editor.js:89 (`var PERF = { draw: 0, moves: 0, moveMs: 0 }; // ... (read by the tests)`), :1144 (exposed as `window.CIGuideEditor.perf`); `grep -rnE "CIGuideEditor|\.perf\b|PERF" tests dev tools .github` finds nothing.
- `GuideLayoutEditor`, **dead-code, open** (`guide-editor-types-now-and-props-unused`, found batch 6 (theme JavaScript)): `TYPES_NOW` is set to null at the top of the file and never read. `editor.js` also passes the props `fields` and `types`, which the window never reads.

  Harmless. The comment on `TYPES_NOW` suggests it once limited which design types could be edited.

  Evidence: careers-industry/assets/js/guide-editor.js:13 (`var TYPES_NOW = null; // every design type is editable since 1.15.0`; no other use in the file); careers-industry/assets/js/editor.js:300 (passes `fields: FIELD_LIST` and `types: progs`); guide-editor.js reads only `p.saved`, `p.t`, `p.steps`, `p.defaults`, `p.fmt`, `p.onClose` and `p.onDone`.
- `GuideLayoutEditor.addType`, **dead-code, open** (`guide-editor-add-type-master-delete-no-op`, found batch 6 (theme JavaScript)): `delete d[code]._master` never deletes anything, because the master is kept at the top of the draft (`D._master`), not under a design type.

  Harmless.

  Evidence: careers-industry/assets/js/guide-editor.js:769 (`if (d[src.k]) { d[code] = clone(d[src.k]); delete d[code]._master; }`); :803 (`setMaster` writes `d._master[fmt]` at the top level); careers-industry/inc/guide-layout.php:299-313 (`ci_gl_clean_saved` keeps only `web`/`pdf` under a type, so no saved type ever holds `_master`).
- `GuideLayoutEditor.drawHtml`, **comment-mismatch, open** (`guide-editor-draw-html-comment-repeats-lib`, found batch 6 (theme JavaScript)): The comment above `drawHtml` repeats `lib`'s comment (one copy of the site's code, reused for every redraw) and doesn't describe `drawHtml`.

  Cosmetic.

  Evidence: careers-industry/assets/js/guide-editor.js:167 (`// one copy of the site's code, reused for every redraw (building it is the slow part); it reads the draft through cfg`) repeats :121-122, above `lib` at :123.

### careers-industry/assets/js/guides.js

- `window.CI_GUIDES.copyText`, **dead-code, open** (`guides-copy-text-no-rg-copy-element`, found batch 6 (theme JavaScript)): copyText's only caller is the rg-copy click case, but nothing in the repository draws an element with data-action="rg-copy".

  Evidence: careers-industry/assets/js/site.js:1486 `case 'rg-copy': G.copyText($('#rd-b1 .b1t').textContent)`; grep for rg-copy finds no other match in the theme, plugin, tests, dev or tools (staff-edited step wording could still add one).
- `window.CI_GUIDES.pgApply`, **dead-code, open** (`guides-pg-apply-pins-function-check-unused`, found batch 6 (theme JavaScript)): pgApply treats a step's pins as a possible function, but pins are always lists.

  Evidence: careers-industry/assets/js/guides.js:953 `ann = typeof s.ann === 'function' ? s.ann(F) : s.ann`; `ann` comes from TD lists (PG_OPEN/PG_CLOSE :871-881), block steps (saved JSON) or pgSteps `st[5]` (:885), never a function.
- `window.CI_GUIDES.pgApply`, **text-mismatch, open** (`guides-pg-apply-step-counter-english`, found batch 6 (theme JavaScript)): pgApply's step counter is hard-coded English, and its total ignores STEP_TOTAL, unlike pgStepHtml's site-text counter.

  Evidence: careers-industry/assets/js/guides.js:954 writes 'Start · N steps' / 'Step i of N' with PG.length - 1; pgStepHtml at :896 uses T('Resume guide|Step counter') and (X.STEP_TOTAL || PG.length) - 1, so the totals differ only when the editor sets STEP_TOTAL. rgApply at :413 has the same hard-coded English counter (its total does use X.STEP_TOTAL).
- `window.CI_GUIDES.pgArt0.spat`, **question, open** (`guides-spat-strips-rotate`, found batch 6 (theme JavaScript)): spat strips every rotate() from the transform its callers pass, so the callers' tilts never apply.

  Evidence: careers-industry/assets/js/guides.js:15 `String(t).replace(/rotate\([^)]*\)/g, '')`; callers pass rotate(-10), rotate(-14), rotate(-16) and a rotation varied by n (:124, :126, :134, :136), so `render` versions differ only in color.
- `window.CI_GUIDES.pgDoc`, **question, open** (`guide-css-rules-overridden-later`, found batch 7 (theme styles, data, templates and patterns)): `guide.css` overrides its own rules later in the file. `.pd-ov` gets background `rgba(255,255,255,.94)`, then `#fff`. `.pd-ov.pd-open` gets `rgba(14,23,40,.9)`, then `.92`. `.pd-prog`'s `grid-template-columns` is set three times, twice with `!important`, and `.pd-prog` is itself unused. Only the last value of each takes effect.

  CSS files have no units, so this note sits on `pgDoc`, which draws `.pd-ov` and `.pd-open`.

  Evidence: guide.css:241 then 446 (.pd-ov background); 380 then 447 (.pd-ov.pd-open background); 266, 280 (!important) and 326 (!important) (.pd-prog grid-template-columns); guides.js:638, 697, 699 draw .pd-ov.
- `window.CI_GUIDES.pgDoc`, **dead-code, open** (`guide-css-unused-classes`, found batch 7 (theme styles, data, templates and patterns)): `guide.css` styles classes that no JS, PHP, JSON or HTML in the theme or plugin writes: `.xyz-f`, `.xyz-try`, `.dd`, `.pd-hero`, `.pd-crumb`, `.pd-frames` (`.n1`/`.n2`/`.n3`), `.pd-about`, `.pd-face`, `.pin.blk`, the older sketch progression (`.pd-prog`, `.pd-pc`, `.pd-rough`, `.pd-mid`, `.pd-fin`), `.pd-cols` and the older callouts (`.cl-art`, `.cl-lines`, `.cl-l`).

  CSS files have no units, so this note sits on `pgDoc`, which draws the Portfolio guide's `.pd-*` pages. The check covered class names built from pieces too, such as `'g' + b.items.length`, `'mt mt-' + p[0]` and rsClass's `'rl-sp-'`/`'rl-ty-'`. `guides.js` now draws callouts as one SVG inside `.pd-call`.

  Evidence: guide.css:117-118, 120-124 (.xyz-f, .xyz-try); 125-127 (.dd); 179 (.pd-hero); 182, 247 (.pd-crumb); 190, 223-227 (.pd-frames); 195-196 (.pd-about, .pd-face); 199 (.pin.blk); 266-274, 280, 300-301, 305, 312, 326-327, 330-336 (.pd-prog family); 276 (.pd-cols); 398-406 (.cl-*). A whole-word grep over careers-industry and careers-industry-core (*.js, *.php, *.json, *.html, excluding .min) finds none of these names. guides.js:657 draws the callout SVG.
- `window.CI_GUIDES.pgDoc.opSplit`, **question, open** (`pg-split-cover-ignores-tools`, found batch 7 (theme styles, data, templates and patterns)): For the three types with `openSplit: true` (gd, mkt, uiux), the example's `tools` list is never drawn: `opSplit` shows only `meta`, whose 'Tools' row gets `data-k="tools"`. The block editor still offers the `tools` list for those types, so editing it changes nothing anyone sees.

  A question for the owner: drop `tools` for those types, or draw it.

  Evidence: careers-industry/assets/js/guides.js:693 (opSplit draws P.meta only, Tools row tagged data-k="tools"); :697 (P.tools read only in the non-split cover); careers-industry/assets/data/pg-examples.json (gd, mkt, uiux each have both `tools` and a 'Tools' meta row); careers-industry/assets/js/field-editor.js:11 (labels `tools` as 'Tools'; :25 HIDE lists openSplit but not tools).
- `window.CI_GUIDES.pgDoc.qr`, **dead-code, open** (`guides-pg-doc-qr-overwritten-vars`, found batch 6 (theme JavaScript)): pgDoc's qr helper assigns lx and ly and then overwrites them at once; k is declared and never used.

  Evidence: careers-industry/assets/js/guides.js:628 `var lx = x % 14, ly = y % 14; lx = x > 13 ? x - 14 : x; ly = y > 13 ? y - 14 : y;`; `var q = '', k, x, y` never uses k.
- `window.CI_GUIDES.pgDocL`, **dead-code, open** (`guides-pg-doc-l-repeated-check`, found batch 6 (theme JavaScript)): pgDocL repeats a check whose return can never run.

  Evidence: careers-industry/assets/js/guides.js:805 `if (!L.pages[id]) { ...; return; }` is followed by :806 `var pg = L.pages[id]; if (!pg) return;`, which can never return.
- `window.CI_GUIDES.pgDonut`, **comment-mismatch, open** (`guides-pg-donut-comments-describe-art`, found batch 6 (theme JavaScript)): The comments above pgDonut describe the placeholder art and pgFit, which live elsewhere in the file.

  Evidence: careers-industry/assets/js/guides.js:592-595 (image placeholders from brand shapes; drawings fit their frames, 1.17.1) sit above `function pgDonut` at :596; that work is pgArt0, pgArt and pgFit at :10-233.
- `window.CI_GUIDES.pgF`, **comment-mismatch, open** (`guides-pg-f-comment-describes-kettle`, found batch 6 (theme JavaScript)): The comment above pgF describes kettleG, not pgF.

  Evidence: careers-industry/assets/js/guides.js:589 "// a kettle drawn in the 300 x 200 art space: body, lid, handle, spout and base" sits above `function pgF()` at :590; the kettle is drawn by kettleG at :222.
- `window.CI_GUIDES.pgFit`, **dead-code, open** (`guides-pg-fit-before-never-labeled`, found batch 6 (theme JavaScript)): pgFit's list of labeled drawings includes `before`, which has no text, so it never counts as labeled.

  Evidence: careers-industry/assets/js/guides.js:229 `lab = /^(ortho|mfg|posmap|lockup|type|before):/.test(...) && s.querySelector('text')`; the `before` case in pgArt0 (:120-121) draws only rects, paths and circles, so `lab` is always false for it.
- `window.CI_GUIDES.pgOrder`, **dead-code, open** (`guides-pg-order-never-called`, found batch 6 (theme JavaScript)): pgOrder is never called and is not handed back.

  Evidence: careers-industry/assets/js/guides.js:892 defines it; it is not in the returned object (:1041-1080), and grep over careers-industry, careers-industry-core, tests, dev and tools finds no other mention.
- `window.CI_GUIDES.pgStepHtml`, **question, open** (`guides-pg-step-html-shares-resume-keys`, found batch 6 (theme JavaScript)): The portfolio guide's step counter is looked up under the resume guide's site-text names, so editing it for one guide changes both.

  Evidence: careers-industry/assets/js/guides.js:896 uses T('Resume guide|Step counter', 'Step') and T('Resume guide|Step counter, “of”', ' of '), the same keys rgStepHtml uses at :363; the first-step eyebrow uses its own 'Portfolio guide|First step eyebrow'.
- `window.CI_GUIDES.tpl`, **question, open** (`guides-tpl-degrees-counts-characters`, found batch 6 (theme JavaScript)): tpl's [degrees: …] test is P.edu.length > 1, but a portfolio example's edu is a string, so for portfolio wording it is true for any education line.

  Evidence: careers-industry/assets/js/guides.js:248 `degrees: !!(P && P.edu && P.edu.length > 1)`; the resume examples' edu is a list (site.js RGP, through rsNorm), but the portfolio example's edu at :519 is a string, whose length counts characters. No default portfolio wording uses [degrees: …] today; staff-edited wording could.

### careers-industry/assets/js/qr.js

- `fn.createMovieClip`, **dead-code, open** (`qr-create-movie-clip-unused`, found batch 6 (theme JavaScript)): `QRCode.prototype.createMovieClip` draws into an Adobe Flash movie clip, and nothing in the repository calls it.

  It was left over from the upstream library. `grep -rn createMovieClip careers-industry careers-industry-core dev tests tools` finds only its definition. It could be removed from the vendored copy, along with the unused `QRBitBuffer.prototype.get`.

  Evidence: careers-industry/assets/js/qr.js:946-974; there is no other match for `createMovieClip` in the repository.
- `fn.get`, **dead-code, open** (`qr-bit-buffer-get-unused`, found batch 6 (theme JavaScript)): `QRBitBuffer.prototype.get` is never called, because `QRCode.createBytes` reads `buffer.buffer[...]` directly.

  Evidence: careers-industry/assets/js/qr.js:36-39 defines it. qr.js:1211 reads `buffer.buffer[i + offset]`. The only `.get(` calls in the file (qr.js:184, 197, 202, 206, 1222) are on `QRPolynomial` objects.
- `window.CIQR`, **comment-mismatch, open** (`qr-header-comment-names-only-2fa`, found batch 6 (theme JavaScript)): The file's header comment calls it the "QR code generator for the 2FA setup screen", but it is also loaded for the portfolio guide's QR blocks, both on the site and in the block editor.

  `inc/setup.php` registers `ci-qr` on the portfolio view when the saved layout has a QR block with a `url`, and makes it a dependency of `ci-site`. `inc/blocks.php` registers it in the dashboard and makes it a dependency of `ci-editor` (its own comment says "QR blocks in the portfolio guide"). `guides.js` `pgQr` calls `window.CIQR`. The comment is on line 1, which is outside every unit, so the note is attached to `window.CIQR`.

  Evidence: careers-industry/assets/js/qr.js:1; careers-industry/inc/setup.php:85-101; careers-industry/inc/blocks.php:32-35; careers-industry/assets/js/guides.js:616-617

### careers-industry/assets/js/sections/alumni.js

- `alumniCards`, **question, open** (`alumni-cards-show-way-keys`, found batch 6 (theme JavaScript)): The Alumni page's cards show the ways an alum helps by their stored keys (`Mentoring`, `Talks`), not by the labels the alum chose from (`Mentoring students`, `Talks and panels`).

  This may be intended (shorter chips), but the wording on the public card differs from what the alum ticked on their profile. Ask the owner which is wanted.

  Evidence: alumni.js:13 writes `a.ways.map(function (w) { return '<span>' + A.esc(w) + '</span>'; })`. `cic_alumni_public` (careers-industry-core/inc/accounts/alumni.php:97) sends `array_values( array_intersect( (array) $pr['ways'], array_keys( CIC_ALUM_WAYS ) ) )`, which are the keys of `CIC_ALUM_WAYS` (alumni.php:17-22: `'Mentoring' => 'Mentoring students'`, `'Talks' => 'Talks and panels'`, …).

### careers-industry/assets/js/sections/event-pages.js

- `revRows`, **dead-code, open** (`event-pages-rev-rows-empty-branch-unused`, found pilot (Events)): The empty-list branch (`if (!list.length) return evRows([])`) never runs, because its only caller, the `reviews.dates` section, calls `revRows` only when `revs.length` is non-zero.

  Evidence: careers-industry/assets/js/sections/event-pages.js:36, 64.

### careers-industry/assets/js/sections/expo-live.js

- `attendWhy`, **comment-mismatch, open** (`expo-live-attend-why-not-same-words`, found batch 2 (Expo)): The comment says `attendWhy` uses the same words as the server's `cic_expo_attend_message`. It doesn't: `over` has no full stop, only three codes are covered, and no caller asks for `over`.

  Evidence: careers-industry/assets/js/sections/expo-live.js:345 (comment), 350; careers-industry-core/inc/expo/rules.php:352-361 ('This Expo is over.' and seven codes); callers at expo-live.js:383, 384, 408, 409.
- `dropRepFromUrl`, **comment-mismatch, open** (`expo-live-rep-token-comment-stays`, found batch 2 (Expo)): The section comment says a Representative's token stays in the address, but `dropRepFromUrl` removes it once the link has loaded.

  Evidence: careers-industry/assets/js/sections/expo-live.js:478 (comment), 480, 488-496, called at 502.
- `rest`, **question, open** (`expo-live-fallback-messages-not-editable`, found batch 2 (Expo)): The fallback messages "Something went wrong." and "Please try again." don't go through `T()`, so staff can't change them. A network failure shows the browser's own message, such as "Failed to fetch".

  `fetch` rejects with a `TypeError` whose message is set, so `er.message || 'Please try again.'` shows the browser's wording, not the fallback.

  Evidence: careers-industry/assets/js/sections/expo-live.js:69 ('Something went wrong.'); grep for 'Please try again.' in expo-live.js for the places that use it (about 19 lines, from 501 to 1238).
- `signupBox`, **question, open** (`expo-live-signup-heading-without-body`, found batch 2 (Expo)): The full (non-feature) version of `expo.signup` draws its heading "Sign up to attend" even when `signupBox` returns nothing, so partners and staff would see a heading with no body.

  This happens only for a block drawn without its `core` version, which the feature-only list should prevent.

  Evidence: careers-industry/assets/js/sections/expo-live.js:412-416; drawAll hides the group around a box only inside [data-ci-core] (117); every expo section is feature-only (careers-industry/inc/sections.php:33, CI_FEATURE_ONLY).

### careers-industry/assets/js/sections/review-event.js

- `bookingParts`, **dead-code, open** (`review-event-sec-book-unused`, found batch 2 (Expo)): The booking area writes an empty `<div id="sec-book"></div>` before `#rev-box` that nothing in the theme, its styles or its tests uses.

  A grep for `sec-book` across careers-industry, careers-industry-core, dev, tests and tools finds only this line.

  Evidence: careers-industry/assets/js/sections/review-event.js:484.

### careers-industry/assets/js/site.js

- `window.CI_SITE`, **dead-code, open** (`site-xyz-and-remind-never-written`, found batch 6 (theme JavaScript)): `S.xyz` and `S.remind` are read from the browser's storage (`ci-xyz`, `ci-remind`) but never written. The `on` variables built from S.remind in renderEvents, evRows and nextUp are never used.

  Evidence: site.js:226 `remind: store.get('ci-remind', [])` and `xyz: store.get('ci-...`; no store.set for either key; site.js:606, 779 `var on = S.remind.indexOf(e.id) > -1, past = ...`, 796 `var on = S.remind.indexOf(nx.id) > -1;` with `on` unused.
- `window.CI_SITE.ADV_DONE`, **text-mismatch, open** (`advising-email-label-says-illinois`, found batch 6 (theme JavaScript)): The Career advising form always labels the email field "illinois.edu email *" with an illinois.edu placeholder, and "Request sent" by default promises "a calendar invite at your illinois.edu email". Staff can untick "Only @illinois.edu email addresses". Then any address is accepted and the invite goes to that address.

  `advising.js` is anonymous sections only (no units), so this note sits on `ADV_DONE`, which drives the "Request sent" box. The check depends on a setting. `site.js` refuses an address outside illinois.edu only when `ADV.illinoisOnly` is set. The plugin sets it from the `illinois` option (`cic_adv[illinois]`, the Settings tick box "Only @illinois.edu email addresses", on by default), and the server checks the same option. The label, the placeholder and the prefill rule (only an @illinois.edu address of the signed-in person) are fixed in the code. The "What happens next" sentence is wording staff can change, but its default names illinois.edu.

  Evidence: careers-industry/assets/js/sections/advising.js:15,23; careers-industry/assets/js/site.js:720; careers-industry-core/inc/advising.php:47,472,1396,1870
- `window.CI_SITE.SECTION`, **dead-code, open** (`site-section-feature-option-unread`, found batch 6 (theme JavaScript)): SECTION stores a `feature` option on each registered section, but nothing in site.js reads `.feature`.

  Evidence: site.js:376 `SEC[id] = { ... core: (o && o.core) || null, feature: (o && o.feature) || '' };`
- `window.CI_SITE.fire`, **dead-code, open** (`site-fire-immediate-unused`, found batch 6 (theme JavaScript)): fire's second parameter `immediate` is never read.

  Evidence: site.js:935 `function fire(el, immediate) {`. The body never uses `immediate`.
- `window.CI_SITE.loadFeed.fail`, **comment-mismatch, open** (`site-load-feed-sample-roles-need-demo`, found batch 6 (theme JavaScript)): Sample roles show only when `CI.demo` is set, and nothing in the theme, plugin, tests or tools sets it. On a real site a failed feed always shows the error state.

  Evidence: site.js:141 `var fail = function () { if (CI.demo) finish(SAMPLE, 'sample'); else finish([], 'error'); };`. grep for `demo` in careers-industry/, careers-industry-core/, tests/ and tools/ finds no setter.
- `window.CI_SITE.renderAdv`, **text-mismatch, open** (`booking-page-says-times-are-central`, found batch 4 (rest of the plugin)): The booking page always says "Times are Central.", but the advising time zone can be changed in Settings › Advising, and the times and emails follow that setting.

  `cic_adv_slots` labels times in `cic_adv_tz()`, made from the `tz` setting, and `cic_adv_when` names that zone through `cic_adv_tz_label`. A `dev/checks.php` check (Q26) makes sure another zone is named by its city, not as Central. `renderAdv` writes the fixed words "Times are Central." under the times. `cic_adv_public` doesn't send the zone, so the page can't name it. On a site set to another zone, the page and the emails disagree.

  Evidence: site.js renderAdv: `'. Times are Central. Book at least ' + (ADV.lead || 24) + ' hours ahead.'`. advising.php: CIC_ADV_DEFAULTS `'tz' => 'America/Chicago'`, checked against `timezone_identifiers_list()` in the settings sanitize callback. `cic_adv_public`'s answer has no time zone field.
- `window.CI_SITE.renderAdv`, **dead-code, open** (`site-render-adv-taken-times-branch-unused`, found batch 6 (theme JavaScript)): renderAdv draws taken times as disabled buttons labeled "unavailable", but the plugin sends only open times, each with `open => true`, so that branch never runs.

  Evidence: site.js renderAdv: `(s.open ? '' : 'disabled aria-label="' + esc(s.label) + ' unavailable"')`; careers-industry-core/inc/advising.php cic_adv_public (~449-457) adds only open slots with `'open' => true`.
- `window.CI_SITE.renderJobs`, **dead-code, open** (`site-css-unused-selectors`, found batch 7 (theme styles, data, templates and patterns)): `site.css` keeps rules for classes that no theme or plugin file prints: `.badge`, `.job.closed`, `.note-box`, `.ptabs`, `.guide` (`.gl`, `ol`, `li`), `.checklist`/`.check`/`.bx`, `.ring`, `.adv-cards`/`.adv`, the outcomes `.prog` block (`.pl`, `.roles`), `.xyz-f`, and `.school .btn.light:hover`.

  Attached to `renderJobs` because `site.css` has no units and `renderJobs` is the function that would add `closed` (it doesn't: roles past their apply-by date are filtered out when the feed is loaded, site.js:127). The school band's buttons are block buttons (`is-style-hot`/`is-style-light`, styled in `blocks.css`), so `.school .btn.light:hover` has nothing to match. `guide.css` also has an unused `.xyz-f` rule. Checked class attributes, `classList` calls and `className` strings in .js, .php and .html across the theme and plugin.

  Evidence: careers-industry/assets/css/site.css:203, 491, 507, 522, 605-629, 635-639, 658-664, 749; parts/footer.html:13-20; inc/parts.php:117-121,132-133.
- `window.CI_SITE.route`, **dead-code, open** (`site-route-never-called`, found batch 6 (theme JavaScript)): route() is never called: nothing in the theme calls it, and `V` (which it reads) is filled only at the end of the file. Pages are drawn by mount() and render() instead.

  Evidence: site.js:1127 `function route() {`; grep finds no `route(` call; `var V = {}` at 371 is filled only at 1732.
- `window.CI_SITE.setupWidgets`, **dead-code, open** (`site-path-io-always-null`, found batch 6 (theme JavaScript)): `pathIO` is only ever null. setupPath never assigns an observer to it, so the disconnect branches never run.

  Evidence: site.js:1008 `var pathIO = null, activeCh = -1;`, 1010 `if (pathIO) { pathIO.disconnect(); pathIO = null; }`, 1203 `... else if (pathIO) { pathIO.disconnect(); pathIO = null; }`. There is no other assignment.
- `window.CI_SITE.tsLoad`, **comment-mismatch, open** (`site-turnstile-comment-overstates-fallback`, found batch 6 (theme JavaScript)): The comment says the server lets the form through if Cloudflare is down. It does so only when the server can't reach Cloudflare and a token was sent. If the visitor's browser can't load Cloudflare's script, no token comes: tsMissing stops the send in the browser, and cic_turnstile_check would reject an empty token with 400 anyway.

  Evidence: site.js:1558 `// up to 20 seconds; the server lets the form through if Cloudflare is down`; site.js tsMissing `if (!TSK || tsToken(id)) return false; bad(...); return true;`; careers-industry-core/inc/accounts/external.php cic_turnstile_check: `if ( $token === '' ) { return new WP_Error( 'cic_bot', ... 400` before `if ( is_wp_error( $r ) ) { return true; // Cloudflare unreachable`.
- `window.CI_SITE.typewriter.step`, **dead-code, open** (`site-typewriter-placeholder-ternary-empty`, found batch 6 (theme JavaScript)): The placeholder's ternary gives `''` on both sides, so it adds nothing.

  Evidence: site.js:987 `input.placeholder = p.slice(0, ci) + (ci < p.length || del ? '' : '');`

### careers-industry/inc/blocks.php

- `ci_render_page_area`, **question, open** (`photo-hero-h2-gets-site-heading`, found batch 7 (theme styles, data, templates and patterns)): The comment in `ci_render_page_area` (and docs/editing.md) gives "a photo hero's" heading as an example of an H1 that replaces the site's page heading, but the theme's own Photo hero pattern uses an H2, so a page started from it gets the site's heading drawn above the hero.

  `$own_head` is true only for a Breadcrumbs block, a Title block, an H1 Heading block (`ci_has_h1_block`) or the front page. `careers-industry/patterns/photo-hero.php`'s heading has no `level` attribute (H2), and the pattern has `Block Types: core/post-content`, so WordPress offers it as a way to start a page. tests/e2e/specs/12-blocks.spec.js shows a photo-hero cover with an H2 gets `wrap phead`. Either the pattern's heading should be level 1, or the example means a hero staff set to H1 themselves.

  Evidence: careers-industry/inc/blocks.php:171-175 (comment and $own_head); careers-industry/inc/blocks.php:125-135 (ci_has_h1_block checks level 1); careers-industry/patterns/photo-hero.php:9 (Block Types: core/post-content), :15-16 (wp:heading without level, <h2>); tools/patterns.py:167 (h(...,2,'display')); docs/editing.md:20; tests/e2e/specs/12-blocks.spec.js:92-110.
- `ci_render_page_area`, **question, open** (`search-results-headed-archives`, found batch 7 (theme styles, data, templates and patterns)): A search results page (e.g. `/?s=resume`, drawn with `templates/index.html`) is headed "Archives": the list branch titles every non-home list with `get_the_archive_title()`, which has no case for search, so it returns WordPress's default "Archives".

  The list branch builds its heading as `is_home() ? 'News' : wp_strip_all_tags( get_the_archive_title() )`. WordPress's `get_the_archive_title()` checks category, tag, author, date, post-format, post type archive and taxonomy, and otherwise returns its default "Archives"; it never checks `is_search()`. Nothing in the theme or plugin handles search (no `search.html`), so WordPress's built-in search at `?s=` reaches this branch.

  Evidence: careers-industry/inc/blocks.php:191; `grep -rn 'is_search\|search_template\|get_the_archive_title\|archive_title' careers-industry careers-industry-core` finds only this line.
- `ci_render_view`, **dead-code, open** (`site-css-inner-weight-rules-overridden`, found batch 7 (theme styles, data, templates and patterns)): The late `font-weight: inherit !important` rules for `.ln.b`/`.ln.i` and for i, b, em and strong inside titles always override earlier weight declarations, so those declarations never take effect.

  Overridden: `.ln.b { font-weight: 800 }` (311), `.ln.i { … font-weight: 500 }` (312), `.band h2 b { font-weight: 800 }` (385), `.ci-hero h1 strong { font-weight: 800 }` (470), and the italic weights `.xh-t i` (182), `.school h2 i` (201), `.path-aside h2 i` (357), `.dates-head h2 i` (402), `.start h2 i` (415), `.split > aside h2 i` (459), `.ci-hero h1 em` (471), `.ci-dates-head h2 :is(i, em)` (476) and `.done h2 i` (655). This may be meant (the 'one weight throughout' comment), but the dead declarations mislead. Attached to the function that prints `#view` because `site.css` has no units.

  Evidence: careers-industry/assets/css/site.css:752 `.ln.b, .ln.i { font-weight: inherit !important; }` and :753 `:is(h1, h2, h3, .xh-t, .nu-t, .wt, .pd-title) :is(i, b, em, strong) { font-weight: inherit !important; }`.

### careers-industry/inc/chrome.php

- `ci_account_button`, **dead-code, open** (`account-button-dead-fallback`, found batch 5 (theme PHP)): The `?: [ '?' ]` fallback for a person with no display name never applies: `preg_split( '/\s+/', '' )` returns `[ '' ]`, which is truthy, so such a person gets empty initials and an empty first name (unless `first_name` is set) rather than `?`.

  Evidence: careers-industry/inc/chrome.php:117 (`$parts = preg_split( '/\s+/', trim( (string) $u->display_name ) ) ?: [ '?' ];`), :118-119 (initials and first name built from `$parts[0]`).
- `ci_lockup`, **comment-mismatch, open** (`lockup-comment-20kb`, found batch 5 (theme PHP)): The comment above `ci_lockup` says writing the shapes once keeps each page "about 20 KB lighter"; the shapes it saves repeating are about 17 KB.

  Minor.

  Evidence: careers-industry/inc/chrome.php:58-59; `assets/lockup-inner.svg` is 16,740 bytes (16,835 after the color attributes are added), and a page draws two lockups (header and footer, the only `ci_lockup(` calls), so one copy is saved.
- `ci_lockup`, **question, open** (`lockup-shape-rules-cannot-reach-use`, found batch 7 (theme styles, data, templates and patterns)): `site.css`'s rules that name the logo's inner shapes (`.lockup .lk-disc`, `.lockup .lk-amp`, `.lockup.on-navy .lk-amp`, `.logo .lk-disc`/`.lk-q` and the `.logo:hover` motion) likely never apply, because every logo shows a shared `<symbol>` through `<use>`.

  `ci_lockup` prints the shapes once inside `<symbol id="ci-lockup">` (in a hidden svg that has no lockup class) and each logo as `<svg class="lockup"><use href="#ci-lockup"/></svg>`. Selectors like `.lockup .lk-disc` do not match into a `<use>` copy, and the disc and ampersand also carry inline `style="fill:var(--lk-disc)"`/`var(--lk-amp)` (which would beat the fill rules anyway). Only the custom properties `--lk-disc`, `--lk-amp` and `color` reach the shapes. So the hover motion (disc slides, quarter circle turns) very likely never plays. Not checked in a browser.

  Evidence: careers-industry/inc/chrome.php:68-73; careers-industry/assets/css/site.css:56-64.
- `ci_render_header`, **comment-mismatch, open** (`chrome-comment-claims-overlays`, found batch 5 (theme PHP)): chrome.php's top comment says it holds the "Site header, footer and overlays (job drawer, Quick find, toast)", but the overlays are printed by an anonymous function at `wp_footer` in inc/parts.php; this file has no overlay code.

  Evidence: careers-industry/inc/chrome.php:2-3; careers-industry/inc/parts.php:215-227 (the `wp_footer` function that echoes `#drawer`, `#pal` and `#toast`, reading `$GLOBALS['ci_header_attrs']` set by `ci_render_header`).

### careers-industry/inc/convert-admin.php

- `ci_conv_apply`, **question, open** (`conv-apply-freezes-before-save`, found batch 5 (theme PHP)): `ci_shared_freeze` writes `ci_shared_frozen` before the revision check and the save, so a page that then isn't converted still leaves its shared wording frozen; and a failed `ci_conv_before_put` still reports the page converted.

  If no revision can be kept (revisions turned off) or `wp_update_post` fails, `ci_conv_apply` returns an error, but the option already holds the frozen copy of the page's shared wording. While the owner section is still on its page `ci_shared_text` ignores the frozen copy, so nothing shows at once; but if staff later edit that wording and then remove the owner section by hand (not through Convert), the stale frozen wording shows on the pages that borrow it, until Restore of that page or a later successful Convert rewrites it. Moving the freeze after the successful save would avoid that. Also, the result of `ci_conv_before_put` is not checked, so a failed keep still reports the page converted (Restore then falls back to the revision).

  Evidence: careers-industry/inc/convert-admin.php:201-204, 206-229, 231; careers-industry/inc/shared-text.php:34-61, 69-84.
- `ci_conv_restore`, **text-mismatch, open** (`conv-restore-no-permission-message`, found batch 5 (theme PHP)): When the person can't edit the page, Restore answers "There’s no version to put back.", the same words as when nothing was kept, so staff are told the wrong reason.

  The capability check is the first thing `ci_conv_restore` does, and its message is the one used for the no-revision case further down. `ci_conv_apply` answers "You can’t edit this page." for the same check. The screen shows the message as an error notice after the page's title.

  Evidence: careers-industry/inc/convert-admin.php:235-237, 251-252; compare 198-200; 287, 322-324.
- `ci_conv_screen`, **performance, open** (`conv-screen-runs-every-conversion`, found batch 5 (theme PHP)): Opening Convert pages runs the whole conversion at least once for every candidate page, and twice for pages built from blocks, and every button press runs `ci_conv_candidates` over every page even for a single page.

  `ci_conv_candidates` calls `ci_conv_can` for every published, private or draft page, which runs `ci_conv_page` for each page built from blocks that holds a section block; the screen then runs `ci_conv_page` again for each to-do row. The `admin_post_ci_convert` handler calls `ci_conv_candidates` before checking `do`, so converting or restoring one page also checks every page. On a site with many pages this is slow, though the screen is rarely used.

  Evidence: careers-industry/inc/convert-admin.php:110-115, 117-131, 278, 304, 330-331.

### careers-industry/inc/convert-sections.php

- `ci_conv_generators_list`, **dead-code, open** (`conv-expect-null-branch-overridden`, found batch 5 (theme PHP)): The `….expect` generator's `null` branch for Exhibitions and Portfolio reviews never runs: `convert-drawn.php` defines `exhibitions.expect` and `reviews.expect` too, and `array_merge` lets those replace these.

  `ci_conv_generators_list` builds `$g[ $view . '.expect' ]` for all five Event Type pages, returning `null` ("kept as a section") for `exhibitions` and `reviews`. Its last line is `array_merge( $g, ci_conv_feature_generators(), ci_conv_drawn_generators() )`, and `ci_conv_drawn_generators` has its own `exhibitions.expect` and `reviews.expect` (1.30.0). With string keys the later array wins, so the two closures that return `null` are replaced, and the comment "a projects gallery or the one-on-one box: kept as a section" no longer describes what happens. The `if` can go.

  Evidence: careers-industry/inc/convert-sections.php:123-128, 332; careers-industry/inc/convert-drawn.php:209-240.

### careers-industry/inc/convert.php

- `ci_b_attrs`, **comment-mismatch, open** (`conv-block-attrs-escape-only-dashes`, found batch 5 (theme PHP)): The section comment says the markup is "exactly as the block editor saves it", but `ci_b_attrs` escapes only `--`; WordPress's serializer also writes `<`, `>`, `&` and `\"` as unicode escapes.

  WordPress's `serialize_block_attributes` (and the editor's JavaScript serializer) replace `--`, `<`, `>`, `&` and `\"` with `\u002d\u002d`, `\u003c`, `\u003e`, `\u0026` and `\u0022`. `ci_b_attrs` (and `attrs()` in tools/patterns.py) replace only `--`. Every attribute value the converter writes today is a fixed class name, layout, boolean or the placeholder's address, so the output matches in practice; a future attribute holding wording or an address with `&` would not. The editor validates a block by its HTML, not its comment, so this would not make a block invalid, but the stored markup would differ from what the editor writes on its next save.

  Evidence: careers-industry/inc/convert.php:17, 18-23; tools/patterns.py:17; careers-industry/inc/convert-drawn.php:38-41.
- `ci_conv_page`, **comment-mismatch, open** (`conv-comment-live-sections-kept`, found batch 5 (theme PHP)): The file's top comment says a section with live data "stays a Careers & Industry section block … keeps its wording in its side panel, and keeps its number", but since 1.29.0 such a section becomes blocks around a feature whose `num` is removed.

  The live sections now have generators in convert-features.php: their eyebrow (with the number) and heading become ordinary blocks, and `ci_conv_feature` unsets `num` and `h`; the feature's side panel leaves out the framing wording (`ci_conv_feature_framing`). Only a section without any generator, or with `h` set, is still kept with `num`. The comment also says the previous version stays "in its revisions"; convert-admin.php keeps it in a `ci_conv_before` post too.

  Evidence: careers-industry/inc/convert.php:5-11, 262-273; careers-industry/inc/convert-features.php:16-26, 117-120; careers-industry/inc/convert-admin.php:7-9, 231.
- `ci_conv_page`, **question, open** (`conv-nested-sections-left-whole`, found batch 5 (theme PHP)): Only top-level blocks are converted: a section block inside a group or columns is copied whole, and is listed in neither `converted` nor `kept`, so the screen's "Stays a section" column doesn't mention it.

  `ci_conv_page` loops over `parse_blocks()` at the top level and serializes any non-section block, children included. `ci_conv_wording` meanwhile reads the wording of nested sections too (through `ci_section_blocks`). A page built from blocks whose only remaining whole sections are nested is not offered for conversion (`ci_conv_can` needs a non-empty `converted`). Is leaving nested sections whole intended?

  Evidence: careers-industry/inc/convert.php:151, 223-230; careers-industry/inc/convert-admin.php:114, 329-333.

### careers-industry/inc/event-page.php

- `ci_event_default_img`, **question, open** (`event-default-img-ignores-earlier-filters`, found pilot (Events)): The theme's `cic_event_default_img` filter callback ignores the `$img` it is given and always returns the theme's picture, so a default picture chosen by a filter at an earlier priority is silently overridden: is that intended?

  The plugin always starts the filter with `''`, so nothing breaks today. Returning `$img` when it is not empty would let other filters choose a picture.

  Evidence: careers-industry/inc/event-page.php:97-104; careers-industry-core/inc/events/store.php:112; careers-industry-core/inc/events.php:73.
- `ci_event_html`, **question, open** (`event-crumbs-not-a-nav-landmark`, found batch 9 (Learn lessons: parts 1–4 and 6)): The breadcrumb trail on an Event's page (and on most other pages) is a plain `<div class="crumbs">`, not a `<nav>` landmark, while the theme's own ci/breadcrumbs block writes `<nav class="crumbs" aria-label="Breadcrumb">`. So screen reader users can jump to the trail on some pages but not on others.

  Possibly intended; ask the owner.

  Evidence: ci_event_html's first line: `$h = '<section class="wrap phead ev-head"><div class="crumbs">';`. The same `<div class="crumbs">` is in ci_phead (careers-industry/inc/blocks.php), ci_pathway_page_html (careers-industry/inc/pathway-page.php), phead in careers-industry/assets/js/account.js and pageHead in careers-industry/assets/js/site.js. The ci/breadcrumbs render_callback in careers-industry/inc/block-styles.php writes `<nav class="crumbs" aria-label="Breadcrumb">`.

### careers-industry/inc/expo-pages.php

- `ci_conv_expo_landing`, **comment-mismatch, open** (`expo-landing-second-copy-dropped`, found batch 2 (Expo)): The docblock says blocks the landing doesn't place stay after it, but a second copy of one of the ten landing features is neither placed nor kept: it is dropped from the converted page.

  In the sorting loop, `$feat[ $f ] = $feat[ $f ] ?? $html;` keeps only the first copy of a landing feature; later copies don't reach `$rest`. A second copy of a landing section, by contrast, falls through to `$rest` and is kept at the end. An editor who placed a feature twice (for example `expo.signup` in two places) loses one on conversion.

  Evidence: careers-industry/inc/expo-pages.php:76-79, 87-93.
- `ci_expo_menu_block`, **dead-code, open** (`expo-menu-wrap-class-unused`, found batch 2 (Expo)): The Expo menu's group gets the class `ci-expo-menu-wrap`, which nothing in the theme, its stylesheets, its scripts or the tests uses.

  A grep for `ci-expo-menu-wrap` across careers-industry, careers-industry-core and tests finds only this line.

  Evidence: careers-industry/inc/expo-pages.php:32.
- `ci_expo_my_v2`, **dead-code, open** (`expo-pages-my-v2-wp-cli-unreachable`, found batch 2 (Expo)): Nothing in the repository reaches `ci_expo_my_v2` under WP-CLI, so the `WP_CLI` half of its first line's check never lets it run unless someone calls it by hand (for example with `wp eval`).

  `ci_expo_my_v2` returns unless `is_admin() || ( defined( 'WP_CLI' ) && WP_CLI )`, but its only caller is the anonymous `admin_init` callback at the end of the file (grep finds no other), and WP-CLI does not fire `admin_init`. The check looks copied from `ci_expo_menu_v2` in `menus.php`, where it matters because `ci_create_pages` (which can run under WP-CLI, at `after_switch_theme`) calls it. The docblock says "Only in the dashboard", which is what happens.

  Evidence: careers-industry/inc/expo-pages.php:376-384, 406-413; careers-industry/inc/menus.php:316-319; careers-industry/inc/pages.php:140-143.

### careers-industry/inc/guide-layout.php

- `ci_gl_front`, **comment-mismatch, open** (`guide-layout-md-frame-ids-per-format`, found batch 7 (theme styles, data, templates and patterns)): `guide-layout.md`'s frame table says a frame `id` is '`<page>-<n>`, unique in the file', but in the shipped layout files the same frame ids (such as `cover-1`) appear in both `web` and `pdf`: they are unique only within one format.

  Attached to `ci_gl_front`, like the other `guide-layout.md` note (`guide-layout-md-names-site-js`).

  Evidence: careers-industry/inc/guide-layout.md:46; tools/guide-capture.js:66 (id = sec.dataset.sec + '-' + (frames.length + 1), numbered per page per format run); in careers-industry/assets/data/pg-layout-gd.json 37 frame ids occur in both web and pdf.
- `ci_gl_front`, **comment-mismatch, open** (`guide-layout-md-names-site-js`, found batch 5 (theme PHP)): guide-layout.md says the drawing code (pgDocL, pgMaster, pgShows) and Product Design's example are in assets/js/site.js and names the font InterTight-Variable.ttf; they are in assets/js/guides.js and the theme ships InterTight-Variable.woff2.

  The placeholder art and guide drawing moved to `guides.js` in 1.28.0 (its own comment says so); `site.js` reaches them as `G.pgDocL` / `G.pgMaster`. Product Design's example is `PGP` in `guides.js`. `setup.php`'s `ci_has_local_inter` accepts either `.woff2` or `.ttf`, and only `.woff2` is in `assets/fonts/`.

  Evidence: careers-industry/inc/guide-layout.md:5, :98, :104, :121, :144; careers-industry/assets/js/guides.js:514 (var PGP), :793 (function pgDocL), :856 (function pgMaster), :918 (function pgShows); careers-industry/assets/fonts/InterTight-Variable.woff2.
- `ci_gl_front`, **question, open** (`portfolio-guide-layout-only-on-portfolio`, found batch 5 (theme PHP)): A Portfolio guide section on any page but the Portfolio page gets pgWords but never pgLayout, so its examples are always drawn by code, ignoring the layout data and staff's saved changes. Intended?

  Evidence: careers-industry/inc/guide-layout.php:421-428 (pgLayout only when view is portfolio; pgWords also when content holds portfolio.guide); careers-industry/assets/js/guides.js:711-712 (PGL_ON false without CI.pgLayout).
- `ci_gl_saved_clean_cached`, **comment-mismatch, open** (`gl-saved-clean-docblock-stacked`, found batch 5 (theme PHP)): Two doc comments are stacked above ci_gl_saved_clean_cached; the first ("What site.js gets: the mode, where the files are…") describes ci_gl_front further down.

  Evidence: careers-industry/inc/guide-layout.php:366-368.
- `ci_pg_words`, **comment-mismatch, open** (`pg-examples-note-names-site-js`, found batch 7 (theme styles, data, templates and patterns)): `pg-examples.json`'s own `note` says the Product Design example 'stays in site.js' and that the file is 'Read by site.js (through the page data)'. Both are in `guides.js` now, and `site.js` never mentions `pgWords`.

  `ci_pg_words` is the function that reads the file and puts it in the page data.

  Evidence: careers-industry/assets/data/pg-examples.json:2 (the `note` value); careers-industry/assets/js/guides.js:514 (var PGP with the Product Design example), :577 (reads CI.pgWords); `grep -c pgWords careers-industry/assets/js/site.js` gives 0.

### careers-industry/inc/menus.php

- `ci_menus_seed`, **question, open** (`menus-seed-existing-menu-unassigned`, found batch 5 (theme PHP)): If a menu named Main navigation, Footer columns or Footer: Elsewhere already exists but isn't in its location, ci_menus_seed makes nothing and leaves the location empty, though the file's header says the menus are created and assigned.

  `$mk` returns 0 when `wp_get_nav_menu_object( $name )` finds a menu, so that branch is skipped and the location is not set; the flag `ci_menus_seeded` is already set, so it never tries again. The header then shows the built-in links from `ci_nav`.

  Evidence: careers-industry/inc/menus.php:187-193, :194, :220, :242, :272; header comment :13-14.

### careers-industry/inc/pages.php

- `ci_create_pages`, **question, open** (`create-pages-resets-front-page`, found batch 5 (theme PHP)): Every run of `ci_create_pages` sets `show_on_front` and `page_on_front` back to the Home page, and the `init` function runs it after any theme update that adds a view, so a front page staff chose in Settings › Reading is reset by such an update. Is that intended?

  Evidence: careers-industry/inc/pages.php:144-147 (unconditional `update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $ids['home'] );`, unlike the permalink, name, tagline and time zone settings after it); pages.php:169-182 (init, priority 30: runs `ci_create_pages()` when `ci_pages_v` differs from CI_THEME_VERSION and a view is missing from `ci_pages`).
- `ci_create_pages`, **text-mismatch, open** (`theme-readme-page-count-and-settings`, found batch 5 (theme PHP)): careers-industry/README.md says "Activation creates all 19 pages", that it "sets permalinks to Post name and the time zone to Chicago", and that "Every page starts out made of Careers & Industry section blocks"; `ci_page_defs` lists 27 views, `ci_create_pages` sets the permalink structure and time zone only when none is set, and the five Expo pages start as ordinary blocks.

  Evidence: careers-industry/README.md:17 and :29; careers-industry/inc/pages.php:14-43 (27 entries, the five expo-* ending in 'blocks'), :132 (`'blocks' === ( $d[4] ?? '' ) ? ci_page_blocks_for( $view )`), :148-150 (`if ( ! get_option( 'permalink_structure' ) )`), :157-159 (`if ( get_option( 'timezone_string' ) === '' )`).

### careers-industry/inc/parts.php

- `ci_part_footer_markup`, **question, open** (`old-footer-block-band-wording`, found batch 5 (theme PHP)): A footer block placed straight in a template customized before 1.24 draws its school band with the original wording, but its footer wording falls back to what was saved on the old Header & footer screen. Band wording saved there is never used in that case.

  Outside a part, the `ci/footer` render callback calls `ci_part_footer_markup( [], [], true )` with an empty `$school` (blocks.php:64), so every band field gets `CI_SCHOOL_TEXT`'s original (parts.php:107-109). The footer's own wording in the same case comes from `ci_part_text`, which does read the old saved wording (parts.php:83-86). The test 'a page template customized before the parts still shows the whole footer' only checks that `section.school` appears (tests/e2e/specs/14-site-parts.spec.js:123-141). The test before it saves the band heading 'Moved <i>heading</i>', and that heading is not shown there. Is this intended, or should the band read `School band › …` through `ci_t` too?

  Evidence: careers-industry/inc/blocks.php:64; careers-industry/inc/parts.php:83-86, 105-109; tests/e2e/specs/14-site-parts.spec.js:95-141.
- `ci_part_footer_markup`, **question, open** (`part-files-copy-part-functions-unchecked`, found batch 7 (theme styles, data, templates and patterns)): `parts/footer.html` and `parts/header.html` are hand-kept copies of what `ci_part_footer_markup()` and `ci_part_header_markup()` return with no arguments, and no check compares them, so the two can drift apart.

  The comment above these functions says "parts/*.html is this, with the original wording". Today they match exactly (checked by loading parts.php under php with stand-ins for the WordPress escaping functions and comparing the output with both files). But `ci_parts_migrate` saves a part from the functions, and the `ci/footer` render callback in blocks.php draws the band from `ci_part_footer_markup( [], [], true )` for a footer placed straight in an older template, while a fresh site reads the files. Nothing in `dev/`, `tests/` or `.github/` mentions the part files or `ci_part_footer_markup`, so a change to one alone would give those sites a different header or school band.

  Evidence: careers-industry/inc/parts.php:93-138; careers-industry/parts/footer.html:1-25; careers-industry/parts/header.html:1; careers-industry/inc/blocks.php:64.
- `ci_part_text`, **question, open** (`quick-find-wording-ignores-part`, found batch 5 (theme PHP)): The Quick find box's wording ignores the header block it belongs to when a setting is empty. It is printed at wp_footer, where ci_in_part is always 0, so an empty setting falls back to the wording saved on the old Header & footer screen. The same empty setting inside the header part means the original wording.

  `ci_part_text` falls back to `ci_t( 'Header & footer|…' )` only when `$GLOBALS['ci_in_part']` is empty (parts.php:83-86). That fallback is meant for a header placed straight in a template customized before 1.24. The `wp_footer` function (parts.php:216-226) calls it for `palPh`, `palMove`, `palOpen` and `palClose`. By then every template part has been drawn and `ci_in_part` is back to 0 (parts.php:229-244). `ci_parts_migrate` leaves the old wording in `ci_site_text` (parts.php:166-170). So the box shows the old saved wording in three cases: the header part was already customized when the migration ran (`ci_parts_save` leaves it alone, parts.php:193-195), staff later clear a Quick find setting to get the original, or the header block is removed from its part. The Site Editor's panel doesn't show that wording, and the old screen no longer offers it. Should the overlay pass whether the header was drawn inside a part?

  Evidence: careers-industry/inc/parts.php:83-86, 166-170, 193-195, 216-226, 229-244; careers-industry/inc/chrome.php:77.

### careers-industry/inc/pathway-page.php

- `ci_pathway_page_html`, **text-mismatch, open** (`pathway-page-preview-bar-names-only-the-switch`, found batch 5 (theme PHP)): The staff preview bar always says "Turn on “Show its page” to show it to everyone.", but a Pathway or Industry that is Scheduled, a Draft, Pending or Private with "Show its page" already on also gets the preview, and turning the switch on would not show it.

  `preview` is `! cic_pp_has_page( $id )`, and `cic_pp_has_page` needs `post_status === 'publish'` as well as `ci_page` on and an address (`ci_slug_set`). `cic_pp_requested` resolves addresses of entries in `publish`, `future`, `draft`, `pending` and `private`, and `cic_pp_settle` (run at `save_post` for every status but trash and auto-draft) gives an entry an address once "Show its page" is on or an address is typed. So an editor who opens such an entry's page sees the bar telling them to turn on a switch that is already on; what is missing is publishing. Suggest wording that covers both (for example naming publishing too), or passing the reason in the view.

  Evidence: careers-industry/inc/pathway-page.php:28-31; careers-industry-core/inc/pathway-pages.php:48-51 (cic_pp_has_page requires 'publish'), :285 (statuses resolved), :302-305 (found/preview), :426 ('preview' => ! cic_pp_has_page( $id )); :93-98 and :113-118 (cic_pp_settle sets ci_slug_set whenever ci_page is on or a slug is typed, whatever the status).

### careers-industry/inc/section-patterns.php

- `ci_section_patterns`, **dead-code, open** (`section-patterns-rest-request-at-init`, found batch 5 (theme PHP)): The `init` code that registers the patterns tests `defined( 'REST_REQUEST' ) && REST_REQUEST`, which is never true at `init`: WordPress defines `REST_REQUEST` in `rest_api_loaded()` at `parse_request`, after `init`.

  Harmless; the condition could be dropped or the comment could say the URI and JSON checks are the real REST test. The page describes it that way.

  Evidence: careers-industry/inc/section-patterns.php:85 (inside `add_action( 'init', …, 30 )`, :82-110). The other two tests on the same line (`wp_is_json_request()` and `/wp-json/` in `REQUEST_URI`) are what let REST requests through.

### careers-industry/inc/sections.php

- `ci_migrate_sections`, **question, open** (`migrate-sections-drops-sitewide-messages`, found batch 5 (theme PHP)): The one-time migration rewrites the `ci_site_text` option to keep only `Header & footer|` keys, a group site-text.json no longer has, so if it runs it also deletes saved sitewide wording (`Messages|`, `Not found|`), and it filters the option even when no page needed switching.

  On a site that already ran it, nothing happens. On a fresh install `ci_pages` is set at `after_switch_theme` (pages.php:167) and the migration runs on the next request, before anyone could save messages, so in practice the loss needs the `ci_sections_v` flag to be deleted or `ci_pages` to appear after messages were saved. The `ci_front_data` closure's comment (sections.php:462) also still calls the messages screen "Site Content › Header & footer"; it is registered as "Site messages" (site-text.php:216-218). Should the filter keep `Messages|` and `Not found|` keys too, or be removed?

  Evidence: careers-industry/inc/sections.php:728-730 (`array_filter( $saved, fn( $k ) => strpos( $k, 'Header & footer|' ) === 0 ...)`), :732-742 (runs once when `ci_sections_v` is not '1' and `ci_pages` is set); careers-industry/inc/site-text.php:254-257 (`CI_SITEWIDE_TEXT`: 'Not found', 'Messages') and :222-248 (the Site messages screen saves them into `CI_TEXT_OPT` via `ci_text_save`); site-text.json's field groups include 'Messages' and 'Not found' but no 'Header & footer' (moved to parts, careers-industry/inc/parts.php:140-149).
- `ci_page_blocks_build`, **dead-code, open** (`page-blocks-build-step-is-array`, found batch 5 (theme PHP)): `if ( is_array( $c ) )` around each guide step is always true: `ci_clean_step` always returns an array.

  Minor. The page mentions it in the walkthrough.

  Evidence: careers-industry/inc/sections.php:444-448 (`$c = ci_clean_step( $st ); if ( is_array( $c ) ) { … $steps[] = $c; }`); :298-311 (`ci_clean_step` starts `$c = []` and returns `$c`).
- `ci_page_intro`, **comment-mismatch, open** (`excerpt-comment-says-search-results`, found batch 5 (theme PHP)): The comment above the excerpt-sync code says a page's excerpt is "used for search results, link previews and snapshots", but since 1.46.0 a page's meta description reads only `_ci_snippet`, never the excerpt.

  The code at `wp_after_insert_post` (sections.php:882-899) still sets the excerpt to the snippet or intro, which is fine; only the comment's reason is stale. The same stale reason appears in two other places: the docblock above `ci_meta_description` (setup.php:321-323, "the page's lede (its excerpt)") and tests/e2e/specs/12-blocks.spec.js:101 ("the excerpt is still the page's search snippet in <head>").

  Evidence: careers-industry/inc/sections.php:835-840 (comment) vs careers-industry/inc/setup.php:326-334 (`ci_meta_description`: "a page's Search snippet ... never its intro or excerpt (1.46.0)"); careers-industry/inc/snippet.php:3-5. The excerpt is still read by snapshot.php:59/64 (signature) and setup.php:272 (`CI.page.lede`).
- `ci_section_mount`, **question, open** (`section-mount-numbering-query-loop`, found batch 5 (theme PHP)): A section placed directly inside a Query Loop's post template (or any block that draws its inner blocks for other posts) is listed in `CI.blocks` but takes no number when drawn, so every later section's `data-ci-n` points one entry too early: it falls back to its original wording, or takes the earlier entry's wording when the ids happen to match.

  The comment at :259-260 has in mind a query loop that shows other pages' content (whose sections are not in this page's content), which is handled; the case here is a section block placed in the loop's template itself. A loop that includes the current page would instead number the same section several times, and a loop with no results leaves the listed entry unmatched too. Edge case; worth deciding whether `ci_section_blocks` should skip `core/query` or the mount should count every own-content section.

  Evidence: careers-industry/inc/sections.php:367-377 (`ci_section_blocks` recurses into every block's `innerBlocks`, so a section inside `core/query` is listed by `ci_page_blocks_build`, :415-456); :259-265 (`ci_section_mount` numbers only when `get_the_ID() === get_queried_object_id()`, so inside a loop over other pages it prints `data-ci-n="-1"` without `++$n`, and over posts it prints nothing because `get_post_type()` is not 'page'); careers-industry/assets/js/site.js:1170-1171 (`BLOCKS[n]` with a mismatched id falls back to `{ s }`, the default wording).

### careers-industry/inc/setup.php

- `ci_asset`, **comment-mismatch, open** (`editor-canvas-css-comment-too-narrow`, found batch 7 (theme styles, data, templates and patterns)): `editor-canvas.css`'s opening comment says it 'only turns off entrance animations and shows what can be edited'. The file also lays out the guides for editing, hides the editor's own title box on section pages, and draws the 'Show to' tag on groups.

  CSS files have no units, and the file is loaded by an anonymous callback in `sections.php`, so this note sits on `ci_asset`, which gives it its address.

  Evidence: editor-canvas.css:1-2 (the comment); 21-31 and 34-36 (guide layout, .ci-step-proc, .ci-ed-card, .ci-rg-bar); 33 (hides .editor-visual-editor__post-title-wrapper); 38-39 (.ci-show-to and ::before).
- `ci_asset`, **question, open** (`editor-card-styled-twice`, found batch 7 (theme styles, data, templates and patterns)): `editor.css` and `editor-canvas.css` style `.ci-ed-card` two different ways, and both reach the editor canvas. `editor.css` gives a 2px solid navy border, 16px radius, Inter Tight font, an orange `.k` label and a Fraunces h3. `editor-canvas.css` gives a 1px dashed `--mist` border, 10px radius and a smaller slate `.k` label in `var(--sans)`. Which wins depends on how WordPress rewrites `add_editor_style` selectors and on load order.

  CSS files have no units, and the two files are loaded by anonymous callbacks, so this note sits on `ci_asset`, which gives `editor-canvas.css` its address. The owner should decide which look is meant and remove the other.

  Evidence: editor.css:3-6 (loaded with add_editor_style in setup.php:14); editor-canvas.css:29-31 (enqueued at enqueue_block_assets in sections.php:576). editor.js:992 and 1007 draw .ci-ed-card.
- `ci_local_inter_css`, **comment-mismatch, open** (`inter-font-comment-says-see-readme`, found batch 5 (theme PHP)): The comment above `ci_local_inter_css` says Inter Tight is "self-hosted if you add the files to assets/fonts/ (see README), otherwise Google Fonts", but the theme ships the files in assets/fonts/ and the theme README says nothing about fonts (docs/developing.md covers them).

  Evidence: careers-industry/inc/setup.php:20; careers-industry/assets/fonts/InterTight-Variable.woff2 and InterTight-Italic-Variable.woff2 are tracked; careers-industry/README.md has no mention of fonts; docs/developing/site-building.md:61 ("Both fonts are self-hosted ... Nothing loads from Google Fonts").
- `ci_meta_description`, **question, open** (`event-meta-description-no-ellipsis`, found batch 5 (theme PHP)): An Event's description is cut to 155 characters with `mb_substr` before the 160-character check, so a long Event description is cut mid-word with no `…`, while every other description over 160 is cut to 157 and gets `…`.

  Evidence: careers-industry/inc/setup.php:336 (`mb_substr( trim( preg_replace( '/\s+/', ' ', ... ['desc'] ) ), 0, 155 )`) and :346 (`mb_strlen( $d ) > 160 ? rtrim( mb_substr( $d, 0, 157 ) ) . '…' : $d`), which can never apply to it.
- `ci_meta_description`, **comment-mismatch, open** (`meta-description-comment-stale`, found batch 5 (theme PHP)): The comment above `ci_meta_description` says the description is "the page's lede (its excerpt), or the site's tagline on the home page"; the code uses the page's Search snippet (never a page's excerpt), a Pathway's or Industry's summary, an Event's description, a news post's excerpt, then the tagline on any page.

  Evidence: careers-industry/inc/setup.php:321-324 (comment) against 326-341 (the inner comment on 326 already says "never its intro or excerpt (1.46.0)").
- `ci_meta_description`, **text-mismatch, open** (`theme-readme-excerpt-for-search`, found batch 5 (theme PHP)): careers-industry/README.md says a page's excerpt is used "for search results and link previews" unless a Search snippet is set, but `ci_meta_description` never uses a page's excerpt (since 1.46.0): a page without a Search snippet gets the site's tagline.

  Evidence: careers-industry/README.md:31; careers-industry/inc/setup.php:327-341 (snippet, Pathway/Industry, Event description, `is_singular( 'post' ) && has_excerpt()` only for news posts, else `get_bloginfo( 'description' )`); inc/snippet.php:2-5; tests/e2e/specs/09-editing.spec.js:98-105.
- `ci_plain`, **comment-mismatch, open** (`ci-plain-docblock-misplaced`, found batch 5 (theme PHP)): `ci_plain`'s doc comment ("Plain text from a WordPress title/excerpt…") sits above `ci_needs_guides`, stacked on that function's own doc comment, and `ci_plain` itself has none.

  Evidence: careers-industry/inc/setup.php:370-372 (two `/** … */` comments before `function ci_needs_guides()`), :400 (`function ci_plain( $s )` with no comment).
- `ci_tour_front`, **comment-mismatch, open** (`tour-front-comment-says-enqueue-asks`, found Site tour phase 1 (docs close-out)): The docblock says ci_tour_front() is "worked out once per request: the enqueue and ci_front_data() both ask", but only ci_front_data() calls it; the enqueue reads the `tour` key of ci_front_data()'s answer instead.

  The `static` cache is harmless, but it is not shared by two callers as the comment says. The enqueue's own comment gives the real design: the script is decided from the data the page gets, so a filter that takes `CI.tour` off takes the script too.

  Evidence: `grep -rn ci_tour_front careers-industry careers-industry-core` finds only its definition and the call in ci_front_data(); the `wp_enqueue_scripts` closure in setup.php tests `! empty( $front['tour'] )`.

### careers-industry/inc/site-text.php

- `ci_footer_page`, **comment-mismatch, open** (`site-messages-comment-says-footer`, found batch 5 (theme PHP)): The `admin_menu` code's comment says "the footer sits in Site Content next to Menus", but the screen it adds is Site messages, which edits the page-not-found page and the messages; the footer is a template part edited in the Site Editor. sections.php:462's comment likewise calls the screen "Site Content › Header & footer".

  The function name `ci_footer_page`, the slug `ci-footer` and the nonce `ci_footer_save` are left from the old Header & footer screen; renaming the slug would break bookmarks and the plugin's links, so only the comments need updating.

  Evidence: site-text.php:218 (comment), :220-222 (menu title "Site messages"), :256 and :272 (the header and footer are template parts, edited in the Site Editor); sections.php:462.
- `ci_t`, **comment-mismatch, open** (`site-text-json-size-150kb`, found batch 5 (theme PHP)): The comment says the field list is 150 KB; `site-text.json` is now about 200 KB (sections.php's own comment at :62 says 200 KB).

  Evidence: site-text.php:61 ("the 150 KB field list"); sections.php:62 ("the 200 KB site-text.json"); careers-industry/inc/site-text.json is 199,728 bytes. sections.php:463 repeats "150 KB".
- `ci_text_is_html`, **question, open** (`text-is-html-entity-only-defaults`, found batch 5 (theme PHP)): A default that has an HTML entity but no tag (like `Industry Relations &amp; Careers · …`) counts as HTML here, so the server keeps tags saved into it, while `site.js` looks only for tags and escapes them, so those tags show on the site as literal text.

  Safe (the browser escapes), but the two sides disagree about these fields; the editor may offer bold and italic where the site then shows the tags.

  Evidence: site-text.php:41 (`/<[a-z\/]|&[a-z#][a-z0-9]*;/i`); careers-industry/assets/js/site.js:79-80 (`hasTag` tests `/<[a-z!\/]/i` only, and `T()`/`TD()` escape `<` and `>` when it is false). Affected fields: `Home|Hero › Eyebrow`, `Fairs & events|The spring fair › Name`, `Portfolio|Get feedback › Promo text`, `Resume|Get feedback › Promo text` and `Portfolio guide|Example pages › Website menu`.
- `ci_text_save`, **dead-code, open** (`site-text-history-never-read`, found batch 5 (theme PHP)): Each save keeps the last five earlier values of a field, with the time and the editor's display name, in the option `ci_site_text_hist`, but nothing in the theme, the plugin or the tests ever reads it, and nothing removes it (the plugin's privacy eraser and uninstall wipe cover only its own `cic_` data).

  Either show the history somewhere (as the guide layouts' history route does) or stop writing it.

  Evidence: site-text.php:15 (`CI_TEXT_HIST`), :169, :193-202, :210; `grep -rn 'ci_site_text_hist\|CI_TEXT_HIST'` over careers-industry, careers-industry-core, dev, tests, tools and .github finds only these lines, and dev/checks.php:3602 and :3620, which only name the option and clear it for a check; careers-industry-core/inc/uninstall-wipe.php:26 (`CIC_WIPE_OPTION_LIKE` is `cic\_%` and transients only).

### careers-industry/inc/snapshot.php

- `ci_snapshot_can`, **question, open** (`snapshot-unfiltered-html-half-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): No test shows that storing a snapshot needs unfiltered_html. Spec 05 (Contributor) and spec 08 (student) both use a page the person can't edit, so the 403 would come from edit_post alone.

  ci_snapshot_can is `current_user_can( 'unfiltered_html' ) && current_user_can( 'edit_post', $post_id )`. Spec 05's "people who can't post raw HTML can't store a page snapshot" posts for the Contact page as the Contributor, who can't edit pages at all. Spec 08 does the same as a student for the Portfolio page. If the unfiltered_html half were removed, both tests would still pass. Neither test covers the case it guards: someone who may edit the page but not post raw HTML, such as an Editor on a multisite network.

  Evidence: careers-industry/inc/snapshot.php:68-69; tests/e2e/specs/05-permissions.spec.js:38-51; tests/e2e/specs/08-security.spec.js:76-92
- `ci_snapshot_mount`, **dead-code, open** (`snapshot-stores-unnumbered-sections`, found batch 5 (theme PHP)): Sections that take no number (inside a synced pattern, or shown from another page) are still captured: site.js posts them under the key -1, the route stores them, and nothing ever prints them.

  `ci_section_mount` prints `data-ci-n="-1"` for such sections (sections.php:260-263). site.js collects every `.ci-mount[data-ci-n]` into `mounts` by that attribute, so all of them land on key `-1`, each one overwriting the last (site.js:1393-1394). The REST route keeps any numeric key, `-1` included (snapshot.php:270-273), and counts it toward the 2 MB limit (snapshot.php:279). `ci_snapshot_mount` is only ever asked for numbers from 0 up (sections.php:265-266). Nothing breaks, but the space is wasted.

  Evidence: careers-industry/inc/sections.php:260-266; careers-industry/assets/js/site.js:1393-1394; careers-industry/inc/snapshot.php:270-273, 279.
- `ci_snapshots_page`, **question, open** (`snapshots-skip-counted-up-to-date`, found batch 5 (theme PHP)): When a page in the hidden frame answers `skip` (nothing to store), the screen counts it as rebuilt and sets its row to "Up to date", though no snapshot was stored and the page's state is unchanged.

  `finish(e.data.ciSnapshot === 'ok' || e.data.ciSnapshot === 'skip')` (snapshot.php:414), and `finish` writes "Up to date" for any good result (snapshot.php:411). site.js sends `skip` in two cases: a page built from blocks that has no numbered section places (`.ci-mount[data-ci-n]`), and a page whose view it doesn't draw (site.js:1392-1396, 1402-1406). After a reload the row shows its real state again ("None yet"), and the dashboard notice keeps counting it.

  Evidence: careers-industry/inc/snapshot.php:405-414; careers-industry/assets/js/site.js:1392-1396, 1402-1406.

### careers-industry/inc/snippet.php

- `ci_snippet`, **question, open** (`snippet-required-rest-only`, found batch 5 (theme PHP)): The rule that a page can't be published without a Search snippet is enforced only on REST saves (`rest_pre_insert_page`); Quick Edit, Bulk Edit and any `wp_insert_post`/`wp_update_post` call can still publish a page with no snippet, although the file's comment says a page can't be published without one.

  Status `private` is also not checked (`in_array( $status, [ 'publish', 'future' ] )`). Is the gap intended (staff are expected to use the editor), or should a non-REST publish be checked too?

  Evidence: careers-industry/inc/snippet.php:3-5 ("so a page can't be published without one"), :18-42 (only `add_filter( 'rest_pre_insert_page', … )`); no `wp_insert_post_data`, `transition_post_status` or Quick Edit hook for pages in careers-industry/ or careers-industry-core/ (grep). The Pages list's Missing column (snippet.php:62-84) does show such pages afterwards.

### careers-industry/inc/updater.php

- `CI_GitHub_Updater::release`, **dead-code, open** (`theme-updater-release-force-unused`, found batch 5 (theme PHP)): `release( $force )` has a `$force` argument that skips the cached copy, but no caller passes it; Check again works by deleting the transient instead. This is the theme's copy of the plugin's note `updater-release-force-unused`, so it shows on the theme's page.

  Same code as careers-industry-core/inc/updater.php (byte-identical; dev/checks.php 'updater copies match').

  Evidence: careers-industry/inc/updater.php:68-69; calls are self::release() at :123, :241, :263, :284 and CI_GitHub_Updater::status() at careers-industry-core/inc/admin-menu.php:955; grep finds no release( true.

### dev/checks.php

- `check`, **comment-mismatch, open** (`checks-fail-on-deprecations`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The file's comments and developing.md say a PHP warning or notice fails the run. The handler counts every message `error_reporting()` includes (E_ALL), so deprecation messages fail it too.

  This matters on a newer PHP. A function deprecated in a later version would fail CI on that version, with a `FAIL  PHP:` line. That may be wanted, but the comments should say so. Unit chosen because the handler is top-level code, and `check` is the other thing that adds to `$fails`.

  Evidence: dev/checks.php:3 and :11 say "any PHP warning or notice". dev/checks.php:12 sets error_reporting( E_ALL ), and :13's handler adds to $fails for any $no that error_reporting() includes. docs/developing.md:27 and docs/developing/audit-fixes.md:11 repeat "warning or notice".
- `js_fn_src`, **comment-mismatch, open** (`checks-js-fn-src-not-top-level`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The comment says the helper finds a top-level `function name(`, but its pattern allows leading spaces, so it finds nested functions too. The site.js functions it is used on are nested.

  The code works as the checks need it to. Only the comment is wrong. Because the pattern allows nested functions, two functions with the same name at different depths in one script would both match, and the first in the file would be taken.

  Evidence: dev/checks.php:3144-3145: the comment says "a top-level `function name(`", and the pattern is `'/^\s*function ' . preg_quote( $name, '/' ) . '\s*\(/m'`. Targets are indented inside other code: careers-industry/assets/js/site.js:28 (safeUrl), :239 (savedLoad), :256 (signinBack), :1631 (trapTab).
- `js_run`, **question, open** (`checks-js-run-drops-stderr`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): js_run never reads Node.js's error output, so a script that throws shows up only as a `null` answer and a bare "node ran …" failure.

  When a check fails, the reason (a syntax error in the cut-out function, say) is lost. Printing the error output when decoding fails would make the failure clear. Reading stdout to the end before stderr could also stall if Node.js ever wrote more to stderr than the pipe holds, though the current scripts print little.

  Evidence: dev/checks.php:3154 opens three pipes. :3158 reads only $pipes[1]. :3159 closes $pipes[2] unread. The inline copy at :843-850 for ciShowMatch() does the same.
- `lift`, **question, open** (`checks-lift-braces-in-strings`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): lift's brace walk counts `{` and `}` inside strings and comments, so a lone brace in a string of a lifted function would cut it short or run past its end.

  Today an unbalanced brace would give eval a ParseError. Where the lift is inside one of the file's `try { lift( … ); } catch ( Throwable $e )` blocks (e.g. :409, :411, :1945) that becomes a misleading "<name> exists" failure; elsewhere it stops the run before its summary. Either way CI fails rather than passes. Balanced braces in a string are harmless. Walking tokens, as fn_calls does, would remove the limit.

  Evidence: dev/checks.php:31-34 counts every { and } character in the raw text. fn_calls (dev/checks.php:81-94) uses token_get_all and so skips strings. js_fn_src's comment (dev/checks.php:3144) admits the same limit: "no braces in its strings".
- `lift`, **dead-code, open** (`checks-lift-repeats`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): Eleven functions are lifted more than once from the same file. Each later lift returns at once and does nothing.

  Harmless. Each later group re-lists what it needs, which may be meant to keep the groups readable on their own. But each repeat reads like the first time the function appears, and a reader may think a fresh copy is loaded. A short comment, or dropping the repeats, would make that clear.

  Evidence (as of the 2026-12-13 audit fixes): dev/checks.php:171 and 2780 (cic_client_ip); 270, 1915 and 5280 (cic_ev_tz); 612, 1536 and 6114 (cic_log_label); 772 and 2626 (cic_ics_fold); 827 and 1034 (cic_rev_timing, cic_rev_session_end, cic_rev_same_day); 1592 and 2495 (cic_event_form_values); 1658 and 1916 (cic_event_row); 2403 and 2412 (cic_query_key_name); 5039 and 6202 (cic_tp_text). lift() returns when realpath($from) === realpath($file) (dev/checks.php:25).

### dev/wp_shim.php

- `apply_filters`, **question, open** (`shim-apply-filters-ignores-callbacks`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): `apply_filters` returns the value unchanged and never runs callbacks that `add_filter` stores in `$GLOBALS['__hooks']`; meanwhile `do_action` with a filter's name would run them.

  No check can test the effect of a filter; probably intended as a minimal stand-in, but worth confirming.

  Evidence: dev/wp_shim.php:11 (add_filter appends to __hooks), :12 (do_action runs __hooks), :13 (`function apply_filters( $h, $v ) { return $v; }`). A full checks run calls apply_filters (6 calls, for example through `cic_client_ip` in careers-industry-core/inc/helpers.php:82).
- `cic_site_data_fixture`, **dead-code, open** (`shim-site-data-fixture-unused`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): `cic_site_data_fixture` returns null and nothing in the repository defines or calls a function of that name, so the stand-in is never used.

  It looks left over from a check that has since gone; it can be removed.

  Evidence: dev/wp_shim.php:114; `grep -rn site_data_fixture` over the repository (outside docs/site's generated and content files) finds only that line.
- `current_time`, **question, open** (`shim-current-time-ignores-type`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The `current_time` stand-in always returns `time()` (an int), but the plugin calls `current_time( 'mysql', true )`, which in WordPress returns a date string like `2026-12-04 15:30:00`.

  A check that stores or compares the `updated`/`created` value sees a number where the live site writes a DATETIME string, so it cannot catch a format mistake.

  Evidence: dev/wp_shim.php:76; callers such as careers-industry-core/inc/reviews/sessions.php:256, reviewers.php:193, change.php:685, survey.php:386, admin.php:185 all pass 'mysql', true. A full checks run calls the stand-in (10 calls).
- `current_user_can`, **question, open** (`shim-caps-without-user`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The shim says every capability is granted (`current_user_can` is always true) while also saying nobody is signed in (`is_user_logged_in` false, `get_current_user_id` 0), a combination WordPress never produces.

  Neither is called by a full checks run today; a future check of a permission path would get an impossible state.

  Evidence: dev/wp_shim.php:113 and :120.
- `esc_html`, **question, open** (`shim-esc-html-double-encodes`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The `esc_html`/`esc_attr` stand-ins use `htmlspecialchars` with double-encoding on, so an existing entity like `&amp;` becomes `&amp;amp;`, where WordPress's leaves it as `&amp;`.

  Checks that compare HTML holding an entity would expect a different string from the live site. `esc_attr` shares the behavior.

  Evidence: dev/wp_shim.php:23-24 (`htmlspecialchars( (string) $s, ENT_QUOTES )`, double_encode defaults to true; `php -r` confirms `&amp;` -> `&amp;amp;`); WordPress's `esc_html` calls `_wp_specialchars( $text, ENT_QUOTES )` with double_encode false.
- `esc_textarea`, **question, open** (`shim-esc-textarea-quotes`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The `esc_textarea` stand-in calls `htmlspecialchars` with no flags, so its handling of `'` depends on the PHP version: on PHP 8.1+ it becomes `&#039;` as in WordPress, but on PHP 8.0, which the Checks workflow also runs `dev/checks.php` on, `'` is left as is.

  Not called by a full checks run today; passing ENT_QUOTES would make it the same on both versions.

  Evidence: dev/wp_shim.php:45; PHP 8.1 changed htmlspecialchars' default flags from ENT_COMPAT to ENT_QUOTES|ENT_SUBSTITUTE; .github/workflows/ci.yml `php` job matrix `['8.0', '8.3']` runs `php dev/checks.php`. WordPress's `esc_textarea` passes ENT_QUOTES explicitly.
- `is_front_page`, **dead-code, open** (`shim-view-stand-ins-unused`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): Five stand-ins (`is_front_page`, `get_queried_object`, `get_the_title`, `has_excerpt`, `get_the_excerpt`) read `$GLOBALS['__view']`, which nothing in the repository sets, and a full run of the checks calls none of them.

  If a check did call one without setting `__view`, PHP would warn about the undefined key, and dev/checks.php's error handler counts any warning as a failure. Either remove them or set `__view` where they are meant to be used.

  Evidence: dev/wp_shim.php:106-111 read `$GLOBALS['__view']`; grep finds `__view` nowhere else outside the docs. An instrumented copy of the shim run under `php dev/checks.php` (all 1703 checks passed) recorded no call to any of the five.
- `sanitize_text_field`, **question, open** (`shim-sanitize-text-field-looser`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The `sanitize_text_field` and `sanitize_textarea_field` stand-ins only strip tags and trim, so `%xx` codes survive in both, and in `sanitize_text_field` line breaks, tabs and runs of spaces survive too, where WordPress removes or collapses them.

  A check could pass with input the live site would clean differently (for example a value with a newline in a one-line field, or a `%2F`).

  Evidence: dev/wp_shim.php:46-47 (`trim( strip_tags( (string) $s ) )` for both). WordPress's `_sanitize_text_fields` strips `%[a-f0-9]{2}` octets in both cases and, only when not keeping newlines (sanitize_text_field), turns `[\r\n\t ]+` into one space. A full checks run calls both stand-ins.
- `sanitize_title`, **question, open** (`shim-sanitize-title-keeps-accents`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The `sanitize_title` stand-in does not remove accents, so an accented title gives a different Event slug in the checks than on the site: `cic_event_slug( 'Café Night', … )` starts `caf-night` here, `cafe-night` on WordPress.

  Related to event-slug-check-expects-stand-in-output (punctuation); this is the accent case, which no check exercises today.

  Evidence: dev/wp_shim.php:97 %-encodes every byte above 127 (`php -r` with the shim: sanitize_title('Café Night') = `caf%c3%a9-night`, and cic_event_slug's `%xx` strip then leaves `caf-night`). WordPress's `sanitize_title` calls `remove_accents` first (é -> e). careers-industry-core/inc/events/rules.php:93.
- `wp_kses`, **question, open** (`shim-wp-kses-keeps-everything`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The `wp_kses` stand-in returns the HTML unchanged, so a check of code that relies on `wp_kses` to remove unsafe markup would pass whatever that code did.

  Not called by a full checks run today; worth a guard (or a comment) before any security check relies on it.

  Evidence: dev/wp_shim.php:122 (`function wp_kses( $s ) { return (string) $s; }`).
- `wp_remote_get`, **dead-code, open** (`shim-http-mail-routes-unused`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): `wp_remote_get` reads saved answers from `$GLOBALS['__http']`, `wp_mail` writes to `$GLOBALS['__mail']` and `register_rest_route` writes `$GLOBALS['__routes']`, but no check fills `__http` or reads `__mail`/`__routes`, and a full checks run calls none of the three.

  They may be meant for checks not yet written; as they stand they can be removed or left with a comment saying so.

  Evidence: dev/wp_shim.php:5 (initialises __http, __mail), :83, :87, :112; grep of dev/checks.php finds no `__http`, `__mail` or `__routes`; an instrumented full run recorded no call to the three.

### tests/e2e/global-teardown.js

- `module.exports`, **question, open** (`e2e-teardown-log-filter-by-path`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The teardown counts a debug-log line as the theme's or plugin's only if the text contains `careers-industry` or `ci-e2e`. So a notice WordPress logs from its own files about this code (a `_doing_it_wrong` or a deprecation) passes unless its message happens to name those folders.

  The filter also catches every line from the test helpers themselves (`ci-e2e`) and any `PHP Fatal`/`PHP Parse` from anywhere, which neither the README nor the file's comment mentions. Whether WordPress-core notices caused by the plugin should fail the run is a question for the owner. The page describes the filter as it is.

  Evidence: tests/e2e/global-teardown.js:12 `log.split('\n').filter((l) => /careers-industry|ci-e2e|PHP (Fatal|Parse)/.test(l))`; the same pattern in tests/e2e/helpers.js:174 (`ourPhpErrors`). README.md:48 and global-teardown.js:1 say any PHP notice, warning or error from the theme or plugin fails the run.

### tests/e2e/helpers.js

- `waitForMail`, **comment-mismatch, open** (`waitformail-comment-says-recipient-or-subject`, found batch 9 (Learn lessons: parts 1–4 and 6)): The doc comment says waitForMail waits for an email "whose recipient or subject matches", but `match` is any predicate on the whole captured message, and specs match on the body.

  Evidence: tests/e2e/helpers.js:106 `/** Wait for an email whose recipient or subject matches, and return it. */`; line 114 `more.find((x) => match(x))` passes the whole captured object (to, subject, message, headers, attachments); tests/e2e/specs/03-forms.spec.js:34 matches on `x.message` only (`/confirm/i.test(x.message) && /cic_adv=confirm/.test(x.message)`); tests/e2e/specs/08-security.spec.js:177 and :187 also test `x.message`.

### tests/e2e/mu-plugins/ci-e2e.php

- `ci_e2e_ics_time`, **comment-mismatch, open** (`ci-e2e-stale-comments`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): Stale comments. The header says wp-env and lists only mail and background tasks. The expo-act and rev-zoom comments describe staff screens as not yet existing or not yet calling the function. The ci-person comment says the password comes back only for a throwaway account.

  The test site is tests/e2e/docker-compose.yml (its only wp-env trace is the x-wp-env YAML anchor). The file now registers 102 routes, not only reading and clearing mail and running background tasks. The Expo admin screens exist and already call cic_expo_reg_act, and the Staff screen already calls cic_rev_zoom_set. POST /ci-person with as=alumni also answers with a new password, not only who=new. The note is anchored to ci_e2e_ics_time because the header and the route closures have no named unit of their own.

  Evidence: tests/e2e/mu-plugins/ci-e2e.php header ("Loaded only in the wp-env test site"); the expo-act comment ("until the Expo admin screens exist"); the rev-zoom comment ("the Staff screen will call the same function"); the ci-person comment ("the password only for a throwaway") while its `case 'alumni'` also sets $pass with wp_set_password and returns it. careers-industry-core/inc/expo/admin.php calls cic_expo_reg_act; careers-industry-core/inc/reviews/admin.php calls cic_rev_zoom_set.

### tests/e2e/specs/02-snapshots.spec.js

- `serverMain`, **question, open** (`spec02-contact-title-not-restored`, found batch 8b (Checking & shipping: the end-to-end test specs)): Spec 02's "saving a page in the editor takes a new snapshot" renames the Contact page to "Contact us (e2e <time>)" and never changes it back. Later specs in shard 1 see the new title.

  The test calls `editPost({ title })` and `savePost()` on the Contact page and has no finally or restore. Shard 1 then runs 09-editing, which reads /contact/'s description, and 24-expo-registrations, 44-relationships-import and 47-people-known, among others, with that title. None of them checks the title today, so it is harmless now. It still leaks state between specs, which the suite's rule (every spec passes on a fresh site) is meant to avoid.

  Evidence: tests/e2e/specs/02-snapshots.spec.js:59-63 (no restore); tests/e2e/shard.sh ONE list: 01-public, 02-snapshots, then 09-editing, 18-layout, 24-expo-registrations, 40-copy-migration, 44-relationships-import, 47-people-known, 48-saved-jobs, 49-knowledge-pages

### tests/e2e/specs/08-security.spec.js

- `nonceFor`, **text-mismatch, open** (`e2e-readme-spec08-resume-admins`, found batch 8b (Checking & shipping: the end-to-end test specs)): tests/e2e/README.md says spec 08 checks that a resume opens for "its owner and Administrators". The spec never opens one as an Administrator.

  "a resume opens only for its owner, through a signed link, and must be a real PDF" tries the owner, a signed-out visitor, the Contributor, a tampered signature and a later expiry. cic_file_can_view does allow manage_options, but no test checks it. The note is anchored to nonceFor, the named helper that test uses, because the test itself has no unit.

  Evidence: tests/e2e/README.md:18 (`08-security` row); tests/e2e/specs/08-security.spec.js:123-160; careers-industry-core/inc/accounts/files.php:165-176

### tests/e2e/specs/09-editing.spec.js

- `desc`, **text-mismatch, open** (`e2e-readme-spec09-intro-as-snippet`, found batch 8b (Checking & shipping: the end-to-end test specs)): tests/e2e/README.md says spec 09 checks that "a page's intro is its search snippet unless one is set". The spec checks the opposite, and the theme has worked that way since 1.46.0: the intro never stands in for the Search snippet.

  The test "search results show the page's Search snippet, never its intro or excerpt" expects the description not to be the intro when the snippet is empty. ci_meta_description in careers-industry/inc/setup.php, and the header of careers-industry/inc/snippet.php, agree with the test. The README row is stale.

  Evidence: tests/e2e/README.md:19 (`09-editing` row); tests/e2e/specs/09-editing.spec.js:105; careers-industry/inc/setup.php:326

### tests/e2e/specs/10-emails.spec.js

- `openEmail`, **question, open** (`spec10-edited-email-restore-not-in-finally`, found batch 8b (Checking & shipping: the end-to-end test specs)): Spec 10's "an edited email is the one sent" puts "Request received (to the student)" back to the original only as its last step, outside any finally. A failure before that leaves the edited wording on the shard's site.

  The test saves a new subject and body, books an advising request, then presses Back to the original. If any check before that fails (for example, when no advising time is open), the saved edit stays in the emails option. No later spec in shard 2 reads that email today: 50-analytics books advising but checks only the analytics events it sends, and spec 23's meeting requests use their own email (`cic_adv_ek` turns `adv_new_student` into `mtg_new_student`, "We got your meeting request"). So the leak is harmless now, but a new spec in shard 2 that books advising and reads its email would get "Thanks …, your request is in". The fourth test in the same file uses try/finally for its own setting.

  Evidence: tests/e2e/specs/10-emails.spec.js:44 `act(page, 'save')` and :61-66 restore with no finally; compare :89-106; careers-industry-core/inc/advising.php:114-116 (cic_adv_ek)

### tests/e2e/specs/11-admin-workflow.spec.js

- `clearMailFor`, **question, open** (`spec11-clearmailfor-duplicates-clearmail`, found batch 8b (Checking & shipping: the end-to-end test specs)): clearMailFor duplicates the clearMail helper the file already imports.

  Evidence: tests/e2e/specs/11-admin-workflow.spec.js:3 imports clearMail from ../helpers; line 51 defines clearMailFor sending the same DELETE /wp-json/ci-e2e/v1/mail; it is used once, at line 46.
- `readyPartner`, **question, open** (`spec11-dashboard-reviews-card-test-loose`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test titled "the dashboard shows Review Events that need a look" only checks that the Portfolio reviews card is visible and links to the reviews tab; cic_home_attention draws that card whenever there is any Review Event, needing a look or not.

  Anchored on readyPartner because the test itself has no named unit; the file's three units are all helpers for other tests.

  Evidence: tests/e2e/specs/11-admin-workflow.spec.js:153 title; lines 159-161 check visibility and href only; careers-industry-core/inc/admin-menu.php#cic_home_attention (lines 9-18) draws the card when $rv['events'] is non-zero, with $rv['need'] only as its count. (Before step 4 of the admin redesign the card was drawn by cic_dashboard_page.)

### tests/e2e/specs/12-blocks.spec.js

- `main`, **comment-mismatch, open** (`spec12-excerpt-snippet-comment-stale`, found batch 8b (Checking & shipping: the end-to-end test specs)): The comment says the excerpt is still the page's search snippet in <head>, but since 1.46.0 a page's meta description never uses its excerpt; the excerpt is outside <main> only in the window.CI page data.

  The test's logic still holds (the excerpt is in the HTML outside <main>, so main() is needed), only the comment's reason is out of date.

  Evidence: tests/e2e/specs/12-blocks.spec.js:101 comment "(the excerpt is still the page's search snippet in <head>; it just isn't drawn in the page)"; careers-industry/inc/setup.php:325-341 ci_meta_description uses the Search snippet, an Event's description, a news post's excerpt or the tagline, never a page's excerpt (comment at 326: "never its intro or excerpt (1.46.0)"); setup.php:268-273 puts `lede` (the excerpt) in ci_front_data's `page`, printed as `window.CI` before site.js in the footer (setup.php:125-135).
- `patterns`, **comment-mismatch, open** (`spec12-navy-band-token-unchecked`, found batch 8b (Checking & shipping: the end-to-end test specs)): The comment says the navy band uses the navy token for its background, but the test only checks the background isn't transparent; the --navy value it reads is never compared.

  Evidence: tests/e2e/specs/12-blocks.spec.js:50 comment; line 51 reads [backgroundColor, --navy] into band; line 52 only expects band[0] not to be 'rgba(0, 0, 0, 0)'. band[1] is unused.
- `patterns`, **question, open** (`spec12-pattern-floor-counts-section-patterns`, found batch 8b (Checking & shipping: the end-to-end test specs)): The floor of 15 theme patterns is loose: the `careers-industry/` name filter also takes in the 80+ section patterns, so the check would still pass with most theme patterns gone.

  Evidence: tests/e2e/specs/12-blocks.spec.js:15 filters on `careers-industry/`; line 21 `expect(list.length).toBeGreaterThanOrEqual(15)`; the section patterns are named careers-industry/section-* (careers-industry/inc/section-patterns.php:68); spec 20 line 24 expects at least 80 of them.

### tests/e2e/specs/13-features-in-blocks.spec.js

- `num`, **comment-mismatch, open** (`spec13-faq-first-answer-comment-unchecked`, found batch 8b (Checking & shipping: the end-to-end test specs)): The comment says the first FAQ answer starts open and opening another closes it, but the test only clicks the second question and checks it gets `open`.

  Anchored on `num`, the only named unit inside that test.

  Evidence: tests/e2e/specs/13-features-in-blocks.spec.js:40 comment "the first answer starts open; opening another closes it"; lines 41-42 click `.faq-q` nth(1) and expect `.faq-item` nth(1) toHaveClass(/open/). Nothing checks the first item before or after.
- `num`, **question, open** (`spec13-section-number-check-compares-empty`, found batch 8b (Checking & shipping: the end-to-end test specs)): The check that the inquiry form's section "keeps its number when it's drawn again" compares an empty string with an empty string on a page made with makePage, so it can't fail.

  The test page is a new page, not one of the site's views, and its section block has no kept number, so the number is never drawn and both reads are ''. A regression that renumbered or dropped the number on redraw (mountSection's data-sec-n restore, site.js:1172-1175) would still pass.

  Evidence: tests/e2e/specs/13-features-in-blocks.spec.js:51-61 reads `[data-ci-sec="contact.form"] .eyebrow` before and after with num() and expects them equal; careers-industry/assets/js/sections/contact.js:21 draws that eyebrow from SN(); careers-industry/assets/js/site.js:381 SN() returns NUM_FIX or '' when PAGE_NUM is empty; site.js:1385 sets PAGE_NUM from PAGE_NUMS[data-view]; data-view is '' for a page a person made (ci_view_for_page, careers-industry/inc/menus.php:44-50); NUM_FIX comes from the block's `num`, which the test's sec() never sets (site.js:1176).

### tests/e2e/specs/14-site-parts.spec.js

- `revert`, **question, open** (`spec14-test4-depends-on-test3-wording`, found batch 8b (Checking & shipping: the end-to-end test specs)): Test 3 leaves the old 'Header & footer' wording in the theme's wording option for the rest of the run, and test 4 depends on it, so test 4 can't run alone.

  Evidence: tests/e2e/specs/14-site-parts.spec.js:98-104 posts to /ci-e2e/v1/parts-migrate, which merges the body into CI_TEXT_OPT (tests/e2e/mu-plugins/ci-e2e.php:422); the finally (lines 117-120) only reverts the parts; line 136 expects '#menu-btn' to read 'Browse', which comes from that option through ci_part_text (careers-industry/inc/parts.php:83-85). The file runs in serial mode (line 19), so the order holds in a full run but not with a single-test filter.

### tests/e2e/specs/16-privacy.spec.js

- `register`, **question, open** (`spec16-erase-unlinks-registrant-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test title says erasing the only Representative "unlinks who registered", but nothing in the test checks that, and the person erased is a Representative, not employer4 who registered.

  Evidence: tests/e2e/specs/16-privacy.spec.js:337 title; line 341 registers as employer4 with the throwaway person as the only Representative; lines 344-353 check items_removed, the staff alert's subject and message, and that a second erase removes nothing and sends no alert. The comment at lines 277-279 says erasing "unlinks the registrations" a person made, which this test never exercises.

### tests/e2e/specs/21-motion.spec.js

- `makePage`, **comment-mismatch, open** (`spec21-reduced-motion-at-once-waits`, found batch 8b (Checking & shipping: the end-to-end test specs)): With reduced motion the comment says figures show their values "at once", but toHaveText waits up to the 10-second expect timeout, so a count-up still running would pass.

  Evidence: tests/e2e/specs/21-motion.spec.js:154 comment "figures show their values at once"; line 158 `await expect(...big-number).first()).toHaveText('30+')` with no timeout; tests/e2e/playwright.config.js:11 `expect: { timeout: 10000 }`. Test 3 (line 100) gives the animated count-up only 5000 ms, so the reduced-motion check is looser than the animated one.

### tests/e2e/specs/22-portfolio-reviews.spec.js

- `asUser`, **question, open** (`spec22-events-api-rev-loop-checks-nothing`, found batch 8b (Checking & shipping: the end-to-end test specs)): In "the events API lists no Review Event of its own", the check that every entry with `rev` has `rev === url` compares two values built from the same call, and on a fresh shard no listed Event has a Review Event when it runs, so it usually checks nothing.

  Attached to `asUser`, the group's helper, because the test itself is not a unit. Making the booking Event first (or reusing the one from "the generic sign-up refuses") and asserting at least one entry has `rev` would make the loop meaningful.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:106 `for (const e of list.filter((x) => x.rev)) expect(e.rev).toBe(e.url);`; careers-industry-core/inc/events.php:71 `'url' => cic_event_url( $post )` and :81 `'rev' => cic_event_url( $post )`; neither cic_event_rows_folded nor cic_event_rows_with_expo (inc/events/rules.php) changes `url` or `rev`. The first Event with booking in this spec is made at line 130, in a later test; the shard-6 specs before 22 (12, 20) make none.
- `can`, **comment-mismatch, open** (`spec22-portfolio-no-session-comment-wrong`, found batch 8b (Checking & shipping: the end-to-end test specs)): The portfolio test's comment says Rae has no session with `student2`, but whichever of `student2` and `student3` won the race does hold a booked session with her; it is refused only because that booking shared no PDF.

  The check passes for the wrong reason: if the race's body ever shared the PDF, the winner's `can` would turn true and the test would fail with a misleading comment. Line 805 also repeats line 801's check.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:803 `// a student they have no session with` (and 804); the race books Rae for the winner at 735-740 with `pdf: false`, and the winner only cancels later, at 885. careers-industry-core/inc/reviews/sessions.php:438 requires `s.pdf = 1` in cic_rev_can_view_portfolio.
- `countOf`, **comment-mismatch, open** (`spec22-cancel-reopen-comment-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): "The student cancels and the time reopens" ends with a comment that booking again works and that a student can't cancel after booking closes ("see the window test"), but the test checks neither and no such window test exists in the file.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:900 `// booking again works, and a student's own cancel after booking closes isn't allowed (see the window test)` is followed only by closing the two contexts (901-902). No test in the file tries a student's cancel after booking closes.
- `match`, **comment-mismatch, open** (`spec22-copy-again-comment-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): "Copy to the other dates in the series" ends with the comment "copying again adds nothing", but the test never presses Copy a second time.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:542-544: the comment is followed only by `page.goto(hrefs[0])` and a check that two boxes are ticked; `.rev-copy` is clicked once, at line 537.
- `nightEvent`, **comment-mismatch, open** (`spec22-account-email-twice-comment-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): "The same email can't sign up twice" says "the account's own email is the same one, too", but it only loads the page as `reviewer`; it never tries a second sign-up with the account's address.

  Attached to `nightEvent`, which the test calls, because tests are not units. A POST to the sign-up route as `reviewer` (or anonymously with the reviewer account's address) expecting 400 `cic_rev_dupe` would test what the comment claims.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:371-375: after the comment it only does `login(page, 'reviewer')`, `page.goto(ev.url)` and expects `.rev-mine` to say "You're reviewing". The sign-up route forces a signed-in person's address to the account's (careers-industry-core/inc/reviews/reviewers.php:912-913), so a POST as `reviewer` would be refused with `cic_rev_dupe`.
- `nonceOf`, **comment-mismatch, open** (`spec22-edit-until-start-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test named "a student edits what they share, until the time starts" never tries an edit after the session starts, so the "until the time starts" part is untested here.

  Attached to `nonceOf`, the helper the test calls, because tests are not units. Moving the session into the past with `rev-age` and expecting 400 would test the name's claim.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:771-787 sends two PATCHes and one edit through the form, all before the Slot; cic_rev_session_update refuses an edit once `time() >= slot_ts` (careers-industry-core/inc/reviews/sessions.php:242-243).
- `qs`, **comment-mismatch, open** (`spec22-survey-first-answers-kept-unchecked`, found batch 8b (Checking & shipping: the end-to-end test specs)): "A survey link can't be reused or forged" says "the answers from the first submission are the ones kept", but it only checks `done` is true; it never compares the stored answers with the first ones.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:1755-1757: the comment is followed by `expect((await get.json()).done).toBe(true)` and a Cache-Control check. The first submission answered attend No and prepared 4 (1681-1682); the rejected one sent `prepared: '3'` (1753).
- `screen`, **comment-mismatch, open** (`spec22-reviewer-mode-room-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "a Reviewer's mode, room and table are set on the screen" sets only the table; the Reviewer Mode and room are never touched.

  Attached to `screen`, which builds the address the forged form is posted to.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:1293-1306 fills only `input[name=tbl]`. Its forged post (1303) sends `rid`, while cic_rev_admin_actions reads `id` from `$_POST` (careers-industry-core/inc/reviews/admin.php:423-425), so it is refused by check_admin_referer (admin.php:422) but would change nothing even with a good nonce; it doesn't prove the nonce is what stops a well-formed forgery.
- `vbook`, **comment-mismatch, open** (`spec22-waitlist-copied-date-comment-wrong`, found batch 8b (Checking & shipping: the end-to-end test specs)): The waitlist test's comment says Rae signed up to the first virtual date "when times were copied to the series", but the copy test signed her up there directly and copied to the second date.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:1006; the copy test volunteers on `hrefs[0]` (511-526) and copies to `hrefs[1]` (537-541); the waitlist test's `vev` is the first virtual link (995), the same date as `hrefs[0]`.
- `who`, **comment-mismatch, open** (`spec22-other-session-see-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "a student can't see, edit or cancel another student's session" tries PATCH and DELETE only; nothing tries to read another student's session.

  Attached to `who`, which made the two students' windows used here.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:761-769 sends only `PATCH`/`DELETE` to `reviews/session/<sid>`. That route registers only PATCH and DELETE (careers-industry-core/inc/reviews/rest.php:281-331), so "see" would mean checking that another student's session never appears in `GET /ci/v1/reviews/<slug>` or `/ci/v1/me`.

### tests/e2e/specs/23-meetings.spec.js

- `openSlots`, **question, open** (`spec23-signed-out-advising-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "signed out, meetings need an account; inquiries and advising stay open" never sends a career advising request, so nothing checks that advising stays open to signed-out visitors.

  The test sends a meeting request (expects 401) and an inquiry (expects 201), and that is all. `cic_adv_can_book( 'advising' )` does let a signed-out caller book (an empty kind is not in `CIC_MEETING_KINDS` or `faculty`), but no test here proves it.

  Evidence: tests/e2e/specs/23-meetings.spec.js:109-114; careers-industry-core/inc/advising.php:102-109

### tests/e2e/specs/24-expo-registrations.spec.js

- `addDays`, **comment-mismatch, open** (`spec24-last-years-packages-name-wrong`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test named "staff create an Expo, copying last year's packages, move its date and add a package" copies the packages of the seeded current Expo, "Illinois Design Expo (e2e)", 40 days ahead: the file's `expo-seed` call doesn't send `?last_year=1`, so no last year's Expo exists.

  The test itself checks the label "Copy Sponsorship Packages from Illinois Design Expo (e2e)" and the notice "Copied 2 Sponsorship Packages from Illinois Design Expo (e2e)". The name describes what staff would do in real use, not what the test does. The page says so in its test list. Attached to `addDays`, the helper this test uses, because tests are not units.

  Evidence: tests/e2e/specs/24-expo-registrations.spec.js:52,343-358; tests/e2e/mu-plugins/ci-e2e.php:1378-1380,1408-1420
- `post`, **question, open** (`spec24-expo-over-text-check-passes-anyway`, found batch 8b (Checking & shipping: the end-to-end test specs)): In "an Expo that is over keeps its details and packages…", the checks that each hand-posted form's answer contains "This Expo is over; its details are kept for reports." pass whether or not the action was refused, because every screen of an Expo that is over prints that sentence in its `#expo-over` notice.

  `cic_expo_admin_expo` echoes `CIC_EXPO_OVER` in `#expo-over` whenever `cic_expo_is_closed( $e )` and the Expo isn't cancelled, and the request follows `cic_expo_admin_actions`' redirect to that screen, so the answer always holds it. Only the checks after `admin.reload()` (no "Too late" package, the declined row still Declined) show that `cic_expo_do_package` and `cic_expo_do_act` refused the forms. Checking the error notice (`.notice-error`) would make the two text checks mean something.

  Evidence: tests/e2e/specs/24-expo-registrations.spec.js:554-561; careers-industry-core/inc/expo/admin.php:989-992, 442-444, 512-514

### tests/e2e/specs/25-expo-pages.spec.js

- `end`, **question, open** (`spec25-contexts-left-open-on-failure`, found batch 8b (Checking & shipping: the end-to-end test specs)): 25-expo-pages opens browser contexts with `browser.newContext()` and closes each only after every step before its `close()` passes, so a failing check leaves the context open for the rest of the worker's life.

  Contexts are opened in `test.beforeAll` (one), and in the tests "signed out…" (one), "waiting for approval…" (two) and "once the Expo is over…" (three inside its `try`, plus one after its `finally`). 24-expo-registrations keeps every context in a `contexts` list closed by `test.afterAll` for exactly this reason (its comment: "a context left open lives as long as the worker").

  Evidence: tests/e2e/specs/25-expo-pages.spec.js:29,35,43,69,191,200,203,210,222,240,243,252,255,261,265-268; tests/e2e/specs/24-expo-registrations.spec.js:12-21

### tests/e2e/specs/26-expo-attendees.spec.js

- `shares`, **comment-mismatch, open** (`spec26-sue-comment-names-no-account`, found batch 8b (Checking & shipping: the end-to-end test specs)): The `attending students` group's comment says "Sue isn't attending", but the student who shares and isn't attending is `student3`, Sam student3. No test account is called Sue, so the later check `not.toMatch(/Sam student2|Sue|count|total/i)` can never catch `student3`'s name.

  tests/e2e/setup.sh creates `student2` and `student3` both with the first name Sam (`--display_name="Sam $n"`). Test 17 still proves `student3` is left out, through `toEqual(['Ada Student'])` on the names. The "Sue" part of the regular expression checks nothing. The note sits on `shares` because the comment describes the `shares` calls in the group's `test.beforeAll`, which has no unit of its own.

  Evidence: tests/e2e/specs/26-expo-attendees.spec.js:441-444 (comment "Sue isn't attending", `shares(... 'student3' ..., ['profile'])`), :467 (`not.toMatch(/Sam student2|Sue|count|total/i)`); tests/e2e/setup.sh:45-46 (`--first_name=Sam --last_name=$n --display_name="Sam $n"` for student2 and student3).

### tests/e2e/specs/27-expo-site.spec.js

- `axe`, **question, open** (`spec27-photo-axe-copies-helper`, found batch 8b (Checking & shipping: the end-to-end test specs)): The photo patterns' two "axe passes" tests repeat the body of `axe` line for line instead of calling it, so a change to `axe` (its rules, its wait, its scroll) doesn't reach them.

  Evidence: tests/e2e/specs/27-expo-site.spec.js:29-35 (`axe`); :693-697 (the same scroll, 600 ms wait, `addScriptTag({ content: AXE })` and `axe.run('main', { runOnly: ['wcag2a', 'wcag2aa'] })` mapping, inline).
- `shown`, **question, open** (`spec27-one-expo-me-call-not-from-attendees`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test 'a student sees "Everyone" and "Students"' says the "Expo Attendees" group is what asks GET /expo/me once, but the count of one would hold even if that group didn't need it.

  For an approved student, site.js's `needs` returns true for both `attendees` and `presenters` ("any approved account (not staff) can be named a presenter"). `ciShow` puts every waiting group in `later` and calls `expoMe()` once for all of them. So `calls.length === 1` proves that at least one group waits for the answer and that one request serves them all, not that the "Expo Attendees" group is the one that asks. The note sits on `shown` because the test's callback has no unit.

  Evidence: tests/e2e/specs/27-expo-site.spec.js:96-99 (comment and `expect(calls.length).toBe(1)`); careers-industry/assets/js/site.js:1361-1367 (`needs`: `attendees` for student/faculty/alumni, `presenters` returns true), 1368-1370 (`later`, one `expoMe()` call).
- `signedIn`, **question, open** (`spec27-signedin-contexts-left-open`, found batch 8b (Checking & shipping: the end-to-end test specs)): This `signedIn` opens a browser context it never records, so a test that fails before its own `page.context().close()` leaves that context open for the rest of the worker's run. Spec 26 avoids this with `newContext`.

  Spec 26 (and 24) keep every context in `contexts` and close them all in `test.afterAll`, with the comment "a context left open lives as long as the worker". Here most tests close their context on their last line (for example the student, partner, Exhibitor and staff tests), and only three use `finally`. With `mode: 'serial'`, a failure skips the rest of the file, but the open contexts stay until the worker ends.

  Evidence: tests/e2e/specs/27-expo-site.spec.js:38-42 (`browser.newContext()` not recorded); :100, :112, :289, :303, :321, :331, :375 (close on the last line only); tests/e2e/specs/26-expo-attendees.spec.js:14-23 (`contexts`, `newContext`, `test.afterAll`).

### tests/e2e/specs/28-expo-program.spec.js

- `drop`, **question, open** (`spec28-review-entry-alone-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The last test's title says 'no career fair entry, or no review entry', but it never removes only the review entry; the review entry comes back only after every entry is dropped.

  A `drop('review')` step, with the other entries present, would test the review branch of `cic_expo_schedule_heal` alone, as the title promises.

  Evidence: tests/e2e/specs/28-expo-program.spec.js:828 (title), :837 `drop('fair')`, :846 `drop('')`; careers-industry-core/inc/expo/schedule.php:457-471 (the review branch of `cic_expo_schedule_heal` runs on its own when only the review entry is missing).
- `look`, **question, open** (`spec28-aged-invite-links-void-by-seam`, found batch 8b (Checking & shipping: the end-to-end test specs)): The reminder test's 403 on the first invitation link comes from the helper route that aged the invitation, not from the reminder. On the real site the first email's links keep working after a reminder, so the check tests the seam, not product behavior.

  The signature covers the invitation's `invited` time. `expo-invite-age` moves that time back 6 days, which voids the first links by itself. `cic_expo_invite_remind` never changes `invited`, so the reminder's links are signed with the same (aged) time, and without the seam the first email's links would still work. The comment is accurate about why the links are void, but read with the test's title ('reminded once, with links that work') it can suggest a reminder voids earlier links. Either say in the comment that the helper route voids them, or age the invitation in a way that leaves the signed time alone and check that the first links still work.

  Evidence: tests/e2e/specs/28-expo-program.spec.js:789 (`expo-invite-age?...&days=6`) and :796-797 (comment 'the aged invitation's old links are void', then `look(request, inv.al.accept)` expects 403); tests/e2e/mu-plugins/ci-e2e.php:3797-3811 (the route rewrites `invited`, its comment: 'which voids its links'); careers-industry-core/inc/expo/program.php:849-851 (`cic_expo_invite_data` signs the `invited` time), :861 and :876 (link and check use it); program.php:1116-1134 (`cic_expo_invite_remind` only sets `reminded = 1` and sends links signed with the stored time).
- `pitchRow`, **comment-mismatch, open** (`spec28-approved-pitch-change-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The comment says an approved pitch 'can't be withdrawn or changed any more', but the test only tries a withdrawal; no test sends a PATCH after approval.

  The behavior is right (a change after approval is refused), but it is untested here. Adding a `PATCH expo/pitches/<id>` expecting 409 would match the comment.

  Evidence: tests/e2e/specs/28-expo-program.spec.js:593-595 (comment, then only `POST expo/pitches/<id>/withdraw` expecting 409); careers-industry-core/inc/expo/pitches.php:242-296 (`cic_expo_pitch_update` refuses with 409 `cic_expo_bad_move` when `cic_expo_pitch_next( $status, 'resubmit', false )` is null); careers-industry-core/inc/expo/rules.php:577-597 (`cic_expo_pitch_next`: only `changes` + `resubmit` gives a status).

### tests/e2e/specs/29-expo-day.spec.js

- `sec`, **comment-mismatch, open** (`spec29-panel-sig-comment-says-s`, found batch 8b (Checking & shipping: the end-to-end test specs)): A comment in the Panel invitation test says 'panel, do and s are gone from the address'; the value is `sig`, not `s`.

  Minor: the check itself (`search` is empty) is right.

  Evidence: tests/e2e/specs/29-expo-day.spec.js:600; careers-industry/assets/js/sections/expo-live.js:800-807 (`dropPanelFromUrl` deletes `panel`, `do` and `sig`).

### tests/e2e/specs/30-expo-after.spec.js

- `as`, **comment-mismatch, open** (`spec30-header-says-later-tasks`, found batch 8b (Checking & shipping: the end-to-end test specs)): The file's header comment says the rest of the day and after it come "in later tasks", and doesn't mention the answering, results and My Expo parts the file now holds.

  Evidence: tests/e2e/specs/30-expo-after.spec.js lines 1-8: "cancelling an Expo, check-in and the report, and (in later tasks) the rest of the day and after it", ending with the hourly job. The file goes on to test answering the survey and its results (section heading at line 736, R6, R8, R9) and the survey on My Expo (line 894, R15).
- `q`, **question, open** (`spec30-signed-out-csv-checks-status-only`, found batch 8b (Checking & shipping: the end-to-end test specs)): The signed-out checks of the report CSV and the survey CSV only assert the answer isn't 200; they don't check the body holds no data.

  A signed-out download that answered 302 or 500 with the CSV in the body would pass. In the code as it is now, both admin_post handlers (inc/expo/day.php `admin_post_cic_expo_report_csv`, inc/expo/survey.php `admin_post_cic_expo_survey_csv`) `wp_die` with 403 before the nonce, so nothing leaks; the test is only weaker than its student twin.

  Evidence: tests/e2e/specs/30-expo-after.spec.js line 354 `expect((await request.get(href, { maxRedirects: 0 })).status()).not.toBe(200);` and line 887 the same for the survey CSV. The student checks after each (403, and the body without a name or address) are stricter.
- `q~2`, **question, open** (`spec30-cancelled-expo-set-by-helper`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "a cancelled Expo gets none of the three emails" sets the status straight through a helper route, not the Cancel button, so it never runs the hourly job on an Expo cancelled the real way.

  A cancel through `cic_expo_do_cancel` (inc/expo/day.php line 188) also sets `cancelled_from` and `cancelled_at`, cancels the Review Event and queues the cancel emails. `cic_expo_hourly_tick` (inc/expo/survey.php line 958) checks only the status, so the result is the same today, but a change that made the job look at those other settings would not be caught.

  Evidence: tests/e2e/specs/30-expo-after.spec.js line 1046 `request.post(E2E + 'expo-status?id=' + PK.id + '&status=cancelled')`; the expo-status route (tests/e2e/mu-plugins/ci-e2e.php line 3460) calls `cic_expo_save( [ 'status' => ... ] )` directly.
- `q~2`, **comment-mismatch, open** (`spec30-eight-days-test-uses-nine`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test named "an Expo that ended eight days ago is never surveyed" ends the Expo nine days ago.

  `cic_expo_survey_due` (inc/expo/rules.php line 772) sends the survey from 9 am on the day after the Expo ends, for seven days. Nine days back is safely outside that window; eight would sit at its edge, due or not depending on the time of day the test runs. The name is what's off, not the check.

  Evidence: tests/e2e/specs/30-expo-after.spec.js line 998, the test's name; line 1012 `expo-end?id=...&on=1&days_ago=9`.
- `surveyUrl`, **question, open** (`spec30-bad-survey-link-post-skips-row`, found batch 8b (Checking & shipping: the end-to-end test specs)): The bad-link test only ever sends GET to Al Umna's row with the student's signature, so its check that that row has no answers can't catch anything.

  A GET never stores answers, so the check that Al Umna's row has no answers passes whether or not `cic_expo_survey_find` (inc/expo/survey.php line 548) lets a mismatched signature through on POST. Posting to every link, or stepping through the links so each gets a POST, would make the check mean something.

  Evidence: tests/e2e/specs/30-expo-after.spec.js lines 760-772: `i % 2 ? request.post(bad[i % bad.length], ...) : request.get(bad[i % bad.length])` over 4 links. POST goes only to odd i, where i % 4 is 1 or 3, so `bad[0]` (alum.id with st.sig) and `bad[2]` are only ever sent as GET. Line 771 `expect(await answersOf(request, alum.id)).toEqual([])` follows.

### tests/e2e/specs/31-expo-return.spec.js

- `out`, **question, open** (`spec31-opt-out-once-checks-answers-only`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "the account opt-out is saved once however often it is sent" checks only the answers, so it can't tell whether a repeat writes again.

  If the early return were removed, both answers would be the same and the test would still pass, while the opt-out time moved and a second log line was written. Checking the meta's time or the log count would make the test's name true.

  Evidence: tests/e2e/specs/31-expo-return.spec.js lines 348-355: two `POST me/expo-invites { out: true }` and `expoInvites` false. `cic_expo_set_invites` (careers-industry-core/inc/expo/returns.php lines 82-92) returns early when nothing changes, else rewrites the user meta `cic_expo_no_invites` with `time()` and logs `expo_optout`.
- `to`, **comment-mismatch, open** (`spec31-send-later-comment-sends-nothing`, found batch 8b (Checking & shipping: the end-to-end test specs)): The comment "a Send later still sends nothing" is followed by no Send: the test only runs the mail queue again and counts the same four invitations.

  What the lines prove is that nothing more was left queued. A Send after the invitations went out is not tried there; the screen has no Send button by then (line 271), and the stale-tab Send at line 248 is the closest the test comes.

  Evidence: tests/e2e/specs/31-expo-return.spec.js lines 275-278: the tabs are closed, then `// a Send later still sends nothing`, `await flushQueue(request);`, `expect((await invites(request)).length).toBe(4);`. The stale tab's Send was at line 248, before the first flush.

### tests/e2e/specs/32-partner-orgs.spec.js

- `activity`, **question, open** (`spec32-ways-engaged-window-edge-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): 'Ways engaged counts the last two academic years' checks only activity 30 days ago and 900 days ago, so a window wrongly shrunk to the current academic year, or grown by a year, would still pass on most days of the year.

  The real window starts between one and two years back, so 30 days is always inside and 900 days (about 2.46 years) always outside. A window of the current academic year alone would fail only from 1 to 30 August; a window one year longer would include 900 days only for part of the year. The edge itself, the start of the previous academic year, is never tested. Activity dated a day after and a day before that start would pin it.

  Evidence: tests/e2e/specs/32-partner-orgs.spec.js:139-152; careers-industry-core/inc/accounts/org-public.php:75-80 (cic_org_ways_since: 1 August of the previous academic year)

### tests/e2e/specs/33-site-events.spec.js

- `event`, **dead-code, open** (`spec33-draft-slug-guards-never-run`, found batch 8b (Checking & shipping: the end-to-end test specs)): The check guarded by `if (draft.slug)` in 'a Draft is not public', and the slug addresses guarded by `if (ev.slug)` for the never-Published Draft in 'a signed-in account that is not staff gets nothing of a Draft', never run: a Draft made by the helper has an empty slug.

  So 'a Draft is not public' never checks /?ci_event=<slug> for a never-Published Draft, and the student test tries the slug addresses only for the once-Published Event. The guards make the test pass silently instead of checking anything. Either give the Draft a post_name in the helper, or drop the guarded lines.

  Evidence: tests/e2e/specs/33-site-events.spec.js:274,307; tests/e2e/mu-plugins/ci-e2e.php:776-814 (wp_insert_post with status draft leaves post_name empty, and the route answers 'slug' => post_name); careers-industry-core/inc/events/store.php:251-256 (cic_event_upkeep_slug sets an address only for a Published Event)

### tests/e2e/specs/34-event-sign-ups.spec.js

- `target`, **question, open** (`spec34-restore-attempts-aimed-at-live-event`, found batch 8b (Checking & shipping: the end-to-end test specs)): In the nonce and permission test, the restore attempts are aimed at an Event that is not Cancelled. So `unchanged` can't catch a restore that got past the guards. Only the 403 and 500 status checks guard that part of the test.

  Cancel a second Event first, with nobody signed up, and aim the restore attempts at it. Then a restore that got through would bring that Event back, and `unchanged` would fail.

  Evidence: tests/e2e/specs/34-event-sign-ups.spec.js:129-167. `target` (line 138) sends Cancel and Restore to `e`, which is Published and never cancelled. careers-industry-core/inc/events/lifecycle.php `cic_event_restore` (line 320 onward) refuses an Event that is not Cancelled with "This Event is not Cancelled." and changes nothing. So `unchanged` (lines 140-146), which checks that `e` is not Cancelled and is still listed, passes whether the restore handler's nonce check and capability check held or not. A cancel or delete that got through would change `e` or `binned`. A restore that got through would change nothing.

### tests/e2e/specs/35-review-events-on-events.spec.js

- `cancelEvent`, **question, open** (`spec35-cancel-order-unobserved`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test titled "cancelling … cancels the Review Event before the Event …" only checks the end state (Review Event, session and Event all Cancelled), so it cannot tell in what order those happened.

  `cic_event_cancel` closes the sign-ups first, then asks for the `event_cancelled` Session Change, and only then marks the Event Cancelled; when the Review Event is busy it reopens the sign-ups and refuses the whole cancel (the busy-cancel test proves the refusal). The ordering in the title is not observed by any check; the page describes what the test proves.

  Evidence: tests/e2e/specs/35-review-events-on-events.spec.js:342 (title), :352-356 (end-state checks only); careers-industry-core/inc/events/lifecycle.php cic_event_cancel.
- `reviews`, **question, open** (`spec35-booking-replaces-signup-unchecked`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "publishing with booking makes the Review Event, keyed by the Event; booking replaces sign-up" sends `signup: '1'` and `cap: '12'` but never checks that sign-up or the limit were turned off, so the "booking replaces sign-up" half of its title is untested there.

  The product does do it: `cic_event_clean` sets `signup` to 0 and `cap` to 0 whenever booking is on. Only the page test in the same file (no Sign up button on the Event's page) covers it indirectly. A check of the saved facts, or of the Details box, would pin the rule where the title claims it. The unit is the helper that builds the test's Event, since test bodies have no unit of their own.

  Evidence: tests/e2e/specs/35-review-events-on-events.spec.js:32 (title), :34 `reviews(t, { booking: '1', signup: '1', cap: '12' })`, :35-45 (no check of signup or cap); careers-industry-core/inc/events/rules.php:80-81 `'signup' => ! $book && …`, `'cap' => $book ? 0 : …`.

### tests/e2e/specs/36-series-and-site-calendar.spec.js

- `editing`, **dead-code, open** (`spec36-editing-helper-unused`, found batch 8b (Checking & shipping: the end-to-end test specs)): The helper `editing` is declared, but no test calls it.

  Remove it, or use it in place of the URL parsing in `leaveFor`.

  Evidence: tests/e2e/specs/36-series-and-site-calendar.spec.js:54 declares `editing`. `grep -n editing` on the file finds only that line. The tests get the ID of the Event that is open from the editor's address, in `leaveFor` (lines 62-68).

### tests/e2e/specs/38-career-interests.spec.js

- `count`, **question, open** (`spec38-count-escapes-only-ampersand`, found batch 8b (Checking & shipping: the end-to-end test specs)): `count` builds regular expressions from the kind and the Pathway's name but escapes only `&`. `&` has no special meaning in a regular expression, so a name with `(`, `+`, `.` or a similar character would be read as part of the pattern.

  The names the test passes (Brand & identity, Type & lettering, and the empty name) contain none of those characters, so it works today. The escape changes nothing.

  Evidence: tests/e2e/specs/38-career-interests.spec.js:510, `name.replace(/[&]/g, '\\&')`; spec 39 escapes every special character for the same job at tests/e2e/specs/39-pathway-pages.spec.js:195.
- `setPerson`, **question, open** (`spec38-older-consent-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "someone already sharing does not start sharing Career Interests" sets up its sharing through `ci-person`, which stamps today's consent version. So it never tries a consent given before the fifth item existed, which is the case its name describes.

  The test shows that opening the profile neither ticks the new box nor saves anything. It does not cover whether an account with an older consent record is treated differently.

  Evidence: tests/e2e/specs/38-career-interests.spec.js:162-169; tests/e2e/mu-plugins/ci-e2e.php:2763-2772 writes `cic_share` with `'version' => CIC_CONSENT_VERSION` (2026-11-24, careers-industry-core/inc/accounts/policies.php:208).
- `setPerson`, **question, open** (`spec38-student-major-not-restored`, found batch 8b (Checking & shipping: the end-to-end test specs)): The spec changes the fixture `student`'s major from Industrial Design (`id`) to Graphic Design (`gd`) and never changes it back. `ci-reset` and the afterAll clear only ticks, sharing and the asked mark.

  Spec 39 is the only file after 38 in name order, and none of its tests depends on `student`'s major, so nothing fails today. A later spec that relied on the fixture `student` being Industrial Design would pass on its own and fail after spec 38 on the same site.

  Evidence: tests/e2e/setup.sh:39 gives `student` `cic_major` = `id` (student2 and student3 are `gd`, :47); tests/e2e/specs/38-career-interests.spec.js:188 and :500 call `setPerson` with `major: 'gd'` for `student`. The class years set at :500-502 equal the fixtures' own (this year + 1). The afterAll at :32-36 and its comment at :31 promise only "nothing ticked and nothing shared, no throwaway accounts, and the 20 Pathways". tests/e2e/mu-plugins/ci-e2e.php:2811-2817 (`ci-reset`) deletes only `cic_career_interests`, `cic_ci_asked` and `cic_share`.
- `signInAs`, **question, open** (`spec38-refused-save-any-failure-passes`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "a student awaiting approval can save; a declined or suspended account cannot" checks only that the declined and suspended saves did not succeed. Any failure (401, 403, 500) passes, not only the plugin's refusal.

  Checking that `r.status()` is 400 and checking the message, as the test for staff does, would prove that the refusal comes from `cic_ci_can_edit` and not from an error somewhere else. The stored list is also checked, so a save that wrongly went through would still be caught.

  Evidence: tests/e2e/specs/38-career-interests.spec.js:74 `expect(r.ok(), as).toBe(ok)`. Compare :60-61, which checks for status 400 and the message "Career interests are for student accounts." that the route returns at careers-industry-core/inc/accounts/career-interests.php:335 through `cic_bad` (careers-industry-core/inc/accounts/rest.php:330).

### tests/e2e/specs/39-pathway-pages.spec.js

- `part`, **question, open** (`spec39-page-off-skips-directory`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "turning the page off takes the links away everywhere" checks the Pathways page, My interests and the Industry page. It does not check the students directory card or the opened profile, which the test before it showed linking the same name.

  The directory's links come from the same `url` in `cic_ci_options` (via `cic_pp_url`), so they very likely go too. The test's name promises more than the test checks.

  Evidence: tests/e2e/specs/39-pathway-pages.spec.js:414-430 (no visit to `/account/#students`); :402-411 check that the directory card and `#ac-modal` link Brand & identity while its page is on.

### tools/fonts/brotli.py

- `compress`, **comment-mismatch, open** (`brotli-stand-in-always-used`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): `tools/fonts/build.py` says `brotli.py` stands in for the real brotli module only if brotli isn't installed. In fact the stand-in is used even when `brotli` is installed (only an installed `brotlicffi` takes its place), so Node.js is usually needed.

  When you run `python3 tools/fonts/build.py`, Python puts the script's own folder (`tools/fonts/`) first on `sys.path`. So when fontTools runs `import brotli` (in `fontTools/ttLib/woff2.py`), it finds `tools/fonts/brotli.py` before any installed `brotli` package. The `sys.path.append(os.path.dirname(__file__))` line adds that same folder again, at the end of the list, so it does nothing. Its comment, "the brotli stand-in, only when the real module is missing", describes what the code seems meant to do, not what it does. Recent fontTools tries `import brotlicffi as brotli` before `import brotli`, so an installed `brotlicffi` is the only thing that bypasses the stand-in. Otherwise every WOFF2 file is compressed by `node -e` through `_run`. `compress` also ignores the `mode` fontTools passes (`MODE_FONT` for the font data, `MODE_TEXT` for WOFF2 metadata) and always uses font mode at quality 11. Separately, recent fontTools decompresses WOFF2 with `brotli.Decompressor()`, which the stand-in doesn't define, so `decompress` is never called and reading a WOFF2 through the stand-in would fail; `build.py` only reads `.ttf`, so it is unaffected today.

  Evidence: tools/fonts/build.py:9 (docstring: "brotli.py here stands in for the brotli module using Node, if brotli isn't installed"), :11 (`sys.path.append(...)  # the brotli stand-in, only when the real module is missing`); tools/fonts/brotli.py:5-7 (`_run` runs `node`; `compress` ignores its keyword arguments); fontTools 4.69.1 `ttLib/woff2.py` (imports `brotlicffi` first, `brotli.compress(..., mode=brotli.MODE_FONT)`, `brotli.Decompressor()`).

### tools/patterns.py

- `btn`, **dead-code, open** (`patterns-btn-if-false-branches`, found batch 7 (theme styles, data, templates and patterns)): `btn` starts with `a={'url':url} if False else {}`, which always gives `{}`; the `PH` definition picks its separator with the same `if False else` trick, so one branch of each never runs.

  The `url` never goes into the button's block settings (WordPress's Button block keeps its link only in the saved HTML, which `btn` writes), so the output is right; the conditional only hides an abandoned choice, and can mislead a reader into thinking the URL is stored as a block attribute. Same in the module-level `PH`: the `is-style-default` separator is never written.

  Evidence: tools/patterns.py:31 (`a={'url':url} if False else {}`), :106 (PH separator `... if False else ...`).
- `cover`, **text-mismatch, open** (`photo-hero-expo-venue-illini-union`, found batch 7 (theme styles, data, templates and patterns)): The Photo hero pattern's stand-in date line puts the Expo at "Illini Union", but CONTEXT.md says the Expo is in Chicago and that the fair at the Illini Union is the spring fair, a different thing.

  The stand-in is "Saturday, April 18, 2026 · Illini Union" under the eyebrow "Illinois Design Expo". The Expo page's lede in `inc/pages.php` is "A one-day employer fair and networking event in Chicago…", and the Expo page pattern's own hero says "Meet design employers in Chicago". Staff type over the stand-in, but a hero added and published unchanged would give the wrong venue (and a past date). The text sits in the module-level `HERO` definition; `cover` is the helper that builds it.

  Evidence: careers-industry/patterns/photo-hero.php:14,18; tools/patterns.py:167 (HERO), :184 (EXPO_HERO 'Spring · Chicago', 'Meet design employers in Chicago'); careers-industry/inc/pages.php:35; CONTEXT.md:229 (Distinctions: the spring fair is at the Illini Union; the Expo is in Chicago).
- `feature`, **comment-mismatch, open** (`patterns-expo-differs-from-convert`, found batch 7 (theme styles, data, templates and patterns)): The comment says the Illinois Design Expo pattern is the landing page "as Site Content › Convert pages writes it". Convert pages writes different blocks in several places.

  The differences come from `ci_conv_expo_landing` in `careers-industry/inc/expo-pages.php`. Its recap, `ci_expo_recap`, has the figures 20–35, ID + GD and 1 day; the pattern's recap has 42, 87 and 600. Its FAQ has a fourth question, "Can I get feedback on my portfolio?", and opens the first answer; the pattern has three questions, all closed. Its menu group has className `ci-expo-menu-wrap`, and the pattern's has none. Its feature headings come from wording (`ci_expo_feature_split`), and the pattern types them in. The two are written separately (`patterns.py` and `expo-pages.php`), so nothing keeps them in step.

  Evidence: tools/patterns.py:175 comment; careers-industry/inc/expo-pages.php:80-150 (ci_conv_expo_landing), 63-74 (ci_expo_recap), 136-145 (FAQ), 32 (ci-expo-menu-wrap); tools/patterns.py:173 and careers-industry/patterns/page-expo.php:317-341 (RECAP), 357-369 (FAQ), 76 (menu group); careers-industry/inc/convert.php:114-119 (ci_b_details' third argument).
- `grid`, **text-mismatch, open** (`patterns-cards-do-not-wrap`, found batch 7 (theme styles, data, templates and patterns)): The Cards pattern's description tells staff "Add or remove cards; they wrap to fit", but the cards are columns of a Columns block, which on wide screens stay in one row and only stack on phones.

  `grid`'s own comment says "Columns share the width evenly and stack on phones". It builds a core/columns block. `blocks.css` has no rule letting `.wp-block-columns` wrap, and WordPress's own Columns styles set `flex-wrap: nowrap` from 782px up, so a fourth or fifth card squeezes the row rather than starting a new one.

  Evidence: careers-industry/patterns/cards.php:6 (Description), :16 (wp:columns); tools/patterns.py:59-64 (grid), :120 (CARDS description); careers-industry/assets/css/blocks.css (no flex-wrap rule for .wp-block-columns).
- `grid`, **dead-code, open** (`patterns-grid-minw-unused`, found batch 7 (theme styles, data, templates and patterns)): `grid()` takes a `minw` argument it never reads, so the callers' `minw='200px'` and `minw='240px'` do nothing.

  It looks like a leftover from an earlier grid layout (the comment says "Columns share the width evenly"). Changing the value has no effect on `facts.php`, `tiers.php` or `page-landing.php`.

  Evidence: tools/patterns.py:59-64: def grid(inner, minw=None, align='wide', extra_class=None) never uses minw. Callers pass minw='200px' (FACTS, :134) and minw='240px' (TIERS, :148).
- `tier`, **text-mismatch, open** (`patterns-tiers-level-names`, found batch 7 (theme styles, data, templates and patterns)): The Tiers pattern names its levels Friend, Studio partner and Program partner. The careers office's Partnership levels are Supporter, Studio Partner and Program Partner.

  A page that keeps the stand-ins names a level that doesn't exist ("Friend") under the eyebrow "Partnership levels". CONTEXT.md also lists 'tier' under Avoid, while the pattern's Title and Keywords are 'Tiers' and 'tiers, pricing, levels, compare'.

  Evidence: tools/patterns.py:148 (tier('Friend',…), 'Studio partner', 'Program partner', 'Everything in Studio') -> careers-industry/patterns/tiers.php:22, 40, 43, 58, 61. CONTEXT.md 'Partnership level': Supporter, Studio Partner or Program Partner. careers-industry-core/inc/accounts/org-public.php:13 CIC_ORG_LEVELS. careers-industry/assets/js/sections/partners.js:10-12.

### tools/prune-sections.js

- `prune`, **comment-mismatch, open** (`prune-touches-let-and-const`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The top comment says only `var` declarations directly in a renderer's body are touched. `prune` actually considers every `VariableDeclaration` there, including `let` and `const`.

  `prune` skips a statement only when `st.type !== 'VariableDeclaration'`, which is true for `var`, `let` and `const` alike. When it rewrites a partly kept declaration, it keeps the original keyword (`st.kind`). Nothing in it checks `st.kind === 'var'`. Today the renderers use `var`, so the outcome is the same. But a renderer that uses `let`/`const` would be pruned even though the comment says it would not be.

  Evidence: tools/prune-sections.js:11 (comment: "Only `var` declarations directly in a renderer's body are touched"), :113 (`if (st.type !== 'VariableDeclaration') continue;`), :120 (`st.kind + ' ' + kept…`).
- `reads`, **dead-code, open** (`prune-reads-property-checks-never-run`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): `reads` checks for a property name after a dot and for an object key, but acorn-walk never visits either, so those two checks never skip anything.

  acorn-walk 8.3.5's base visitor walks a `MemberExpression`'s `property` only when it is computed (`x[k]`), and a `Property`/`MethodDefinition`'s `key` only when it is computed. So in `walk.fullAncestor`, the `Identifier` in `a.x` or in `{ x: 1 }` is never handed to the callback, and the two `return`s meant for them never fire. For a shorthand `{ x }`, acorn stores a copy of the key as the value; the walker visits that copy, `p.key === x` is false, and it counts as a read, which is correct. The outcome matches the top comment ("a property named x is not x"), but it comes from acorn-walk, not from these lines. For the same reason `mentions` doesn't count property names either. Verified by running acorn 8.18.0 and acorn-walk 8.3.5 on `a.x; o={x:1}; q={x}; class C{x(){}}`: only `a`, `o`, `q`, the shorthand value `x` and `C` were visited.

  Evidence: tools/prune-sections.js:62-63; acorn-walk `base.MemberExpression` and `base.Property` (computed-only key/property visits).

## Intended (kept on purpose)

### .github/workflows/e2e-suite.yml

- `jobs.shards`, **dead-code, intended** (`e2e-suite-oldest-never-runs`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The `wp: oldest` branch (Requires at least image, pinned PHP 8.1 WP-CLI) never runs: the only caller passes `wp: newest`.

  Kept on purpose according to both files' comments. Because it never runs, a break in it (for example the pinned `wordpress:cli-php8.1@sha256:…` digest disappearing, or `wordpress:<min>-php8.1-apache` not existing) would go unnoticed until someone calls it.

  Evidence: .github/workflows/e2e-suite.yml:59-63 (the `oldest` branch); :2-3 comment "it can run the oldest too, which nothing asks for now"; .github/workflows/e2e.yml:28-31 is the only `uses: ./.github/workflows/e2e-suite.yml`, with `wp: newest`; e2e.yml:10-11 says the same.

### careers-industry/assets/js/guides.js

- `window.CI_GUIDES.pgDocL`, **question, intended** (`pg-layouts-staleness-unchecked`, found batch 7 (theme styles, data, templates and patterns)): Nothing in CI notices a stale default layout: only `guide-capture.js --validate` runs, and it checks shape only. A wording change makes the matching pages quietly fall back to code drawing (the tx and kids checks), and a CSS-only change that moves blocks keeps the old positions.

  `guide-layout.md` ('Changing the code') describes this as the design, so the note is marked intended.

  Evidence: careers-industry/assets/js/guides.js:816 (tx check), :817-819 (kids check); tools/guide-capture.js:21-36 (--validate checks id, h, frames, src and x/y/w/h only); .github/workflows/ci.yml:74-75 and release.yml:124-126 run only --validate; --check needs a running site and no workflow runs it.

### careers-industry/assets/js/tour.js

- `load`, **question, intended** (`site-tour-no-storage-ends-on-next-page`, found Site tour phase 1 (docs close-out)): When the browser refuses session storage, a tour that moves to another page shows nothing there: no panel and no Resume tour. The phase 1 plan's data shapes say it "pauses on the next" page.

  `save()` keeps the place in `MEM` as well as `sessionStorage`, but `MEM` is gone once `go()` opens the next page, so `load()` there finds nothing and `pickUp()` draws nothing. The server has the `started` step but never a `finished` or `exited` one for that tour. The tour's progress log records this as a Ruling ("nothing can be remembered without storage"), rewording the plan's "pauses on the next"; the comment on `MEM` in tour.js says the tour runs on this page only.

  Evidence: tour.js `load`, `save`, `go` and `pickUp`; docs/superpowers/plans/2026-12-19-site-tour-phase-1-the-site-tour-for-students.md (Data shapes, Session state); docs/superpowers/specs/2026-12-18-site-tour-progress.md (the session storage Ruling).

## Fixed

### careers-industry-core/assets/relationships-saved.js

- `frame`, **dead-code, fixed** (`saved-jobs-csv-hidden-rule-unused`, found IA phase 2 docs (2026-12-15)): `relationships.css` kept `.cic-rel .cic-rel-sj__csv[hidden] { display: none; }` after 15 December 2026, though nothing hides Export CSV any more: `frame` leaves the button out on New prospects instead. The selector is gone.

  The rule made `hidden` win over WordPress's `.button` display while Export CSV was hidden on the old Not yet Organizations segment. The phone rule `.cic-rel-sj__csv { margin-top: 8px; }` is still used: it spaces Export CSV on Saved, where the bar stacks below 782 px.

  Evidence: careers-industry-core/assets/relationships.css (`.cic-rel-sj__feed[hidden] { display: none; }`) and careers-industry-core/assets/relationships-saved.js#frame (Export CSV drawn only when `S.seg === 'report'`).
- `noneRow`, **question, fixed** (`saved-jobs-prospects-link-no-size-rule`, found IA phase 2 docs (2026-12-15)): The last row's "New prospects" link had no size rule, though the comment over the saved jobs styles says every control in a row is at least 24 px. It now has the class `cic-rel__link`, which the 24 px rule covers, as the button it replaced did.

  Evidence: careers-industry-core/assets/relationships-saved.js#noneRow (`<a class="cic-rel__link" href="' + relEsc(PROSPECTS) + '">New prospects</a>`) and careers-industry-core/assets/relationships.css (`.cic-rel-sj__list .cic-rel__link` in the `min-height: 24px; min-width: 24px` rule).

### careers-industry-core/inc/accounts/admin.php

- `cic_accounts_actions`, **bug, fixed** (`accounts-refusals-shown-as-success`, found batch 3 (Accounts)): Most refused decisions come back as plain text, so the admin_init code in admin-menu.php shows them in a green success notice. Only a refused decision on a request to be Listed comes back as a WP_Error and shows in red.

  Example: approving a partner with no organization chosen makes `cic_acct_decide` return `WP_Error( 'Choose the organization they belong to.' )`. `cic_accounts_actions` turns it into a string, and admin-menu.php flashes it as a success. The function's own docblock says it returns a WP_Error when a decision was refused, which is true only for `list_approve` and `list_decline`, so it is also a comment mismatch.

  Evidence: careers-industry-core/inc/accounts/admin.php:144 (docblock: 'a WP_Error when a decision was refused'), :158, :273, :294, :303, :317 (the error is turned into its message string) vs :285 (the WP_Error is kept); careers-industry-core/inc/admin-menu.php:270-278 (is_wp_error -> cic_flash(false); any other non-empty value -> cic_flash(true)).
- `cic_accounts_actions`, **bug, fixed** (`move-member-keeps-list-request`, found batch 3 (Accounts)): When staff move a Member straight to a different organization, the Member's waiting request to list the old organization is kept, so approving it later emails someone who no longer belongs to it.

  Only the "no organization" branch and `cic_org_remove_member` drop the request ("nobody to tell any more"). `cic_org_link` only writes `cic_org` and the log. `cic_org_list_req_drop`'s docblock says a request for an organization they left is removed "so nobody should be emailed about it on their behalf", and `cic_org_list_decide` emails the request's `by`. Calling `cic_org_list_req_drop( (int) $uid, $was )` in the move branch too (when `$was`) would match the stated rule. The e2e test "a Member who leaves takes their waiting request with them" unlinks rather than moves, so it doesn't catch this.

  Evidence: careers-industry-core/inc/accounts/admin.php:230-238 (`if ( $org && $org !== $was … ) { cic_org_link( $uid, $org ); } elseif ( ! $org && $was ) { …; cic_org_list_req_drop( (int) $uid, $was ); … }`); orgs.php:126-129 (cic_org_link), orgs.php:138-139 (cic_org_remove_member drops it); org-public.php:461-464 (cic_org_list_req_drop docblock), org-public.php:671-684 (cic_org_list_decide emails `by`).
- `cic_accounts_one`, **bug, fixed** (`account-activity-mixes-org-log-rows`, found batch 3 (Accounts)): An account's Activity section picks log rows by subject_id, but several actions log an Organization's post ID as subject_id. So an account whose user ID equals an organization's post ID shows that organization's log lines, and cic_log_table labels them with that account.

  User IDs and post IDs are separate sequences, so small numbers collide routinely. On Reports › Activity log the same rows show the colliding account's name, or "Deleted account", in the Account column.

  Evidence: careers-industry-core/inc/accounts/admin.php:844 (WHERE subject_id = %d), :845-846 (cic_log_table reads subject_id as a user); careers-industry-core/inc/accounts/org-public.php:582, :631, :670, :726; careers-industry-core/inc/accounts/orgs.php:354; careers-industry-core/inc/accounts/org-move.php:270 (cic_log with $oid or $id as subject_id).

  Fixed: the query now also has `AND cic_log_acct_sql()` (careers-industry-core/inc/accounts/admin.php:844), which leaves out the actions in CIC_LOG_ORG_ACTIONS, the ones logged with an Organization's ID (careers-industry-core/inc/accounts/core.php:334-340).

### careers-industry-core/inc/accounts/alumni.php

- `cic_alumni_public`, **bug, fixed** (`alumni-first-save-not-busted`, found batch 3 (Accounts)): When a public alum saves a detail for the first time, the Alumni page doesn't refresh. The cache hook joins only `updated_user_meta`, and WordPress runs `added_user_meta` for a new value, so the card can lag by up to 12 hours.

  An alum who joined with email and password gets `cic_title`, `cic_alum_program` and `cic_alum_year` rows at sign-up. That account has no `cic_alum_company` row, and usually no `cic_profile` row, until the first save. A converted alum (convert.php) has no `cic_title` or `cic_alum_company` row either. Example: a public alum adds a company for the first time. `update_user_meta( $uid, 'cic_alum_company', … )` creates the row and fires `added_user_meta`, not `updated_user_meta`. The saved site data is kept, so the Alumni page shows the card without the company until the transient expires or something else clears it. Joining `added_user_meta` too, as the `cic_org` hook does, would fix it.

  Evidence: careers-industry-core/inc/accounts/alumni.php:198-207 (only `updated_user_meta`, for `cic_public`, `cic_profile`, `cic_title`, `cic_alum_company`, `cic_alum_program`, `cic_alum_year`); the `cic_org` hook at 209-220 joins both actions. careers-industry-core/inc/accounts/rest.php:458-479 (`/me/profile` saves them with `update_user_meta` and no `cic_bust_site_data`). careers-industry-core/inc/site-data.php:139-145 saves `cic_site_data` for 12 hours. external.php:405-416 (rows at sign-up).

### careers-industry-core/inc/accounts/convert.php

- `cic_pemail_request`, **bug, fixed** (`pemail-capped-send-silent`, found batch 3 (Accounts)): When the daily send cap for the address is reached, no confirmation email is sent and the old link is deleted, but nothing tells the student: the profile save answers OK, the toast says "We emailed a link to …", and the hint says "use the link we emailed to it".

  A student who changes their address a fourth time in a day (or anyone once 300 were sent site-wide) is left with an unconfirmed address and no link, and is told one was emailed.

  Evidence: careers-industry-core/inc/accounts/convert.php:313-317 (sets cic_pemail_ok '', then on `! cic_send_cap( $email, 'pemail', 3, 300 )` deletes cic_link_pemail and returns); rest.php:541-545 returns `cic_ok( $uid )` regardless; careers-industry/assets/js/account.js:842-843 (hint 'Not confirmed yet: use the link we emailed to it' and toast ' We emailed a link to ' + address).

### careers-industry-core/inc/accounts/core.php

- `cic_acct_retention`, **bug, fixed** (`declined-retention-checks-only-200`, found batch 3 (Accounts)): The clean-up loads at most 200 declined accounts of any age a day, in WordPress's default order (by sign-in name), then deletes those over 90 days old. While 200 or more declined accounts sort ahead, older ones further down that order are kept well past 90 days, although the privacy notice says declined requests are kept 90 days.

  `get_users( [ 'role' => 'ci_pending', 'meta_key' => 'cic_status', 'meta_value' => 'declined', 'fields' => 'ID', 'number' => 200 ] )` has no `orderby` and no date condition, so the default `login` order applies, and the age check `$at && $at < time() - 90 * DAY_IN_SECONDS` runs afterwards in PHP. The same 200 accounts (some still recent) can fill each daily run while newly declined accounts with early-sorting logins keep joining them. Filtering on `cic_declined_at` in the query (a NUMERIC meta_compare) would avoid it. It only matters with more than 200 declined accounts waiting.

  Evidence: careers-industry-core/inc/accounts/core.php:536-544 (the query) and core.php:547-551 (only those whose cic_declined_at is over 90 days old are deleted). The 90 days are promised in careers-industry-core/inc/accounts/policies.php.

### careers-industry-core/inc/accounts/dashboard.php

- `cic_dash_events`, **bug, fixed** (`dash-events-limit-before-test-filter`, found batch 3 (Accounts)): The query keeps the first 12 rows before it filters out the test Event. When the test Event has sign-ups but is switched off, the dashboard shows 11 Events even when more are coming.

  Evidence: careers-industry-core/inc/accounts/dashboard.php:173 (`… ORDER BY event_ts ASC LIMIT 12`), 175-177 (the test Event is dropped afterwards). The WordPress Dashboard card's "N upcoming events" (careers-industry-core/inc/admin-menu.php:314, 321, `cic_dashboard_page`) counts the same list.
- `cic_dash_events`, **comment-mismatch, fixed** (`dash-events-lists-all-cancelled`, found batch 3 (Accounts)): The docblock says "Upcoming events that have sign-ups", but an Event whose sign-ups were all cancelled is still listed, with 0 confirmed and 0 waiting, in the upcoming sign-ups on an Administrator's account page (GET ci/v1/me/admin).

  Evidence: careers-industry-core/inc/accounts/dashboard.php:169 (docblock), 177 (no `status` filter in `WHERE`; only the `SUM`s look at status). careers-industry-core/inc/accounts/signups.php:400-406 (cancelling updates the row to `cancelled` instead of deleting it).

  Fixed: in account dashboard phase 2 (2026-12-17) the query keeps only `status IN ('confirmed','waitlist')` rows before it groups, so an Event whose sign-ups were all cancelled is left out and doesn't take one of the 12; the docblock now says so (dashboard.php#cic_dash_events). dev/checks.php checks the condition, and tests/e2e/specs/61-account-tabs.spec.js checks the Event leaves Event sign-ups.
- `cic_dash_queue`, **bug, fixed** (`dash-queue-trim-splits-middle-dot`, found batch 3 (Accounts)): `trim( … , ' ·' )` treats its character list as bytes, so it trims the middle dot's two UTF-8 bytes one by one. A company name that begins with a character whose first byte is 0xC2 (such as ©, ®, °, «, or a non-breaking space) loses that byte, and the detail becomes invalid UTF-8.

  PHP's `trim` reads its character list byte by byte, and `·` is 0xC2 0xB7. With an empty company it works as intended ("alum"). The case is rare, but the broken string can make `wp_json_encode` fail in the `me/admin` answer, or show as a replacement character on the WordPress Dashboard.

  Evidence: careers-industry-core/inc/accounts/dashboard.php:40 (`'detail' => trim( ( $r['company'] ?? '' ) . ' · alum', ' ·' )`).
- `cic_dash_role_label`, **text-mismatch, fixed** (`dash-role-labels-lowercase-partner`, found batch 3 (Accounts)): The queue labels say "Employer partner" and "Community partner" with a lowercase p. `CIC_EXT_ROLES`, the reports' `CIC_KIND_LABELS` and the queue's own "Employer Partner request" capitalize it: "Employer Partner" and "Community Partner".

  Evidence: careers-industry-core/inc/accounts/dashboard.php:15-16 and 38; careers-industry-core/inc/accounts/external.php:17-21 (`CIC_EXT_ROLES`); careers-industry-core/inc/accounts/reports.php:154-155 (`CIC_KIND_LABELS`).

  Fixed: in account dashboard phase 2 (2026-12-17) the labels became "Employer Partner" and "Community Partner" (dashboard.php#cic_dash_role_label). dev/checks.php checks both, and tests/e2e/specs/61-account-tabs.spec.js checks a waiting Employer Partner's row. account.js's own `KIND_LABEL` still says "Employer partner"; it is not part of this note.

### careers-industry-core/inc/accounts/external.php

- `cic_ext_create`, **security, fixed** (`join-already-have-email-not-send-capped`, found batch 3 (Accounts)): The Join route's "You already have an account" email has no per-address cap from `cic_send_cap`, unlike the resend and forgot-password emails. So the Join form can send it to an existing account's address 8 times an hour from each connection.

  The only limits are `cic_bot_check( $q, 'join', 8 )`, per client address, and Turnstile once its secret key is set. `/auth/resend` and `/auth/forgot` both also call `cic_send_cap` (3 a day per address, 150 a day across the site) before they send to a typed address. This email is also sent at once, not queued.

  Evidence: careers-industry-core/inc/accounts/external.php:867, 931-941 (join sends signin_already_have with no send cap); external.php:980 and 1329 (resend and forgot use cic_send_cap); careers-industry-core/inc/helpers.php:118-130.
- `cic_link_use`, **bug, fixed** (`reset-link-use-result-ignored`, found batch 3 (Accounts)): `/auth/reset` ignores the result of the `cic_link_use` call that uses the link up. Two requests sent at the same moment with one reset link can both pass the earlier check and both set a password, so the link isn't strictly once-only.

  The route first checks with `cic_link_use( …, false )`, then checks the password, then calls `cic_link_use( $uid, $purpose, $t )` and calls `wp_set_password` whatever that returned. No lock covers the two calls.

  Evidence: careers-industry-core/inc/accounts/external.php:1369 (check without using it up), 1376 (use it up, result ignored), 1377 (wp_set_password).
- `cic_lock_hit`, **security, fixed** (`signed-in-password-check-not-limited`, found batch 3 (Accounts)): The current-password check on `/me/password` and on `/me/2fa` (step start) has no rate limit and doesn't count toward the lockout, so a signed-in session can try passwords without limit.

  Only `/auth/signin` and `/auth/verify` call `cic_lock_hit`. The two signed-in routes compare `current` with `wp_check_password` and answer 400 on a mismatch, with no count, no `cic_rate_ok` and no lock. Starting a switch to email codes also sends a code every time the password is right, with no per-account limit.

  Evidence: careers-industry-core/inc/accounts/external.php:1401-1403 (/me/password), 1446-1448 and 1459 (/me/2fa); cic_lock_hit is called only at 1030 and 1128.

### careers-industry-core/inc/accounts/files.php

- `cic_private_dir_outside_web`, **bug, fixed** (`private-dir-outside-web-uses-abspath`, found batch 3 (Accounts)): "Outside the web root" is decided by comparing with WordPress's folder (`ABSPATH`), so on a site where WordPress is installed in a subfolder of the web root, the default `cic-private` beside WordPress is reported as outside the web root while it is still inside it.

  The Settings screen (`cic_accounts_settings`) prints "Outside the web root: …" when this returns true. The second candidate in `cic_private_dir` is `dirname( ABSPATH ) . '/cic-private'`, which is the web root itself when WordPress lives in, say, `public_html/wp/`. The `.htaccess` still protects it on Apache.

  Evidence: careers-industry-core/inc/accounts/files.php:51, 90; careers-industry-core/inc/accounts/admin.php:879.

### careers-industry-core/inc/accounts/invites.php

- `cic_invite_allows`, **bug, fixed** (`invite-allows-double-escaped`, found batch 3 (Accounts)): The messages pass the invited address and the organization's name through `esc_html`, but the Join page puts field errors in with `textContent`, so an `&` (or `<`, `'`) shows as an entity such as `&amp;`.

  Evidence: careers-industry-core/inc/accounts/invites.php:48 and :53 (`esc_html( $inv->email )`, `esc_html( $o['name'] )`); external.php:925-927 puts it in the `email` field; careers-industry/assets/js/account.js:55 (`showBad` sets `.textContent = fields[k]`).
- `cic_invite_send`, **bug, fixed** (`invite-student-not-deduplicated`, found batch 3 (Accounts)): The same-day duplicate check only looks at invitations with status `sent`, but student invitations are saved with status `student`, so the same student (whose address has no account yet) can be invited and emailed any number of times a day, up to the sender's 25.

  Every other kind of invitation gets "Someone already invited that person today."; a student invitation never does.

  Evidence: careers-industry-core/inc/accounts/invites.php:260 (`... WHERE email = %s AND status = 'sent' AND created > %s`) and invites.php:275 (`'status' => $role === 'student' ? 'student' : 'sent'`); invites.php:297-298 sends `invite_student` with `cic_email` at once.

### careers-industry-core/inc/accounts/orgs.php

- `cic_clean_domains`, **bug, fixed** (`org-domains-trim-after-prefix`, found batch 3 (Accounts)): A domain typed after a comma and a space, or in capitals, keeps its `https://`, `www.` or `@`, because the spaces are trimmed and the letters lowercased only after the start is looked for. So `acme.com, https://beta.com` drops beta.com, `acme.com, www.beta.com` saves `www.beta.com` (no address at beta.com matches it), and `HTTPS://beta.com` is dropped.

  Checked with PHP: ` https://beta.com` gives `https:` (dropped), ` @delta.com` stays `@delta.com` (dropped), ` www.gamma.com` gives `www.gamma.com` (kept), `HTTPS://Zeta.com` gives `https:` (dropped). The box's own placeholder is `example.com, example.org`, with a space after the comma. Trimming and lowercasing each item before the `preg_replace` would fix it. Domains decide sign-up matching (`cic_org_for_email`) and who may be invited, so a saved `www.` domain fails without a word.

  Evidence: careers-industry-core/inc/accounts/orgs.php:76 (the case-sensitive `preg_replace` with `^…` runs inside `trim` and `strtolower`); orgs.php:225 (the save splits the field at `,` only, so each item after the first starts with a space).
- `cic_emp_decide`, **bug, fixed** (`emp-decide-no-lock`, found batch 3 (Accounts)): `cic_emp_decide` reads and writes the request without a lock, so two Approve presses that arrive together (a double click) both see `pending`; with "Create new" they make two organizations, and either way the alum gets two emails.

  Evidence: careers-industry-core/inc/accounts/orgs.php:572-591: status read at 572, `cic_org_create` at 578, status written at 591, no `cic_lock`. Compare `cic_org_list_decide` (careers-industry-core/inc/accounts/org-public.php:648-650), which takes a lock for the same kind of decision.
- `cic_emp_req`, **bug, fixed** (`work-email-link-confirms-on-open`, found batch 3 (Accounts)): The work-email confirmation link (`?cic_empmail=`, the `template_redirect` handler in orgs.php) confirms the request and uses up the one-time link as soon as it is opened. A company mail scanner that opens links confirms the request, and the alum then gets 'link expired' when they click.

  The handler is an anonymous function, so this note sits on `cic_emp_req`, which it reads. Work addresses are the ones most likely to sit behind a link-scanning mail filter.

  Evidence: careers-industry-core/inc/accounts/orgs.php:497-527 (acts on any GET; `cic_link_use` at 507 consumes the token); careers-industry-core/inc/accounts/convert.php:352-353 guards the personal-email link against exactly this ('opening the link only asks; confirming takes the button, so a mail scanner can't confirm on its own'); careers-industry-core/inc/helpers.php:270-272 (`cic_is_post`: 'the signed-link pages only act on a button press, never on opening the link').
- `cic_org_save_public_fields`, **bug, fixed** (`org-listed-tick-ignores-decide-result`, found batch 3 (Accounts)): When ticking Listed approves a waiting request, what `cic_org_list_decide` hands back is ignored. If it fails (its lock is busy, 503, or the request went in the meantime), the organization isn't Listed, the box comes back unticked, and staff aren't told why.

  Evidence: careers-industry-core/inc/accounts/orgs.php:334-335 calls `cic_org_list_decide( $id, true )` without looking at the result; careers-industry-core/inc/accounts/org-public.php:648-656 returns a `WP_Error` when `cic_lock( 'org_list_<id>', 5 )` fails ('Lots of requests right now…') or no request is left. The branch above (orgs.php:332-333) flashes a warning; this one doesn't.

### careers-industry-core/inc/accounts/perms.php

- `cic_accounts_perms`, **bug, fixed** (`perm-overrides-list-capped-200`, found batch 3 (Accounts)): "People with their own permissions" can leave people out: it reads only 200 accounts that have the key cic_perm_over, and the key is saved even when a person has no overrides.

  Every account whose Permissions section was ever saved keeps the key, even with nothing set. Once more than 200 accounts have it, the query returns 200 of them (ordered by login) and the filter can drop the ones with real overrides from the list on Settings › Permissions. Deleting the key when `$o` is empty, or querying for a non-empty value, would avoid it.

  Evidence: careers-industry-core/inc/accounts/perms.php:197 `update_user_meta( $uid, 'cic_perm_over', $o )` runs on every per-person save, also when `$o` is empty; perms.php:234-241 `get_users( [ 'meta_key' => 'cic_perm_over', 'meta_compare' => 'EXISTS', 'number' => 200 ] )` then filters out empty ones.

### careers-industry-core/inc/accounts/policies.php

- `cic_policy_privacy_html`, **text-mismatch, fixed** (`privacy-notice-omits-posthog`, found PostHog analytics phase 1 docs close-out): The privacy notice's "Services we use" and "Cookies" parts don't mention PostHog, which the site loads on front-end pages, with its cookie, once a Project API key is saved in Settings › Analytics.

  Services we use names the university's hosting and mail, Cloudflare Turnstile and Google Fonts; Cookies says the site's cookies keep you signed in and remember settings. With a key saved, `careers-industry/inc/setup.php` loads `analytics.js`, which starts PostHog with `persistence: 'cookie'`. The analytics design (docs/superpowers/specs/2026-12-11-posthog-analytics-design.md, Decision 14) adds the PostHog wording in phase 3, and analytics stays off until the owner saves a key, so the notice is only untrue if a key is saved before then.

  Evidence: careers-industry-core/inc/accounts/policies.php#cic_policy_privacy_html ("cic_policy_h( 'Services we use' )", "The site uses cookies to keep you signed in and to remember settings such as dark mode.") against careers-industry-core/inc/analytics.php#cic_analytics_front_config and careers-industry/assets/js/analytics.js ("persistence: 'cookie'").
- `cic_record_agreement`, **question, fixed** (`acting-admin-can-agree-to-policies`, found batch 3 (Accounts)): An Administrator acting on someone's behalf can agree to the privacy notice and terms for them, through `/me/agree` or the `agree` box on `/me/onboard`. `actas.php` blocks agreeing to the student information terms (`/ci/v1/directory/terms`) and changing sharing (`/me/share`) while acting, but not these two routes.

  The log does show who did it. But a person's agreement to the policies is a consent much like the student information terms, which this rule says only the person may give. Is it meant to be allowed?

  Evidence: careers-industry-core/inc/accounts/actas.php:108 (the blocked list: me/password, me/2fa, me/delete, me/share, directory/terms). rest.php:430-443 (/me/agree) and 418-420 (/me/onboard) call cic_record_agreement. cic_log in core.php:337-340 then records the Administrator as the actor.

  Fixed (audit finding 10, 2026-12-13): actas.php's blocked list now also refuses `/ci/v1/me/public` and `/ci/v1/me/agree`, and `/me/onboard` ignores `agree` while an Administrator is acting.

### careers-industry-core/inc/accounts/rest.php

- `cic_bad`, **bug, fixed** (`profile-save-partial-before-400`, found batch 3 (Accounts)): The `POST /ci/v1/me/profile` route saves some fields as soon as each passes its own check: the title, an alum's company, program and year, and a student's major and graduation year. Only after that does it return `cic_bad( 'Check the highlighted fields.' )` for a mistake in another field. So a 400 answer can follow a partial save.

  Example: a student sends a new major and a portfolio link without `https://`. The answer is 400 "Use a full link starting with https://", but `cic_major` has already changed. The note is attached to `cic_bad` because the route is an anonymous function, not a unit. `/me/onboard` checks every field before writing, so it doesn't have this problem.

  Evidence: careers-industry-core/inc/accounts/rest.php:457-472 (title, company, program and year written with update_user_meta), 515-536 (major, major_other and grad_year written), then 537-539 (`if ( $errs ) return cic_bad(...)`), while `cic_profile` is saved only at 540.

### careers-industry-core/inc/accounts/seniors.php

- `cic_seniors_daily`, **bug, fixed** (`senior-mailed-mark-set-when-not-queued`, found batch 3 (Accounts)): The month's mark `cic_senior_mailed` is saved whether or not the email was queued. If the queue insert fails, that senior gets no automatic reminder that month.

  `cic_email_queue` returns `cic_mailq_add`'s result, which is false when `$wpdb->insert` fails. The email id is always defined, because seniors.php defines it, so a failed insert is the only way this happens.

  Evidence: careers-industry-core/inc/accounts/seniors.php:60-68 (the result of cic_email_queue( 'alumni_add_personal_email', … ) is ignored, and update_user_meta( $u->ID, 'cic_senior_mailed', $month ) runs next); emails.php:161-166; core.php:442; seniors.php:28.

### careers-industry-core/inc/accounts/signups.php

- `cic_signup_add_locked`, **bug, fixed** (`signup-rejoin-keeps-old-place-in-line`, found batch 3 (Accounts)): Signing up again reuses the person's cancelled row with its old `id`, and the waitlist is ordered by `id`, so someone who cancelled and signs up again goes ahead of everyone who joined the waitlist after their first sign-up, while their email gives a place at the back.

  The unique key `one_per_user` forces reuse of the row, but the code resets `created` and keeps `id`. Example: A signs up (id 5) and cancels; B and C join the waitlist (ids 9, 10); A signs up again while full. A is told "number 3", but the account page says 1 and `cic_signup_promote` moves A up first. Ordering by `created` (or giving the row a new id) would match the email.

  Evidence: careers-industry-core/inc/accounts/signups.php:348-356 (update of the existing row by its id), 364 (position = waitlist count + 1), 451 (promote: ORDER BY id ASC), 232 (account page place: waitlisted rows with smaller id), 720 (staff list: ORDER BY status, id); core.php:74 (one_per_user).

### careers-industry-core/inc/accounts/site-tour.php

- `cic_site_tour_expo_open`, **question, fixed** (`site-tour-expo-stop-ignores-registration-close`, found Site tour phase 2 (docs close-out)): The Employer Partner's Expo stop stays until the Expo is over, even after Table Registration has closed, while its words say "register your organization's table here" and the comment on `cic_site_tour_stops` calls it "whether the Expo is open to register for".

  `cic_site_tour_expo_open()` checks only that the current Expo is `published`, not over (`cic_expo_is_over()`), and that the Expo page is published; it never reads the registration deadline (`cic_expo_close_ts()`). Between the deadline and the Expo's end, an Employer Partner's tour still sends them to Table registration. The phase 2 plan's Ruling 3 defines the stop's condition as published and not ended, so the code follows the plan; the comment and the stop's sentence say more than that. A comment in `62-site-tour.spec.js` also says "only while an Expo is open to register for".

  Evidence: site-tour.php `cic_site_tour_expo_open` and the docblock of `cic_site_tour_stops`; tour.js `STOPS.employer.expo` (`Site tour|Employer partner › 6 › Text`); expos.php `cic_expo_close_ts`; docs/superpowers/plans/2026-12-19-site-tour-phase-2-tours-for-faculty-partners-and-alumni.md, Ruling 3.

### careers-industry-core/inc/accounts/submissions.php

- `cic_sub_decide`, **bug, fixed** (`job-decline-ignores-status`, found batch 3 (Accounts)): Any job that isn't pending can still be declined: a withdrawn, declined or closed job becomes `declined` and its sender is emailed "We weren't able to post" again, and declining a live job closes it with no email while staff's screen still says the person was emailed.

  The guard is `status !== 'pending' && ! ( $job && ! $approve )`, so every decline of a job passes it, and staff's edits are saved too. The new status is then `closed` for a stored-`live` job and `declined` for any other, and the email goes out unless the status is `closed`. Needs review lists only pending jobs (`cic_pending_subs`), and the jobs list offers only Close (`sub_close`, which doesn't call this), so this happens when staff press Decline on a queue page opened before the submitter withdrew the job or before another Administrator approved or declined it. `cic_accounts_actions` shows "Done. The person who submitted it has been emailed." whenever this returns `true`.

  Evidence: careers-industry-core/inc/accounts/submissions.php:612, 630, 639-641, 652; careers-industry-core/inc/accounts/admin.php:294, 401, 956.
- `cic_sub_decide`, **bug, fixed** (`job-note-loses-line-breaks-on-decision`, found batch 3 (Accounts)): A job's note loses its line breaks when staff decide it from Needs review. The queue always sends the note's textarea as e_note, and cic_sub_decide saves every edited field with sanitize_text_field, which removes the line breaks that sanitize_textarea_field kept.

  `cic_job_fields` cleans the submitter's note with `sanitize_textarea_field` (keeps line breaks), and `cic_accounts_actions` cleans the `e_note` edit with `sanitize_textarea_field` too, but `cic_sub_decide` runs every edited field, the note included, through `sanitize_text_field` before saving. It happens on approve and decline alike, even when staff didn't touch the note, because the field is always in the form.

  Evidence: careers-industry-core/inc/accounts/admin.php:510-511 (e_note textarea), :288-291 (sanitize_textarea_field, passed on as edits['note']); careers-industry-core/inc/accounts/submissions.php:624-628 (sanitize_text_field on every edit); careers-industry-core/inc/accounts/submissions.php:241 (the note was saved with sanitize_textarea_field at submission).
- `cic_subs_for`, **bug, fixed** (`former-member-sees-org-submissions`, found batch 3 (Accounts)): A former Member's account page still lists the jobs and proposals they sent for their old organization, with Close or Withdraw buttons, but `cic_sub_owner_ok` refuses them and the routes answer "That job wasn't found."

  `cic_subs_for` matches `cic_by` = the person whatever the record's `cic_org`, while `cic_sub_owner_ok` lets only current Members manage a record whose organization still exists. `cic_me_data` asks for the jobs whenever the person may still submit jobs or now belongs to an organization (another one included), and for proposals whenever they have `cic_propose`. `account.js` shows Close/Withdraw for any `live` or `pending` job and any `pending` proposal. The file's header says partners' submissions belong to their organization and stay when someone leaves.

  Evidence: careers-industry-core/inc/accounts/submissions.php:143-158, 63-66, 406-407, 501-502; careers-industry-core/inc/accounts/rest.php:174-175; careers-industry/assets/js/account.js:1230, 1257.

### careers-industry-core/inc/admin-help.php

- `cic_help_tabs`, **text-mismatch, fixed** (`help-dashboard-tab-names-health`, found batch 4 (rest of the plugin)): Home's Help tab calls the health table "Health", but Home heads it "Is everything working?", and its list of what Needs attention counts leaves out the Portfolio reviews and Illinois Design Expo cards.

  Staff looking for a "Health" section won't find one by that name.

  Evidence: careers-industry-core/inc/admin-help.php:15 (the Home part) against careers-industry-core/inc/admin-menu.php:666 (the heading) and admin-menu.php:518-540 (the cards, two of them conditional).

  Fixed: in the admin redesign's step 4 (2026-12-15) Home's help names each part by its heading (Needs attention, Coming up, My tasks, Is everything working?) and lists every card, the two that show only while there are any among them (admin-help.php:15).
- `cic_help_tabs`, **text-mismatch, fixed** (`help-one-person-says-all-accounts`, found admin redesign step 1 (2026-12-14)): The People help's "One person" tab says to open someone from "All accounts", but that tab is now called Accounts.

  In the admin redesign's step 1 the People tab and its menu item were renamed Accounts; the help kept the old name.

  Evidence: careers-industry-core/inc/admin-help.php:19 ("Open someone from <b>All accounts</b>") against careers-industry-core/inc/admin-menu.php:90 (`add_submenu_page( 'cic-accounts', 'Accounts', 'Accounts', …`).

  Fixed: on 15 December 2026 the tab was named All accounts again (the menu became Accounts, with All accounts as its first item), so the help's words match the screen.
- `cic_help_tabs`, **text-mismatch, fixed** (`help-settings-tab-misses-tabs`, found batch 4 (rest of the plugin)): The Settings Help tab says it lists Settings "one tab each" but leaves out Relationships, Analytics, Expertise Areas, Session Survey and Personal data.

  The sentence lists accounts and sign-in, Permissions, advising, inquiries, email, the job feed and the guides' layouts.

  Evidence: careers-industry-core/inc/admin-help.php#cic_help_tabs ("Everything that changes how the site works, one tab each") against the tabs in careers-industry-core/inc/admin-menu.php#cic_settings_hub.

  Fixed: in the admin redesign's step 1 (2026-12-14) the Settings help (admin-help.php:48) names each tab that Settings now has, with Administration for Administrators and permissions. The tabs it used to leave out moved to Organizations, Advising, Inquiries and Events. On 15 December 2026 (IA phase 2) the job board feed moved to Jobs › Settings: the help no longer lists "the job feed" among Settings' tabs, and names Jobs › Settings among the features' own settings.

### careers-industry-core/inc/admin-menu.php

- `cic_content_page`, **text-mismatch, fixed** (`site-content-card-says-header-footer`, found batch 5 (theme PHP)): Site Content's card that links to the theme's `ci-footer` screen is titled "Header & footer" and says "Header buttons, the footer, the page-not-found page and the site’s messages", but that screen is "Site messages" and edits only the page-not-found page and the messages; the header and footer are edited in the Site Editor.

  Evidence: careers-industry-core/inc/admin-menu.php:638 (the card); careers-industry/inc/site-text.php:245 (menu title "Site messages"), :300 (`<h1>Site messages</h1>`), :306 ("The header and footer are edited in the Site Editor"). Home's Edit the site row (admin-menu.php:585) already calls the same link "Site messages".

  Fixed: in the admin redesign's step 4 (2026-12-15) Edit the site moved onto Site Content, where its "Header & footer" link opens the Site Editor, so the two links of that name would have gone to different places on one page. The card is now "Site messages": "The page-not-found page and the short messages the site shows. The header and footer are edited in the Site Editor." (admin-menu.php#cic_content_page, line 11).
- `cic_dashboard_page`, **text-mismatch, fixed** (`dashboard-settings-line-misses-tabs`, found batch 4 (rest of the plugin)): The Dashboard's "Where things are" Settings line lists only six Settings tabs, leaving out Relationships, Analytics, Expertise Areas, Session Survey, Personal data and Guides.

  The line predates the Relationships, Analytics, Portfolio review and privacy tabs.

  Evidence: careers-industry-core/inc/admin-menu.php#cic_dashboard_page ("Accounts, permissions, advising hours, inquiries, email, job board feed.") against the tabs in careers-industry-core/inc/admin-menu.php#cic_settings_hub ('relationships', 'analytics', 'review-areas', 'review-survey', 'data', and 'guides' when the theme defines ci_guide_settings_form).

  Fixed: in the admin redesign's step 1 (2026-12-14) Home's map names every Settings tab that is always there (admin-menu.php:631, "Accounts, team and access, email, job board feed, analytics, personal data."). Guides, which appears only with the theme, is left out. The other tabs moved to the menus of their features, and the map lists those menus. In step 4 (2026-12-15) the map itself went: the menu shows where things are.
- `cic_home_attention_cards`, **text-mismatch, fixed** (`dashboard-cards-miscount`, found batch 4 (rest of the plugin)): Two cards on Home miscount: the Expo card says "table registrations to confirm" but also counts requests to withdraw, and the Event sign-ups card says "N upcoming events" where N is at most 12 Events that have sign-up records.

  Staff would read the Expo number as pending Table Registrations only. The sign-ups card's subtitle is neither all upcoming Events nor an uncapped count.

  Evidence: careers-industry-core/inc/admin-menu.php:608 uses $xp['need'], which careers-industry-core/inc/expo/admin.php:2156 sets to pending + withdraw_req. admin-menu.php:595 uses count( $ev ) from cic_dash_events(); careers-industry-core/inc/accounts/dashboard.php:177 groups sign-up rows from 6 hours ago on with LIMIT 12.

  Fixed: in the admin redesign's step 4 (2026-12-15) the cards moved to cic_home_attention. The Event sign-ups card is gone (Home's Coming up shows each Event's people), and the Table Registrations card's line says what its number holds: "To confirm, or asking to withdraw" (admin-menu.php#cic_home_attention).

  In account dashboard phase 1 (2026-12-17) the cards' data moved again, to cic_home_attention_cards, which Home's cic_home_attention draws and the account page's Overview shows as tiles; the Table Registrations line is unchanged (admin-menu.php#cic_home_attention_cards).
- `cic_settings_hub`, **comment-mismatch, fixed** (`admin-menu-header-misses-tabs`, found batch 4 (rest of the plugin)): The file's header comment lists the Settings tabs without Analytics, Expertise Areas, Session Survey and Guides.

  The header's Settings line names accounts & sign-in, permissions, relationships, advising hours, inquiries, email, job board feed and personal data.

  Evidence: the header comment of careers-industry-core/inc/admin-menu.php ("Settings         accounts & sign-in · permissions · relationships") against the tabs in careers-industry-core/inc/admin-menu.php#cic_settings_hub ("'analytics'     => [ 'Analytics', 'cic_analytics_settings_form' ]", "'review-areas'  => [ 'Expertise Areas'", "+ $guides").

  Fixed: in the admin redesign's step 1 (2026-12-14) the header comment was rewritten with one line per menu. Its Settings line names every tab of `cic_settings_tabs`: Accounts, Administration, Email, Job board feed, Analytics, Personal data and Guides. Expertise Areas and Session Survey moved to Events, under Portfolio reviews, and Relationships, advising and inquiries settings moved to their own menus, which the header lists too. On 15 December 2026 (IA phase 2) the job board feed left Settings for Jobs › Settings, and the header's Settings line dropped it: it names Accounts, Administration, Emails, Analytics, Personal data and Guides, as `cic_settings_tabs` has them.

### careers-industry-core/inc/advising.php

- `cic_adv_admin_page`, **bug, fixed** (`adv-confirm-note-never-sent`, found batch 4 (rest of the plugin)): The requests list shows an "Optional note to them" box beside Confirm + send invite. A note given when confirming is saved to `ci_reply` but never sent: the confirmed emails have no {reply} placeholder, and cic_adv_mail_confirmed passes none.

  Decline and Cancel do send the note (cic_adv_mail_declined and cic_adv_mail_cancelled use `cic_email_note( $r['reply'] )`).

  Evidence: advising.php:1780-1783 (one form with the reply box and the Confirm/Decline buttons); :1613 passes reply to cic_adv_set_status; :680-682 saves ci_reply; :989 the adv_confirmed_student body has no {reply}; :1062-1073 cic_adv_mail_confirmed's vars are mail_vars + join + cancel_url only.
- `cic_adv_page`, **security, fixed** (`adv-link-pages-not-no-store`, found batch 4 (rest of the plugin)): The email-link pages show the person's name, email and notes, usually to someone who isn't signed in. But cic_adv_page sends only nocache_headers(), not cic_no_store(), whose own comment says older supported WordPress (6.6) sends no-store and private only to signed-in users.

  Evidence: advising.php:1512 nocache_headers(); :1468, :1474, :1481, :1487, :1504 pass cic_adv_details_html( $r ); helpers.php:56-67 cic_no_store and its docblock.
- `cic_adv_sample_details`, **bug, fixed** (`adv-email-preview-time-in-utc`, found batch 4 (rest of the plugin)): The email previews' details table is built from `strtotime( 'next tuesday 9:00' )`, which WordPress reads in UTC. So the preview's When row shows about 3 or 4 am Central, while the sample {when} text says 9 am. cic_mtg_sample_details does the same.

  WordPress sets PHP's default time zone to UTC (wp-settings.php), and cic_adv_when formats in the advising zone (America/Chicago by default). This affects only the preview: real emails use the request's real start.

  Evidence: advising.php:876 and :1285 `strtotime( 'next tuesday 9:00', time() )`; :507-510 cic_adv_when uses cic_adv_tz(); the sample 'when' => 'Tuesday, December 1, 9 am–9:30 am (Central)' at :928 and elsewhere.
- `cic_adv_set_status_locked`, **bug, fixed** (`adv-confirm-after-release-double-books`, found batch 4 (rest of the plugin)): A pending request that is past its release, but that cic_adv_expire_pending has not yet marked expired, can still be confirmed, even though its time may already have been given to another student.

  `cic_adv_set_status_locked` allows `confirmed` from any `pending` request and never asks `cic_adv_past_release`. But `cic_adv_holds` stops counting a pending request as soon as it is past its release, so `cic_adv_slots` can offer that time as open again. That happens when the request was released by the expiry hours (48 to start with) and its start is still past the lead time. Another student can then book it. Only `cic_adv_expire_pending` changes the status to `expired`. It runs from the `cic_cron_advising` job every 5 minutes (WordPress cron, which runs only when someone visits) and when staff open an Advising screen (through `cic_adv_expire_pending_throttled`, at most once a minute). The Confirm link from the email (the `template_redirect` handler) doesn't run it first. Neither do the Confirm button on the Requests and open times tab (the `admin_init` handler for `cic_adv_act`) or the Confirm links on a staff member's Advising & inquiries account tab (built by `cic_dash_advising`, which lists every pending request still to come). An adviser who presses Confirm in that gap confirms an appointment whose time may already be held by someone else, giving two overlapping appointments. They can also confirm one that is inside the release hours before its start.

  Evidence: advising.php: in `cic_adv_set_status_locked`, `'confirmed' => [ 'pending' ]` with no release check. `cic_adv_holds` has `if ( 'pending' === $status && cic_adv_past_release( ... ) ) { continue; }`. Expiry runs only from the `cic_cron_advising` hook (careers-industry-core.php: `cic_adv_fetch( true ); cic_adv_expire_pending();`) and from `cic_adv_admin_page` (`cic_adv_expire_pending_throttled()`). The template_redirect handler checks only `$r['status'] !== 'pending'` and `$r['start'] < time()` before calling `cic_adv_set_status`. accounts/dashboard.php `cic_dash_advising` adds `cic_adv_link( $id, 'confirm' )` for every pending request whose start is still to come.

### careers-industry-core/inc/analytics.php

- `cic_analytics_id`, **question, fixed** (`analytics-id-erasure-not-built`, found PostHog analytics phase 1 docs close-out): CONTEXT.md's Analytics ID says an Erasure or Account Deletion also deletes it from PostHog and an Erasure gives the account a new Analytics ID, but no code does either yet, and `cic_analytics_id`'s comment says the ID is "never changed".

  The deletion from PostHog and the new ID on Erasure are phase 3 of the analytics design (docs/superpowers/specs/2026-12-11-posthog-analytics-design.md). Until then an Erasure leaves the user meta `cic_analytics_id` and PostHog's data as they are. When phase 3 lands, the comment on `cic_analytics_id` needs to change with it.

  Evidence: careers-industry-core/inc/analytics.php#cic_analytics_id ("kept in user meta, never changed") against CONTEXT.md, **Analytics ID** ("an Erasure gives the account a new Analytics ID"); `cic_analytics_id` is the only code that writes `cic_analytics_id`.

### careers-industry-core/inc/coming-soon.php

- `cic_soon_link_ok`, **comment-mismatch, fixed** (`coming-soon-link-ok-comment-review-event-page`, found Coming Soon mode phase 1 docs (2026-12-16)): The comment over `cic_soon_link_ok` says a Reviewer's or Session Survey link opens on a Review Event's page, but the code also opens it on any single Event's page, whether or not that Event has a Review Event.

  The token or signature must still check out, so this lets in no one without a good link; the comment is narrower than the code. The comment inside the function says it right ("an Event's page, or a Review Event's own page").

  Evidence: careers-industry-core/inc/coming-soon.php#cic_soon_link_ok (`is_singular( 'ci_event' ) || ( $rp && … cic_rev_requested() … )`).

### careers-industry-core/inc/emails.php

- `cic_email_edit_page`, **bug, fixed** (`email-editor-placeholder-at-start-goes-to-end`, found batch 4 (rest of the plugin)): Clicking a placeholder while the cursor is at the very start of the text box inserts the placeholder at the end instead.

  The fallback probably exists for a text box that was never clicked, where browsers also report 0. The script can't tell those two cases apart.

  Evidence: careers-industry-core/inc/emails.php:410: `s=ta.selectionStart||ta.value.length` treats a cursor position of 0 as no cursor (`ta.selectionEnd||s` does the same).
- `cic_email_edit_page`, **bug, fixed** (`email-editor-unsaved-notice-without-draft`, found batch 4 (rest of the plugin)): 'These changes aren’t saved yet' shows for `msg=draft` or `msg=sent` even when the draft transient has expired or belongs to another email. The form then shows the saved wording under that notice. A refused save whose draft expired shows this notice instead of its error.

  Evidence: careers-industry-core/inc/emails.php:363 uses the draft only when it exists and matches the id, but :375 decides on the notice from `$msg` and `$err` alone. The draft lives 10 minutes (:258, :269).
- `cic_email_save`, **bug, fixed** (`email-save-strips-percent-encoding`, found batch 4 (rest of the plugin)): Edited wording goes through `sanitize_text_field` and `sanitize_textarea_field`, which remove every `%` followed by two hex digits. A link typed with an encoded character (`%20`, `%40`, `%2F`) changes when it is saved.

  The preview and the test use the same cleaned text, so staff see the broken link only if they look closely. Both cleaners also strip anything that looks like a tag, which is intended.

  Evidence: careers-industry-core/inc/emails.php:246-247 (the admin_init handler) and :194-195 (`cic_email_save`). WordPress's `_sanitize_text_fields` strips `/%[a-f0-9]{2}/i` in a loop.
- `cic_email_settings_page`, **dead-code, fixed** (`site-settings-page-never-called`, found batch 4 (rest of the plugin)): `cic_site_settings_page` is never called: the Settings › Emails tab calls `cic_email_settings_page` directly.

  The comment above it (admin.php:33) says the screen moved to inc/emails.php in 1.20.0. The wrapper was left behind.

  Evidence: careers-industry-core/inc/admin.php:34-36 defines it; a grep of careers-industry, careers-industry-core, dev, tests and tools finds no caller. careers-industry-core/inc/admin-menu.php:483 (cic_settings_tabs) maps the 'email' tab to 'cic_email_settings_page'.

  Fixed: the wrapper was deleted (audit finding 20, 2026-12-13). The note now points at `cic_email_settings_page`, the function the Email tab calls.

### careers-industry-core/inc/events/lifecycle.php

- `cic_event_after_save`, **bug, fixed** (`event-after-save-busy-set-keeps-new-time`, found pilot (Events)): On the quiet `set` path a busy Review Event returns `cic_rev_busy` with no `time` or `place` data, so nothing is put back and the second `cic_event_rev_follow` call may apply the new times, yet the function returns -2 and staff read "The time was not changed".

  In the `set` case, `cic_event_rev_follow` returns whatever `cic_rev_with_event` returns. When the lock is busy, that is a `cic_rev_busy` WP_Error whose data is only `{ status: 503 }`. In `cic_event_after_save`, `$time` and `$place` are then both false, so neither `cic_event_put_time_back` nor the place restore runs, and the Event keeps its new start, end, all day and place. The second `cic_event_rev_follow( $id, $old )` runs the `set` path again and its result is ignored. If the lock is free by then, the row takes the new times too. Either way the function returns -2, and staff read `CIC_EVENT_REV_BUSY` ("The time was not changed…") while the Event's time did change. The page entry describes the behaviour as it is.

  Evidence: careers-industry-core/inc/events/lifecycle.php:127-141; careers-industry-core/inc/events/booking.php:152-178; careers-industry-core/inc/reviews/change.php:50-52.
- `cic_event_cancel`, **bug, fixed** (`event-cancel-review-cancelled-before-signups-close`, found pilot (Events)): The Review Event is cancelled and its people emailed (`cic_rev_change( 'event_cancelled' )`) before the sign-ups' UPDATE runs, so if that UPDATE fails the function says the Event was not cancelled while its Review Event stays cancelled and its people stay told.

  At line 275 the Review Event is cancelled through a Session Change, which sends the reviews code's emails. At line 284 the UPDATE that closes the sign-ups can return false. The function then returns the WP_Error "The sign-ups could not be closed, so the Event was not cancelled" without setting `cic_ev_cancelled` or `cic_ev_cancel_mailed`. The Event is left Published, with a Cancelled Review Event whose people were told it was cancelled, and `cic_ev_cancel_mailed` records none of it, so Restore's check does not see them.

  Evidence: careers-industry-core/inc/events/lifecycle.php:272-290.

### careers-industry-core/inc/expo/admin.php

- `cic_expo_do_item_cancel`, **bug, fixed** (`expo-item-cancel-twice-reports-success`, found batch 2 (Expo)): Cancelling an item that is already cancelled reports success. `$it` is read before the cancel, and `cic_expo_item_cancel` returns early for a cancelled item. The status check after it passes, so staff see "Cancelled …" though nothing happened.

  The emailing clause is not added, because the status was already 'cancelled'.

  Evidence: careers-industry-core/inc/expo/admin.php:1263-1267: cic_expo_item_cancel(...); the re-read status === 'cancelled' returns [ true, 'Cancelled ' ... ]; the emailing text is added only when $it['status'] was published.

### careers-industry-core/inc/expo/day.php

- `cic_expo_day_before_send`, **bug, fixed** (`expo-day-before-claimed-before-queue`, found batch 2 (Expo)): The milestone is claimed before any email is queued and the return value of `cic_email_queue` is ignored, so a failed queue insert, or a run that stops partway, leaves people without the email for good while the log counts them as sent.

  `settings.day_before_sent` is committed before the loop, so the hourly job never retries anyone. The day-before send doesn't use the `$inside` path the survey uses, so the Q5 promise in the claim's comment doesn't hold for this milestone.

  Evidence: careers-industry-core/inc/expo/day.php:500-505 claims day_before_sent through cic_expo_milestone_claim with no $inside; day.php:525-526 calls cic_email_queue and increments $n without checking it. reps.php:123 checks the same call for false. cic_expo_milestone_claim's doc comment (survey.php:262-266) says the claim and the emails it queues are one transaction 'so a milestone is never claimed with its emails unqueued (Q5)', and cic_expo_survey_send passes its emails as $inside (survey.php:446).

### careers-industry-core/inc/expo/myexpo.php

- `cic_expo_promote_locked`, **bug, fixed** (`expo-promote-update-unchecked`, found batch 2 (Expo)): The waitlist row's update to 'place' is not checked: a failed write still counts the place as taken and returns the person, who is then emailed `expo_place_promoted`.

  Evidence: careers-industry-core/inc/expo/myexpo.php:287-290 ($wpdb->update result ignored, then cic_expo_front_bust, $out[] = $who, ++$taken); cic_expo_places_from_choices does the same at myexpo.php:317-322.
- `cic_expo_release_try`, **bug, fixed** (`expo-erase-releases-past-expos`, found batch 2 (Expo)): Erasing a person (with `$force`) releases their choices at every Expo they have choices at, past and cancelled ones included, and promotes and emails the waitlist there with no check of the Expo's status.

  Evidence: careers-industry-core/inc/expo/program.php:450-466 (cic_expo_erase_person calls cic_expo_release_try( $expo_id, $uid, true ) for each Expo with choices); careers-industry-core/inc/expo/myexpo.php:500-534 (no status or date check; promotes via cic_expo_promote_locked and sends expo_place_promoted).
- `cic_expo_unchoose`, **bug, fixed** (`expo-unchoose-no-over-check`, found batch 2 (Expo)): Removing a Program Item from My Expo never checks the Expo's status or date. After the Expo is over or cancelled, a late DELETE to `ci/v1/expo/choose` still removes the choice, which changes the report's counts, and removing a Workshop Place still promotes the next in line and emails them `expo_place_promoted` ("a place opened up").

  `cic_expo_choose` refuses with `cic_expo_over` unless the Expo is published and not over, and so does `cic_expo_attend_cancel`, but `cic_expo_unchoose` has no matching guard. After the day, or once it is cancelled from published, the current Expo is still that one, and `cic_expo_cancel` doesn't cancel its Program Items. `cic_expo_promote_locked` checks only that the item is published and has a capacity, and `cic_expo_place_mail` doesn't check the Expo's state. Only expo-live.js stops it in the browser: `itemButton` returns '' and the My Expo remove link is hidden when `isPast(expo())`.

  Evidence: careers-industry-core/inc/expo/myexpo.php:443-485 (no status or end check before cic_expo_locked), 344-347 (cic_expo_choose's check), 261-293 (cic_expo_promote_locked checks only the item), 544-545 (cic_expo_release_stale guards against exactly this); rest.php:454-476 (DELETE /ci/v1/expo/choose uses cic_expo_current()); rules.php:21-50 (cic_expo_pick_current can return a past or cancelled Expo); day.php:148-178 (cancelling an Expo leaves its Program Items published); day.php cic_expo_report counts 'chosen' and 'place' choices per item.

### careers-industry-core/inc/expo/notify.php

- `cic_expo_page`, **bug, fixed** (`expo-page-fallback-not-published-checked`, found batch 2 (Expo)): The fallback page lookup doesn't check that the page is published, so emails and links can point to a draft or private Expo page.

  WordPress's `get_page_by_path` matches on `post_name` and `post_type` only, so it returns a page of any status. A draft page at that path would be handed out as `{expo_url}`, a Representative's link and the Panel invitation links, and the callers' 'the Expo page isn't published' guards would pass. `cic_expo_my_page_url` falls back to `cic_expo_page_url`, so it inherits this.

  Evidence: careers-industry-core/inc/expo/notify.php:436-437 falls back to get_page_by_path('events/illinois-design-expo') with no post_status check. cic_expo_my_page_url (notify.php:457-458) does check it. Callers treat '' as 'not published' (admin.php:1311, 1324; program.php:1057, 1080).

### careers-industry-core/inc/expo/pitches.php

- `cic_expo_pitch_act`, **bug, fixed** (`expo-pitch-act-status-update-unchecked`, found batch 2 (Expo)): The status update is unchecked: on a failed write the log line and the pitcher's email (e.g. `expo_pitch_approved`) still go out, and an approval's draft item stays with the pitch's `item_id` unset.

  Evidence: careers-industry-core/inc/expo/pitches.php:388 $wpdb->update( cic_expo_tables()['pitches'], $set, ... ) unchecked; pitches.php:389 returns the pitch read again (old status); pitches.php:404-416 log and cic_expo_pitch_mail run for any non-null, non-error result; the discard at 392-403 runs only on error or null.
- `cic_expo_pitch_update`, **bug, fixed** (`expo-pitch-update-write-unchecked`, found batch 2 (Expo)): The `$wpdb->update` result is unchecked: a failed write returns the unchanged pitch as success, logs `expo_pitch_resubmit` and alerts staff.

  Evidence: careers-industry-core/inc/expo/pitches.php:271-286 $wpdb->update( ... ) with no check; pitches.php:287 returns cic_expo_pitch_get; pitches.php:290-293 log and cic_expo_pitch_alert on any non-error. dev/checks.php Q24 (e.g. line 2633) requires update checks for other writes such as cic_expo_save and cic_expo_package_save.

### careers-industry-core/inc/expo/program.php

- `cic_expo_entry_when`, **bug, fixed** (`expo-entry-when-start-has-no-am-pm`, found batch 2 (Expo)): Only the end time gets am/pm. An entry from 11:00 am to 12:00 pm reads "11:00 – 12:00 pm" in the moved emails and the Workshop Place emails.

  When the start and the end fall on different sides of noon, the start reads as if it were in the same half of the day as the end. `cic_expo_place_mail` (myexpo.php) uses this too.

  Evidence: careers-industry-core/inc/expo/program.php:671 (wp_date 'g:i' for the start, 'g:i a' for the end); the expo_program_changed sample in careers-industry-core/inc/expo/notify.php:554 reads 'It was Thursday, April 22, 11:00 – 12:00 pm, Room 101.'
- `cic_expo_invite_apply`, **bug, fixed** (`expo-invite-apply-item-not-reread-under-lock`, found batch 2 (Expo)): Under the lock it reads the Expo and the person again, but not the item. A Panel cancelled between the first check and the lock still takes an accept or a decline, and a decline still alerts staff.

  The 'cancelled' check on `$item` runs before `cic_expo_locked`. Inside the closure, only `cic_expo_get( $expo['id'] )['status']` is checked again. `cic_expo_item_cancel` runs under the same lock, so the gap is between that check and getting the lock.

  Evidence: careers-industry-core/inc/expo/program.php:960-968, 1008-1019.
- `cic_expo_invite_send`, **bug, fixed** (`expo-panel-reminder-queue-failure-not-retried`, found batch 2 (Expo)): If a Panel reminder can't be queued, it still counts as sent and is never retried. The comment says the queue "says nothing back", but `cic_email_queue` returns false when it fails.

  With `$reminder`, `cic_expo_invite_send` calls `cic_email_queue` and returns true without checking the result (comment: 'queued: it says nothing back'). `cic_expo_invite_remind` sets `reminded` back to 0 only when `invite_send` returns false. So if the insert into the mail queue fails, the row stays `reminded = 1` and that invitation never gets its reminder. The comment is also wrong.

  Evidence: careers-industry-core/inc/expo/program.php:1066-1068, 1127-1131; careers-industry-core/inc/emails.php:160-166 (cic_email_queue returns cic_mailq_add's result, false when the insert fails).
- `cic_expo_item_cancel`, **bug, fixed** (`expo-item-cancel-status-update-unchecked`, found batch 2 (Expo)): The update that sets the status to cancelled isn't checked. If it fails, the entry and every choice are still deleted and the cancel emails still go, which leaves a published item with no entry.

  Under the lock, `$wpdb->update(... status => cancelled)` is followed by the two deletes and `return $to`, and the update's result is never read. The caller, `cic_expo_do_item_cancel`, reads the item again and tells staff the Expo is busy. By then the entry, Workshop Places and choices are gone, and people have been emailed that it is cancelled.

  Evidence: careers-industry-core/inc/expo/program.php:757-767, 771-773; careers-industry-core/inc/expo/admin.php:1263-1266.
- `cic_expo_item_save`, **bug, fixed** (`expo-item-save-entry-put-unchecked`, found batch 2 (Expo)): Publishing an item doesn't check what `cic_expo_entry_put` returns. A published item can be left with no Schedule Entry and no error, until the next save tries again.

  Inside the lock, when the item is published and has no entry, `cic_expo_entry_put` is called and the function returns `$id` either way. A failed insert leaves the item published but missing from the Expo Schedule, and staff are told it was saved.

  Evidence: careers-industry-core/inc/expo/program.php:209-223; careers-industry-core/inc/expo/schedule.php:230 (cic_expo_entry_put returns 0 on failure).

### careers-industry-core/inc/expo/registrations.php

- `cic_expo_reg_set_pay`, **bug, fixed** (`expo-reg-set-pay-update-unchecked`, found batch 2 (Expo)): The payment update's result is not checked: a failed write still logs, emails `expo_reg_invoiced` or `expo_reg_paid`, and returns true.

  Also, every failure returns false, and admin.php:543-545 then shows "Someone else is changing this Expo right now" even when the registration row is gone.

  Evidence: careers-industry-core/inc/expo/registrations.php:471-479 ($wpdb->update result ignored, then cic_log, cic_expo_mail and return true); dev/checks.php:2636 (the Q24 check covers cic_expo_reg_update and cic_expo_reg_act but not this function).

### careers-industry-core/inc/expo/reps.php

- `cic_expo_rep_link`, **bug, fixed** (`expo-rep-link-plain-query-string`, found batch 2 (Expo)): The Representative link adds `?rep=...&t=...` as plain text. With plain permalinks, where the Expo page URL already has `?page_id=`, the link gets a second '?'.

  `cic_expo_invite_link` builds its link with `add_query_arg`, which picks ? or & as needed. `cic_expo_rep_link` joins the strings. This works with the live site's pretty permalinks. With plain permalinks, `rep` would be swallowed into `page_id` and the link would not work.

  Evidence: careers-industry-core/inc/expo/reps.php:39; compare careers-industry-core/inc/expo/program.php:859-866, which uses add_query_arg.

### careers-industry-core/inc/expo/rules.php

- `cic_expo_reg_clean`, **bug, fixed** (`expo-rep-email-not-capped`, found batch 2 (Expo)): A Representative's email is not capped at 190 characters, but the reps table's email column is varchar(190).

  An email over 190 characters that `is_email` accepts passes the form. WordPress's `$wpdb->insert` refuses a value longer than its column (its field-length check), and `cic_expo_reps_save` doesn't look at the result, so the registration saves while that Representative is silently left out: no row, no link, no email.

  Evidence: careers-industry-core/inc/expo/rules.php:196 checks only mb_strlen( $name ) > 190 || ! is_email( $email ); schema.php:98 reps email varchar(190); registrations.php cic_expo_reps_save inserts it with $wpdb->insert and never checks the result. The pitch co-presenter check at rules.php:710 does cap the email at 190, and dev/checks.php tests that ('pitch clean: a long co-presenter email is refused').

### careers-industry-core/inc/expo/schedule.php

- `cic_expo_schedule_follow`, **bug, fixed** (`expo-schedule-follow-counts-failed-moves`, found batch 2 (Expo)): Moving the Expo Schedule to a new date counts every entry as moved, even when its database update failed.

  When an update is refused, staff read that n entries moved, but that entry stays on the old date with its old `seq`. Saving the details again would move it, because entries on another date are moved again, but nothing tells staff to do that.

  Evidence: careers-industry-core/inc/expo/schedule.php:546-556: the result of $wpdb->update(...) is never checked, and ++$n always runs after it. admin.php:361 takes the count and admin.php:380 tells staff "n Schedule Entries moved to the new date." dev/checks.php Q24 (2846, 2848) requires the update's result to be checked in cic_expo_space_save and cic_expo_entry_save, but has no such check for this function.

### careers-industry-core/inc/helpers.php

- `cic_list_pager`, **bug, fixed** (`list-pager-previous-past-end`, found batch 4 (rest of the plugin)): On a page number past the end, the pager says "page 5 of 5" but its Previous link goes to paged - 1, which is still past the end.

  With paged=9 of 5, the label reads page 5 of 5 and Previous leads to page 8, which shows an empty list with the same label. It takes four presses to reach real rows.

  Evidence: careers-industry-core/inc/helpers.php:328 shows min( $paged, $pages ); helpers.php:329-330 builds Previous from $paged - 1.

### careers-industry-core/inc/ics.php

- `cic_ics_parse`, **bug, fixed** (`ics-parse-splits-quoted-colon`, found batch 4 (rest of the plugin)): A line whose quoted parameter holds a colon, like `DTSTART;TZID="(UTC-06:00) Central Time (US & Canada)":20261103T100000`, is split at the wrong colon. The entry loses its start and is dropped without any report, so its busy time is offered as open.

  It is not confirmed that the adviser's Outlook feed ever writes a TZID like this: Exchange usually writes `Central Standard Time`. But some calendar programs write display-style zone names with `(UTC-06:00)`. If one does, every timed entry is lost without a word and the calendar still counts as read. A parameter parser that respects double quotes would fix it; such a name would also need a cic_ics_tzmap entry.

  Evidence: careers-industry-core/inc/ics.php:122: the pattern `/^([A-Z0-9-]+)((?:;[^:]*)?):(.*)$/` ends the parameters at the first `:`. RFC 5545 allows `:` inside a quoted parameter value. Reproduced: a calendar with that DTSTART/DTEND entry plus one other gives cic_ics_parse 1 entry instead of 2, and ics.php:177-179 drops an entry with no start without reporting it.
- `cic_ics_rrule_starts`, **bug, fixed** (`ics-yearly-leap-day-drifts`, found batch 4 (rest of the plugin)): A yearly repeat that starts on 29 February moves to 1 March in the next year and stays on 1 March from then on, even in leap years. cic_ics_rrule_unsupported does not report it.

  Each step adds a year to the time before it. PHP turns 2025-02-29 into 2025-03-01, and later steps start from that date, so the entry never returns to 29 February. For the adviser's calendar this blocks 1 March every year and leaves 29 February open in leap years. The effect is small: it needs a yearly entry, all-day or timed, that starts on a leap day.

  Evidence: careers-industry-core/inc/ics.php:464-470 (`$d = $d->modify( '+' . $int . ' year' )` is applied to the previous time each step). Reproduced by running the file with CIC_TESTING: DTSTART;VALUE=DATE:20240229 with RRULE:FREQ=YEARLY gives 2024-02-29, 2025-03-01, 2026-03-01, 2027-03-01, 2028-03-01, and cic_ics_unsupported gives []. The MONTHLY branch (ics.php:451-454) skips a day the month lacks, as RFC 5545 asks; YEARLY does not.
- `cic_ics_rrule_unsupported`, **bug, fixed** (`ics-yearly-list-passes-check`, found batch 4 (rest of the plugin)): A yearly rule that lists several months or days, like `FREQ=YEARLY;BYMONTH=11,12`, passes the check when its first value is the start's month or day. The reader then places it only on the start's date, so the other months' busy times are offered to students as open.

  The YEARLY branch of cic_ics_rrule_starts (ics.php:464-470) follows only DTSTART's date, so a yearly BYMONTH or BYMONTHDAY is followed only when it holds that one value. A list should be reported, for example by checking that the value has no comma, or that every listed value equals the start's.

  Evidence: careers-industry-core/inc/ics.php:293 and :296 compare `(string) (int) $r['BYMONTH']` and `(string) (int) $r['BYMONTHDAY']` with the start's month and day; `(int) '11,12'` is 11. Reproduced with DTSTART 20261103T100000: `FREQ=YEARLY;BYMONTH=11,12` gives cic_ics_unsupported [] and cic_ics_rrule_starts only 11-03 each year.

### careers-industry-core/inc/jobs.php

- `cic_jobs_fetch`, **question, fixed** (`jobs-fetch-accepts-any-json-array`, found batch 4 (rest of the plugin)): An empty JSON list `[]` (or a list with no postings in it) counts as a good feed and replaces the last good copy.

  Since `cic_jobs_clean` (audit finding 12), a JSON object or an answer that isn't JSON is a `cic_jobs_json` failure that keeps the last good copy, and items that aren't postings are dropped. But `[]`, or a list of non-objects, which cleans to `[]`, passes: it is saved as the current copy and as `cic_jobs_stale`, and `cic_jobs_last_error` is deleted, so the board shows only partners' jobs until the feed returns postings. Should an empty list count as a failure that keeps the last good copy?

  Evidence: careers-industry-core/inc/jobs.php:56-73 (`cic_jobs_clean` returns `[]` for `[]`); :106-107 (only `null` fails); :129-141 (the success path).

  Fixed for the board in IA phase 4 (2026-12-15): the board reads the stored jobs, and cic_jobs_import does nothing with an empty list, so an empty feed closes no job and the board keeps showing the jobs it had. The empty list still replaces the cached copy and the last good copy (cic_jobs_stale), which only Jobs › Settings' count reads now.

  Evidence: careers-industry-core/inc/jobs-store.php#cic_jobs_import (lines 2-5: an empty keyed feed returns null); careers-industry-core/inc/jobs.php#cic_jobs_fetch (line 65).
- `cic_jobs_settings_page`, **comment-mismatch, fixed** (`jobs-header-names-old-settings-path`, found batch 4 (rest of the plugin)): The file's header said the screen is at Settings › Careers & Industry › Job Board. It is the Settings tab of the Jobs menu (Jobs › Settings), and the header now says so.

  Evidence: careers-industry-core/inc/jobs.php:5 ('Its settings are Jobs › Settings (cic_jobs_settings_page())'); careers-industry-core/inc/admin-menu.php (`'settings' => [ 'Settings', 'cic_jobs_settings_page' ]` in `cic_jobs_tabs`).

### careers-industry-core/inc/pathway-pages.php

- `cic_pp_slug`, **bug, fixed** (`pp-slug-can-end-in-hyphen`, found batch 4 (rest of the plugin)): The address is cut to 80 characters after its hyphens are trimmed, so a long name cut right after a hyphen gives a slug ending in `-` (and `--2` when it is taken).

  `$clean` does `substr( trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $s ) ), '-' ), 0, 80 )`. Checked in PHP: 79 letters followed by ` bcd` gives 79 letters and a trailing `-`. The rewrite rules and the `request` filter accept it (`[a-z0-9-]+`), so the page works, but the address looks broken. Trimming after the cut (or trimming again) would fix it.

  Evidence: careers-industry-core/inc/pathway-pages.php:30

### careers-industry-core/inc/privacy.php

- `cic_priv_groups`, **bug, fixed** (`priv-expo-erasers-ignore-ownership-guard`, found batch 4 (rest of the plugin)): When an account that never proved it owns its address is deleted, the delete_user closure passes an empty address to the erasers on purpose. But the Expo's Program and Expo Survey erasers look up the account's own email anyway, so data matched by that address (Program roles, co-presenter entries, Expo Survey rows) is erased even though it may belong to the real owner of the address.

  The closure works out `$owns` (`cic_email_verified` and a status that is not unverified or declined) and passes `$owns ? $u->user_email : ''`. Its comment says an unconfirmed sign-up with someone else's address must not take that person's records. The `cic-expo` eraser forwards the empty address to `cic_expo_erase_person` and `cic_expo_erase_after`, but both add `get_userdata( $uid )->user_email` to the addresses they match. The user still exists at delete_user priority 5. `cic_acct_delete_user_data` (delete_user, priority 10) then calls both again with `$u->user_email`, unconditionally. The end-to-end test checks only inquiries for this case.

  Evidence: careers-industry-core/inc/privacy.php:1215-1223 (`$owns`, `$groups[ $id ][2]( $owns ? $u->user_email : '', $u, true )`); privacy.php:1059-1060 and 1065-1067 (the cic-expo eraser forwards `$email`); expo/program.php:445 (`$uid && get_userdata( $uid ) ? cic_expo_person_email( (string) get_userdata( $uid )->user_email ) : ''`); expo/survey.php:1010-1011 (the same for surveys); accounts/core.php:577-584 (passes `$u->user_email`); tests/e2e/specs/16-privacy.spec.js:53-62 checks inquiries only.

### careers-industry-core/inc/relationships/saved.php

- `cic_sj_add_prospect`, **bug, fixed** (`saved-jobs-add-cleaned-name-key`, found relationships phase 9, final review fix wave): An employer whose feed name has a tag or a `%xx` sequence ("Wren <Labs> %41 Co") can now be added, but `cic_org_create` stores the cleaned name ("Wren Co"), whose name key differs from the feed name's, so the employer stays under Not yet Organizations after a reload and a second Add as prospect makes a second Prospect.

  `cic_sj_add_prospect` keys the name as sent, as the list keys the feed's raw names (final review finding 3). `cic_org_create` runs `sanitize_text_field` on the title, which strips tags and `%xx` octets. The already-an-Organization check and `cic_sj_look` key the stored, cleaned title, so neither sees the new Organization as the feed's employer. Seen on the test site in spec 48's Wren test: after the Add, `GET rel/saved` still lists the employer. Keying both sides with the cleaned name, or refusing when the cleaned name's key is an Organization's, would close it.

  Evidence: careers-industry-core/inc/relationships/saved.php, `cic_sj_add_prospect`; careers-industry-core/inc/accounts/orgs.php, `cic_org_create` (`'post_title' => sanitize_text_field( $name )`).

  Fixed in the phase 9 final review fix wave, round 2 (controller's ruling): `cic_sj_postings` gives each posting `alt`, the cleaned name's key when it differs; `cic_sj_match` tries the raw key, then `alt`; `cic_sj_add_prospect` finds the employer by either key and refuses when an Organization's decoded title key is either. Spec 48 checks that Wren is not listed again, its save counts on "E2E SJ Wren Co", and a second Add answers "That employer is already an Organization."
- `cic_sj_postings`, **question, fixed** (`saved-jobs-stale-state-rare`, found relationships phase 9, task 1): The saved jobs report calls the job feed `stale` only while the transient `cic_jobs_fail` is set, but `cic_jobs_fetch` sets it only when it has no last good copy to answer with, so a copy served after a failure reads as `ok` and the "From the job feed as of …" line almost never shows.

  The phase 9 plan's rule is "a copy older than its Refresh every time while `cic_jobs_fail` is set is `stale`", and the code follows it. In `cic_jobs_fetch`, a failed fetch with a last good copy keeps the copy for 5 minutes and answers with it without setting `cic_jobs_fail`; the transient is set only on the path that answers with a `WP_Error` (state `failed`) and deletes the feed's cached copy. So in production the state is `ok` or `failed`. Reading `cic_jobs_last_error` (set on every failure, deleted on success) together with the copy's age would make `stale` reachable.

  Evidence: careers-industry-core/inc/jobs.php, `cic_jobs_fetch` (`set_transient( 'cic_jobs_fail', … )` only after `$stale` is empty); careers-industry-core/inc/relationships/saved.php, `cic_sj_postings` (`! cic_jobs_fresh() && get_transient( 'cic_jobs_fail' )`).

  Fixed in phase 9, task 1, fix round 1 (controller's ruling): `cic_sj_postings` now calls the feed `stale` when `cic_jobs_fetch` answers with postings while the option `cic_jobs_last_error` is set (set on every failure, deleted on every good fetch), as of the `cic_jobs_stale` option's time.

  Since IA phase 4 (2026-12-15) the report reads the stored jobs: `cic_sj_postings` asks `cic_jobs_state`, which is `stale` while `cic_jobs_last_error` is set after an import, as of that import's time (the option `cic_jobs_import`).
- `cic_sj_students`, **bug, fixed** (`saved-jobs-student-name-entities`, found relationships phase 9, task 3): A student row's `name` is the display name as WordPress stores it, with `&`, `<` and `>` already written as entities, so a name such as "Tom & Jerry" shows as "Tom &amp; Jerry" in the Saved jobs tab, the panel's fold and the CSV export.

  WordPress runs `pre_user_display_name` through `_wp_specialchars` when an account is saved (checked on the test site: "Tom & Jerry <b>x</b>" is stored as `Tom &amp; Jerry x`). `cic_sj_students` sends `$u->display_name` as it is, and the screen escapes it again with `relEsc`, as it must, since the report's fields are untrusted. The report already decodes Organization names (`wp_specialchars_decode( …, ENT_QUOTES )`); doing the same for the display name in `cic_sj_students` would fix the tab, the fold and the export together. Found while writing the screen (task 3), whose file list doesn't include `saved.php`.

  Fixed in phase 9, task 3, fix round 1 (controller's ruling): `cic_sj_students` decodes the display name with `wp_specialchars_decode( …, ENT_QUOTES )`, as the report does Organization names.

### careers-industry-core/inc/reviews/admin.php

- `cic_rev_admin_actions`, **bug, fixed** (`rev-admin-actions-any-failure-says-busy`, found batch 1 (Reviews)): When a Shift or a Cancel this Review Event fails for any reason, staff are told the Review Event is busy.

  `cic_rev_shift` and `cic_rev_cancel_event` return `false` for any `WP_Error` from the Session Change, including `cic_rev_none` and a rule refusal. Both cases show "This Review Event is busy right now…".

  Evidence: careers-industry-core/inc/reviews/admin.php:467-468, admin.php:476-477; careers-industry-core/inc/reviews/lifecycle.php:100-117.
- `cic_rev_admin_alert`, **bug, fixed** (`rev-admin-alert-allday-new-time-as-clock`, found batch 1 (Reviews)): For an all-day Review Event marked moved, the alert shows the new time as clock times, not "All day".

  The new time is built with `cic_rev_time` from an array that has only `start_ts` and `end_ts`. Without `allday`, `cic_rev_time` always formats times. The 'was' time beside it uses the full row and says "All day".

  Evidence: careers-industry-core/inc/reviews/admin.php:646-652; careers-industry-core/inc/reviews/events.php:252-253.
- `cic_rev_do_reviewer`, **bug, fixed** (`rev-reviewer-room-check-outside-lock`, found batch 1 (Reviews)): The check that a Reviewer Room is not already taken runs outside the event's lock, and the Session Change does not check it again.

  The room, or `cic_rev_next_room` when none is given, is picked before `cic_rev_change` takes the lock. It is then passed in as `set['room']`, which the Session Change uses as it is. So two saves at the same moment can give two Reviewers one room.

  Evidence: careers-industry-core/inc/reviews/admin.php:294-305, admin.php:306-317; careers-industry-core/inc/reviews/change.php:576-577.
- `cic_rev_do_settings`, **bug, fixed** (`rev-settings-save-always-saved`, found batch 1 (Reviews)): The settings save always answers "Saved.", even when the Event Zoom Link or a Reviewer's new mode or room was not saved.

  `cic_rev_zoom_set` returns nothing, and it does not pass on what `cic_rev_change( 'zoom_changed' )` returns. The `reviewer_room_changed` results in the loop are ignored too. If the event is busy, or a change is refused, the link or the mode is not saved, but staff are told it was.

  Evidence: careers-industry-core/inc/reviews/admin.php:266-277; careers-industry-core/inc/reviews/notify.php:828-842.
- `cic_rev_sync_modes`, **bug, fixed** (`rev-sync-modes-same-next-room`, found batch 1 (Reviews)): When a format change moves several Reviewers who have no room to Zoom, they can all be given the same Reviewer Room number.

  `cic_rev_next_room` reads the database once for each Reviewer, but nothing is saved until `cic_rev_do_settings` runs the `reviewer_room_changed` Session Changes after the loop. So every Reviewer without a room gets the same 'next free' number. The Session Change does not work the room out again, because it only does that when `set['room']` is missing, and here it is always set.

  Evidence: careers-industry-core/inc/reviews/admin.php:205-213, admin.php:266-274; careers-industry-core/inc/reviews/reviewers.php:157-166; careers-industry-core/inc/reviews/change.php:576-577.

### careers-industry-core/inc/reviews/lifecycle.php

- `cic_rev_cancel_event`, **comment-mismatch, fixed** (`rev-cancel-event-docblock-says-busy-only`, found batch 1 (Reviews)): `cic_rev_cancel_event`'s docblock says it "Returns false when the event was busy", but it returns false for any `WP_Error`, including `cic_rev_none` and `cic_rev_save`, and the admin action then reports each of them as busy.

  Evidence: careers-industry-core/inc/reviews/lifecycle.php:110-116, careers-industry-core/inc/reviews/change.php:67-68, careers-industry-core/inc/reviews/admin.php:476-478.
- `cic_rev_shift`, **question, fixed** (`rev-shift-every-error-is-false`, found batch 1 (Reviews)): `cic_rev_shift` turns every `WP_Error` from the Session Change into `false`, so staff's Shift action reports every failure as "busy".

  This includes a clash or not-moved refusal that appeared after `cic_rev_shift_blocked` was checked outside the lock, and a failed save (`cic_rev_save`). The admin action checks `cic_rev_shift_blocked` first, so a rule refusal here needs a change to land between that check and the lock.

  Evidence: careers-industry-core/inc/reviews/lifecycle.php:100-108, careers-industry-core/inc/reviews/admin.php:458-469.

### careers-industry-core/inc/reviews/notify.php

- `cic_rev_ics`, **bug, fixed** (`rev-ics-empty-reviewer-attendee`, found batch 1 (Reviews)): The Reviewer's ATTENDEE line is always written, even when the Reviewer has no working email, which gives `...:mailto:` with no address in the invite.

  `cic_rev_mail_ctx` sets `rv.email` to `''` when neither the sign-up's email nor the account's is an email, and `cic_rev_ics` adds the Reviewer's ATTENDEE line without checking it. The student's invite still carries it. An empty address after `mailto:` is not a valid iCalendar address.

  Evidence: careers-industry-core/inc/reviews/notify.php:522,572-579,593.
- `cic_rev_zoom_set`, **bug, fixed** (`rev-zoom-set-drops-change-result`, found batch 1 (Reviews)): `cic_rev_zoom_set` drops what `cic_rev_change` returns, so when the Review Event is busy (or the change fails) the new Event Zoom Link is not saved and nobody is emailed, but `cic_rev_do_settings` still tells staff "Saved."

  `cic_rev_change` returns a `WP_Error` (`cic_rev_busy` 503, `cic_rev_save` 500 and others) and changes nothing. `cic_rev_zoom_set` returns `void`. `cic_rev_do_settings` calls it after saving the other settings and always returns `[ true, 'Saved.' ]`. (A link that is not `https` is also dropped without a word inside `cic_rev_zoom_set`, but `cic_rev_do_settings` refuses such a link with an error before it gets there, so only the test route reaches that case.)

  Evidence: careers-industry-core/inc/reviews/notify.php:828-841; careers-industry-core/inc/reviews/admin.php:225-231,275-277; careers-industry-core/inc/reviews/change.php:39-51.

### careers-industry-core/inc/reviews/reviewers.php

- `cic_rev_mine`, **security, fixed** (`rev-mine-shows-unverified-email-signups`, found batch 1 (Reviews)): `cic_rev_mine` finds sign-ups by the account's email even when that email isn't verified, and returns the sign-up's card, email and status. This tells an unverified account whether that address signed up as a Reviewer.

  `cic_rev_signups_of` matches `user_id` OR `email`. `cic_rev_claim` refuses an unverified email (its comment says "An unverified email gains nothing"), but `cic_rev_mine` still returns `cic_rev_manage_view( $r, false )`: name, title, org, bio, areas, mode, room, email, status and public. It runs for any signed-in visitor of `GET /ci/v1/reviews/<slug>` (through `cic_rev_viewer_data`). `cic_email_verified` is false only for an external account (`cic_ext`) whose address hasn't been confirmed. Such an account, opened with someone else's address, learns whether that address signed up and with what profile. S17's single answer for every duplicate exists to stop exactly this.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:331-342, careers-industry-core/inc/reviews/reviewers.php:345-352, careers-industry-core/inc/reviews/reviewers.php:377-386, careers-industry-core/inc/reviews/reviewers.php:153, careers-industry-core/inc/accounts/manage.php:28-37.
- `cic_rev_reviewing`, **security, fixed** (`rev-reviewing-lists-unverified-email-signups`, found batch 1 (Reviews)): `cic_rev_reviewing` lists every sign-up made with the account's email, verified or not, with its Review Event, status and number of times. Only `sessions` are held back until the sign-up is claimed.

  This is the same issue as in `cic_rev_mine`. The Portfolio reviews tab (`cic_account_tabs`, `cic_me_data`) asks for it only for an account that passes `cic_rev_account_ok`. So an approved external account whose address is unconfirmed sees the Reviewer sign-ups made with that address.

  Evidence: careers-industry-core/inc/reviews/reviewers.php:784-820, careers-industry-core/inc/reviews/reviewers.php:101-110, careers-industry-core/inc/accounts/rest.php:77, careers-industry-core/inc/accounts/rest.php:159.
- `cic_rev_set_profile`, **bug, fixed** (`rev-patch-reviewer-times-saved-before-profile-error`, found batch 1 (Reviews)): When one `PATCH /ci/v1/reviews/reviewer/<rid>` carries both `slots` and profile fields, the route saves the times first. A profile error then comes back after the times are already saved, and the answer doesn't say so.

  The problem is in the route callback in `rest.php`, which is not a function of its own, so the note is attached to the profile save. `cic_rev_set_profile` itself says "Your details were saved, but…" when only its mode change fails. The route has no such message for the times.

  Evidence: careers-industry-core/inc/reviews/rest.php:123-135, careers-industry-core/inc/reviews/reviewers.php:623-625.
- `cic_rev_set_profile`, **bug, fixed** (`rev-set-profile-removed-areas-block-save`, found batch 1 (Reviews)): `cic_rev_set_profile` re-checks the whole profile against today's Expertise Areas. A Reviewer whose areas were all removed from the list can't save any change, not even a name fix, until they pick a current area.

  Fields not sent are filled from the saved row (`array_intersect_key( $in, $now ) + $now`). `cic_rev_reviewer_clean` keeps only areas that are in `cic_rev_areas()`, and having none left gives the error `Choose at least one area.`

  Evidence: careers-industry-core/inc/reviews/reviewers.php:583-596, careers-industry-core/inc/reviews/reviewers.php:39, careers-industry-core/inc/reviews/reviewers.php:57-59.

### careers-industry-core/inc/reviews/sessions.php

- `cic_rev_reviewer_sessions`, **bug, fixed** (`rev-reviewer-sessions-portfolio-link-skips-route-checks`, found batch 1 (Reviews)): A Reviewer with an account is shown a portfolio link without the checks the file route makes (sign-up `approved`, `cic_rev_account_ok`), so the link can be refused.

  Here the link only needs the session to share its PDF (`cic_rev_portfolio_open`) and the account's terms to be agreed. The `cic_file_can_view` filter uses `cic_rev_can_view_portfolio`, which also needs `r.status = 'approved'` and `cic_rev_account_ok( $viewer )`.

  Evidence: careers-industry-core/inc/reviews/sessions.php:580-583, sessions.php:430-438, sessions.php:447-454.

### careers-industry-core/inc/reviews/survey.php

- `cic_rev_survey_save`, **bug, fixed** (`rev-survey-busy-409-reads-as-answered`, found batch 2 (Expo)): A busy survey lock answers 409, the same status as "already answered", and the survey page treats every 409 as answered: it can show "You've already sent your answers" when nothing was saved.

  `cic_rev_survey_save` returns `cic_rev_busy` with status 409 when `cic_lock( 'rev_survey_' . $sid . $who, 5 )` fails, and `cic_rev_survey_done` with status 409 when the side has answered. The survey `submit` listener in `review-event.js` checks only `er.data.data.status === 409`, then sets `SS.data.done = true` and empties the questions, so the person sees the "already sent" message and has no form left. This happens when the same side's answers are sent twice at once (two tabs, or a double send) and the send holding the lock then ends without saving, for example refused for a missing required answer: the second send was told "already sent" although nothing is saved.

  Evidence: careers-industry-core/inc/reviews/survey.php:363-369; careers-industry/assets/js/sections/review-event.js:445-449.
- `cic_rev_survey_value`, **bug, fixed** (`rev-survey-short-answer-byte-cut`, found batch 1 (Reviews)): A `short` answer is cut with byte-based `substr( $v, 0, 300 )`, which can split a multibyte character; use `mb_substr` as the long-answer branch does.

  On the site's utf8mb4 tables, `$wpdb->insert` refuses a value with invalid UTF-8 (its charset check strips the broken bytes, sees the value changed and returns false). `cic_rev_survey_save` does not check its inserts, so that answer would be lost while the person is told their answers were sent. The Expo Survey uses the same function (`cic_expo_survey_save`), so its short answers are cut the same way.

  Evidence: careers-industry-core/inc/reviews/survey.php:318-320,390-401; careers-industry-core/inc/expo/survey.php:653.

### careers-industry-core/inc/security.php

- `cic_htaccess_apply`, **bug, fixed** (`htaccess-apply-ignores-write-result`, found batch 4 (rest of the plugin)): The result of `insert_with_markers` is ignored. A write that fails after the writable check is still recorded as `on` (or `off`) in `cic_htaccess`.

  Evidence: careers-industry-core/inc/security.php:191 and :202 call `insert_with_markers` without checking its return value. Then :214-222 records `state` `on`/`off` and returns true. The Setup check (`cic_htaccess_status_html`, :265) would then claim compression is on.

### careers-industry-core/inc/uninstall-wipe.php

- `cic_uninstall_wipe`, **bug, fixed** (`wipe-deletes-adopted-policy-pages`, found batch 4 (rest of the plugin)): The wipe permanently deletes every page in `cic_policy_pages`, which can include a Privacy Notice or Terms of Use page staff made themselves before activating the plugin, though the file header and README.md say the site's pages are not removed.

  On a site that already had `/privacy-notice/` or `/terms-of-use/`, the plugin adopts that page, and deleting the plugin with its data then force-deletes the site's own page (no Trash). The Settings › Personal data description does name "the policy pages".

  Evidence: careers-industry-core/inc/uninstall-wipe.php:7-8 (header: "Not removed: … the site's pages"), :102 ("the policy pages it created"), :104 and :115-117 (`wp_delete_post( $id, true )` for each ID in `cic_policy_pages`). careers-industry-core/inc/accounts/policies.php:46-49: `cic_policy_pages_install` records an existing page found by `get_page_by_path( 'privacy-notice' | 'terms-of-use' )` instead of creating one. README.md (Personal data and uninstalling): "User accounts and the site's pages stay."

### careers-industry/assets/js/account.js

- `clearBad`, **bug, fixed** (`clearbad-leaves-review-pdf-error`, found batch 9 (Learn lessons: parts 1–4 and 6)): `clearBad` clears the `.err` lines of `.field.bad` boxes and every `.ac-err` place, but not the Review Session edit form's `data-err="pdf"` place, which has the classes `err rev-err`. A PDF message `showBad` wrote there stays when the next save fails for another reason.

  Evidence: careers-industry/assets/js/account.js:50 (`clearBad` selects only `.field.bad` and `.ac-err`); :541 (`<p class="err rev-err" data-err="pdf">` in `rev-edit-f`); :56 (`showBad` writes into any `[data-err]`); the `rev-edit-f` submit listener (:797-804) maps `fields.portfolio` to `pdf` and calls `clearBad(f)` before each try. The `input` listener (:788-795) clears only `.field.bad`. On success `renderTab` redraws the form, so only a second failure (another field's error, or a toast with no fields) shows the stale message.
- `renderInterestsAsk`, **bug, fixed** (`account-career-interests-ask-drops-earlier-ticks`, found batch 6 (theme JavaScript)): Every box in the one-time Career Interests question starts unticked, and Save sends whole lists that the server stores as a replacement. A pending student who ticked Pathways or Industries on the Pathways page after setting up, but before answering, loses those ticks.

  Evidence: careers-industry/assets/js/account.js:243-245 (ciBoxes never ticks, though D.careerInterests holds the list), 824-829 (ac-ci-ask sends `pathways`, `industries`, `asked: true`). careers-industry-core/inc/accounts/career-interests.php: cic_ci_can_edit lets an onboarded pending student change ticks, and the /me/career-interests whole-list branch writes `$new` over cic_career_interests (it keeps only ticks on Pathways or Industries that aren't published).
- `renderTab`, **bug, fixed** (`account-hash-opens-tab-person-lacks`, found batch 6 (theme JavaScript)): The hashchange listener sets TAB from the address and draws it without checking the person's tabs, so typing a hash opens a tab they don't have. #proposals for someone without any proposal kind throws a TypeError in propsTab.

  The throw happens before `body.innerHTML` is set, so the page goes on showing the tab that was open before. Other tabs, such as #security, #jobs, or #students for an account the server leaves without it, draw for people the server's tab list doesn't give them. The server still refuses the actions. The Reviewer's "Students" link in reviewsTab.booked relies on this listener.

  Evidence: careers-industry/assets/js/account.js:209-213 (hashchange: `TAB = tabFromHash(); renderTab();`), compared with renderAccount at 130-132, which does check. propsTab at 1243 (`PROP_KIND = kinds[0][0]` when `kinds` is empty).
- `saveApps`, **bug, fixed** (`account-save-apps-not-undone-on-failure`, found batch 6 (theme JavaScript)): saveApps and saveSaved change D (and saveSaved also local storage) before the server answers, and never undo a failure. Their promise still resolves, so callers draw the tab as saved, and the save/unsave toast has already said "Saved."

  Evidence: careers-industry/assets/js/account.js:668-676 (`D.apps = apps` / `D.saved = saved` first, then `.catch(function (e) { toast(...) })`), 686-698 (save, unsave, track and app-del draw the tab or say "Saved." either way), 765 (the stage menu changes the objects in D.apps in place).
- `showBad`, **bug, fixed** (`account-server-errors-hidden-on-setup-profile-delete`, found batch 6 (theme JavaScript)): Server errors on the setup, profile and delete forms never appear. cic_bad always sends a `fields` object, which is `{}` when there are no field errors, and these listeners show the message only when `fields` is missing.

  The button turns back on, but nothing says why the save failed. The rev-edit-f listener and siErr check `Object.keys(fields).length` instead, so they do show the message.

  Evidence: careers-industry/assets/js/account.js:820 and 844 (`showBad(f, er.data && er.data.fields); if (!er.data || !er.data.fields) toast(...)`), and 877 (ac-del: showBad only, no toast in any case). careers-industry-core/inc/accounts/rest.php:330-338 (cic_bad sends `'fields' => (object) $fields`), rest.php:369 ("Your account is already set up."), rest.php:455 ("Your account needs approval first."), and the /me/delete route's Administrator refusal and its 500 WP_Error.
- `showBad`, **bug, fixed** (`showbad-focuses-wrong-input-for-form-level-errors`, found batch 9 (Learn lessons: parts 1–4 and 6)): For a message written to a `data-err` place, `showBad` focuses the first `input` inside that place's parent. For the Review Session edit form's `pdf` place, the parent is the form itself, so when the PDF error is the first one the focus goes to the portfolio link box, not the Use my portfolio PDF tick box.

  The same rule sends a `turnstile` error's focus to the form's first `input` (the email box on Sign In, Forgot password and Join), because the `data-err="turnstile"` span that `tsBox` draws sits directly in the form and the widget has no `input` of its own. The `agree` places are wrapped in their own `<div>` with the tick box, so they get the right focus.

  Evidence: careers-industry/assets/js/account.js:56 (`first = first || $('input', e.parentNode)`); :537-541 (the `data-err="pdf"` paragraph is a direct child of `form#rev-edit-f`, whose first `input` is the `url` field drawn by `field('url', …)`, before the `pdf` checkbox; `note` is a textarea); :900 (`tsBox` puts the turnstile span beside `.ax-ts`, inside the form); :307 and :1032 (agree span inside its own `<div>` with `#f-agree`); careers-industry-core/inc/accounts/external.php:73 (`fields: { turnstile: 'Complete the check.' }`).

### careers-industry/assets/js/editor.js

- `FieldsCards`, **bug, fixed** (`editor-fields-cards-shares-live-object`, found batch 6 (theme JavaScript)): The Wording panel stores the same object the fields keep changing in place, so for list and object wording the block attribute and earlier undo states share one live object.

  Undo of a list or object change made in the Wording panel may not revert it, since the earlier attribute value is the same object that was later changed in place. Text-only fields are not affected (strings are new values).

  Evidence: careers-industry/assets/js/editor.js:186 `var v = clone(has ? t[f.k] : f.d);` and :190 `function (nv) { props.set(f.k, nv); }`; SectionEdit.set at :232 does `nt[k] = v` without copying. field-editor.js changes `v` in place and hands back that same object. StepEdit, by contrast, stores `clone(nv)` (editor.js:866).
- `StepEdit`, **bug, fixed** (`editor-step-edit-list-fields-go-stale`, found batch 6 (theme JavaScript)): A portfolio step's side-panel fields are not rebuilt after a list button is pressed, so the list on screen goes stale and later buttons act on the wrong item.

  field-editor.js calls `set` then `redraw` after Move up, Move down, Remove and + Add (field-editor.js:82-84, 94). The clicked button keeps the focus, so the effect skips the rebuild; `v` has been reordered in place while the rows on screen and their listeners still hold their old indexes.

  Evidence: careers-industry/assets/js/editor.js:864-866 - the effect returns early when `box.contains(box.ownerDocument.activeElement)`; the redraw callback passed to CIFields.editor is `function () { p.setAttributes({ step: clone(v) }); }`, which does not empty the box. Compare FieldsCards.redraw at editor.js:187, which empties the box first (`box.innerHTML = ''`).

### careers-industry/assets/js/guide-editor.js

- `GuideLayoutEditor.copy`, **bug, fixed** (`guide-editor-copy-no-redraw-for-paste`, found batch 6 (theme JavaScript)): Copying blocks doesn't redraw the window, so the Add menu's Paste item appears only after some later change.

  After Copy (button) or Ctrl+C, the Add menu shows no Paste item until something else redraws the window (a selection change, an edit). Ctrl+V works regardless.

  Evidence: careers-industry/assets/js/guide-editor.js:365 (`copy` only sets `CLIP.current`, a ref, with no state change or `bump`); :1109 (the Add menu's `controls`, including `Paste (n)`, are built from `CLIP.current` while the window draws).
- `GuideLayoutEditor.key`, **bug, fixed** (`guide-editor-keys-act-on-stale-selection`, found batch 6 (theme JavaScript)): On the canvas, Delete/Backspace, Ctrl+C and Ctrl+D act on the selection from when the key listener was last added, not the selection on screen. So after a plain click, Delete removes nothing.

  Open the window (sel = []), click a block without dragging, then press Delete. `remove` runs with the `sel` captured when the listener was added ([]). It removes nothing, clears the selection and still calls `setPage`, which adds an empty undo step. Ctrl+C copies nothing (or an older selection) and Ctrl+D duplicates nothing. The keys work only when something since the click bumped `ver` (a drag, an edit). The side-panel buttons work because they are rebuilt on every draw. Using `selRef.current` in `remove`, `copy` and `duplicate` (as `nudge` does) would fix it.

  Evidence: careers-industry/assets/js/guide-editor.js:513-516 (`key` checks `cur` = `selRef.current` but calls `copy()`, `duplicate()`, `remove()`); :360-375 (those read the render-scoped `sel`); :526 (the effect that adds `key` re-runs only on `[ready, ver, type, fmt, pid, zoom]`, not `sel`); :461-462, :493 (a click sets `sel` and, without a drag, only calls `drawOverlay`, so `ver` does not change).
- `GuideLayoutEditor.pickType`, **bug, fixed** (`guide-editor-switching-drops-typed-text`, found batch 6 (theme JavaScript)): Switching the example, the format, the page or the step, or clicking a small page or another block in the side panel, while a block's text is being edited drops the typed words without saving them.

  The typed text stays on screen until the next redraw, but the draft never receives it, so the next redraw shows the block's old words. No undo step is made, so the words can't be brought back.

  Evidence: careers-industry/assets/js/guide-editor.js:132 (`pickType`: `es[1](-1)`), :1104 (Format list), :1105 (Page list), :193 (a click on a small page), :627 (`goStep`), :940 and :932 (the block list's buttons, Done with this selection): each sets `editing` to -1 directly instead of calling `stopEdit` (:316-330), which is what reads the typed text into the block. The canvas's own `down` (:449) and Done (:1133) do call `stopEdit`.
- `GuideLayoutEditor.startEdit`, **bug, fixed** (`guide-editor-start-edit-hides-block-without-caption`, found batch 6 (theme JavaScript)): Double-clicking a Drawing or Image block that has no caption marks the block as being edited and hides its box, although nothing becomes editable.

  For art and image blocks, `startEdit` is reached by a double-click (`dbl`), a second quick press (`down`) or Enter (`key`). The side-panel buttons are not affected, because **Edit the caption** shows only when a caption exists. With no caption, the editing state stays set with no `editEl`. The block's box disappears and its handles and tag are not drawn until a press elsewhere, or Escape, calls `stopEdit`, which then only bumps. Moving the figcaption check before `es[1](i)` would avoid it.

  Evidence: careers-industry/assets/js/guide-editor.js:302 (`es[1](i); editRef.current = i;` runs first), :304 (then `host = e.querySelector('figcaption'); if (!host) return;`), :264 (`drawOverlay` adds ` edit` to the box while `editRef.current === i`), :179 (`.ge-b.edit{display:none}`), :280 (no tag or handles while editing).

### careers-industry/assets/js/guides.js

- `window.CI_GUIDES.pgJourney`, **bug, fixed** (`guides-pg-journey-cuts-escaped-text`, found batch 6 (theme JavaScript)): pgJourney cuts escaped text to 40 characters, which can split an HTML entity.

  Evidence: careers-industry/assets/js/guides.js:612 `esc(plainName(items[k] || '')).slice(0, 40)`: a stage name whose 40th character falls inside `&amp;`, `&lt;` or `&quot;` leaves a broken entity, shown as literal text like `&am` in the journey map.

### careers-industry/assets/js/qr.js

- `fn.write`, **bug, fixed** (`qr-byte-mode-keeps-low-8-bits`, found batch 6 (theme JavaScript)): Byte mode writes each character as the low 8 bits of its charCodeAt, so any character above U+00FF (like `€`, which becomes byte 0xAC, `¬` in Latin-1) is encoded wrong in the QR code.

  `write` calls `buffer.put(this.data.charCodeAt(i), 8)` and `put` keeps only the low `length` bits. `getLength` counts UTF-16 code units, not bytes. Characters U+0080 to U+00FF go out as single ISO-8859-1 bytes. That is the QR standard's default for byte mode, so it isn't wrong in itself, but readers that assume UTF-8 show those characters wrongly. Authenticator addresses are safe: `cic_totp_uri` in `careers-industry-core/inc/accounts/external.php` builds them with `rawurlencode` and a base32 secret. The portfolio guide's QR block takes a typed address. `guide-editor.js` only trims it and adds `https://`. `esc_url_raw` in `inc/guide-layout.php` keeps bytes `\x80` to `\xff`, so a multibyte character such as `€` survives and reaches `window.CIQR` through `pgQr`. A fix would UTF-8-encode the text, or run `encodeURI` on it, before `addData`.

  Evidence: careers-industry/assets/js/qr.js:17-21 (`buffer.put(this.data.charCodeAt(i), 8)`), qr.js:13-15 (`return this.data.length`), qr.js:41-45 (`put` writes only the low `length` bits); guide-editor.js:903 (trim, then add `https://`); guide-layout.php:148-153 (`esc_url_raw`); guides.js:617 (`window.CIQR(String(url), …)`); external.php:221-224 (`cic_totp_uri` with `rawurlencode`).

### careers-industry/assets/js/sections/event-pages.js

- `revRows`, **security, fixed** (`event-pages-rev-label-not-escaped`, found pilot (Events)): The button's `aria-label` takes `A.revLabel()` with its tags stripped but not escaped, so a label staff change to hold a `"` ends the attribute early and the rest of the label becomes attributes of the link (for example `x" onfocus="…`).

  `T` passes changed wording whose default has no markup through `plain`, which escapes only `<` and `>` (site.js:80, 87), and the server's `ci_text_plain` strips tags and decodes entities but keeps quotes (site-text.php:114-120). `evDetails` in site.js escapes the same label (`esc(... lab.replace(/<[^>]*>/g, ''))`, site.js:809), but `revRows` does not. Only people who can change the site's text can set it, so the risk is small. Wrapping the stripped label in `esc` would match `evDetails`.

  Evidence: careers-industry/assets/js/sections/event-pages.js:40; careers-industry/assets/js/site.js:80, 87, 801-804, 809; careers-industry/inc/site-text.php:114-120.

### careers-industry/assets/js/sections/events.js

- `evSubscribe`, **bug, fixed** (`events-subscribe-webcal-swap-case-sensitive`, found pilot (Events)): The scheme check ignores case (`/^https?:\/\//i`) but the `webcal://` swap does not (`/^https?:\/\//`), so an address starting `HTTPS://` would get a Subscribe link that still points to `HTTPS://`.

  This does not happen today: the address comes from `cic_event_cal_url()` through `home_url()`, which gives a lowercase scheme. It only matters if the address ever comes from elsewhere. Adding `i` to the swap's pattern would fix it.

  Evidence: careers-industry/assets/js/sections/events.js:25-26; careers-industry-core/inc/events/calendar.php:131-133.

### careers-industry/assets/js/sections/expo-live.js

- `focusBack`, **bug, fixed** (`expo-live-focus-back-wrong-button`, found batch 2 (Expo)): After a redraw, focus can land on the wrong button. `focusOf` sees no difference between buttons told apart by `data-pkg`, `data-i`, `data-v`, `data-item` or `data-do`.

  For example, pressing the Talks filter chip moves focus back to All, the first `expo-pfilter` button, because none of the chips has a `data-id`. Pressing Decline on a signed-in invitee's invitation moves focus to Accept, which has the same `data-action` and `data-id`.

  Evidence: careers-industry/assets/js/sections/expo-live.js:93, 100 (focusOf records only data-action and data-id); buttons without data-id at 164, 233, 315-316, 588, 591, 621-622, 654, 735; Accept and Decline share data-action and data-id at 848-849.
- `loadMe`, **bug, fixed** (`expo-live-loadme-drawall-loop`, found batch 2 (Expo)): When `GET /expo/me` fails, `loadMe` and `drawAll` keep calling each other, and the tab can freeze.

  The guard at line 79 doesn't check `X.failed`. After a failed answer, the `.then` at line 82 calls `drawAll`. That calls the drawing function of every Program, My Expo, Program Pitch and Panel invitations box on the page: `progInner` (613), `myInner` (670, 681), `pitchInner` (770) and `panelInner` (859, 864). Each of them calls `loadMe` again. With `X.again` false, `A.expoMe` hands back the same rejected `ME_ONCE` promise (75), so the cycle repeats as microtasks and never yields to the browser. With `X.again` true (after any change), each pass sends a new request instead. It needs one of those four boxes on the page. `regInner`, `statusInner` and the other boxes don't call `loadMe` from inside `drawAll`.

  Evidence: careers-industry/assets/js/sections/expo-live.js:75, 78-83, 108-121, 613, 670, 681, 770, 859, 864.
- `panelLink`, **bug, fixed** (`expo-live-panel-link-error-loses-invite`, found batch 2 (Expo)): Answering a Panel invitation from its link can fail for a reason other than an answer already given. Then the invitation and its button disappear, and the link has already left the address.

  A network failure or a 429 shows only the message. Nothing clears `PN.err`. The address no longer holds `panel`, `do` and `sig`, so reloading shows nothing from the link. A signed-in invitee who takes part may still see the invitation among their open ones (`panelMine`). Anyone else has to open the email link again.

  Evidence: careers-industry/assets/js/sections/expo-live.js:1138 (the click handler sets PN.err), 822 (panelLink then shows only PN.err), 809 (loadPanel never reloads once PN.err is set), 813 (dropPanelFromUrl already ran).
- `sendSurvey`, **bug, fixed** (`expo-live-survey-error-focus-greeting`, found batch 2 (Expo)): When sending fails without a refused field (a network error or a 429), focus moves to the survey's greeting, not to the error message.

  The error has `role="alert"`, so a screen reader still reads it out. Focus, though, lands on the greeting above the questions.

  Evidence: careers-industry/assets/js/sections/expo-live.js:997 (falls back to '.expo-sv-box [role=status], .expo-sv-box .expo-line'), 943 (the greeting is p.expo-line.expo-sv-hi, first in the box), 946 (the error is p.err after the questions).

### careers-industry/assets/js/sections/home.js

- `homeFinder`, **bug, fixed** (`home-finder-placeholder-overwritten`, found batch 6 (theme JavaScript)): Staff can change the hero search box's placeholder wording (`Home|Hero › Finder placeholder`), but visitors never see it: site.js's `typewriter` writes its own examples over it as soon as the page is drawn.

  The key is listed in `careers-industry/inc/site-text.json` (line 974), so the block editor offers it for editing, but a change to it has no visible effect for visitors. The T wording shows only while `step()` holds back, for example when the tab is hidden. Either typewriter should start from, or include, the T wording, or the key should be dropped.

  Evidence: home.js:13 writes `placeholder="' + attr(T('Home|Hero › Finder placeholder', 'Try “credit”')) + '"`. site.js:1202 (`setupWidgets`) runs `typewriter()` whenever `#home-chips` is on the page. typewriter's first `step()` runs at once and sets `input.placeholder = p.slice(0, ci) + …` from its own hard-coded `phrases` (site.js:978, 987). For reduced motion it sets `input.placeholder = 'Try “credit”, “portfolio” or “sponsor”'` (site.js:977). Neither reads the T value.

### careers-industry/assets/js/sections/pathways.js

- `pickLine`, **bug, fixed** (`pathways-pick-line-escaped-twice`, found batch 6 (theme JavaScript)): `pickLine` hands back `T` wording that is already HTML-ready (staff's `<` and `>` turned into `&lt;` and `&gt;`), but both callers treat it as plain text. A changed prompt containing `<` or `>` would show the entity text literally.

  Low stakes: only staff wording with angle brackets is affected, and the default has none. To fix it, don't escape the T branch a second time, or use a plain-text accessor.

  Evidence: pathways.js:52 returns `T('Pathways|Interests › Nothing ticked yet', …)`. site.js:87 `T` applies `plain()` (site.js:80: `v.replace(/</g, '&lt;').replace(/>/g, '&gt;')`) to staff's version, because the default has no tags. pathways.js:86 then writes `esc(pickLine())`, which escapes the `&` again and gives `&amp;lt;`. pathways.js:57 sets `el.textContent = pickLine()`.

### careers-industry/assets/js/sections/review-event.js

- `load`, **bug, fixed** (`review-event-load-aria-busy-false`, found batch 2 (Expo)): The booking box is usually marked `aria-busy="false"` while its answers load: most callers run `draw()` before `load()`, and `load` sets `RS.loading = true` without drawing again.

  `bookingParts` schedules `draw(); load();`, so on the first load `draw` sets `aria-busy` from `RS.loading`, still false, and `load` then sets `loading = true` without drawing. The same order follows a booking or refused booking (`draw(); load();`), a withdrawal, a waitlist change and a signed-in sign-up. Only the filter click calls `load(); draw();` in the order that marks the box busy.

  Evidence: careers-industry/assets/js/sections/review-event.js:264, 272, 279, 325, 330, 357, 361, 381, 483.
- `load`, **bug, fixed** (`review-event-load-filter-race`, found batch 2 (Expo)): A filter click starts a second `load` while one is still out, and whichever answer arrives last becomes `RS.data`, so a slow earlier answer can leave the Reviewers ranked for the previous filter.

  The `rev-filter` click sets `RS.loading = false` and calls `load()` again. `load` guards only against another Review Event's page (`st === RS`), not against an older request for the same one. Each request's `.then` writes `st.data = d`, and the first `Promise.all` to settle sets `loading = false` and draws while the other request is still out. Pressing two area chips quickly can leave the chips showing one filter and the cards ranked for another. A booking, a refused booking, a withdrawal and a waitlist change also reset `loading` before calling `load`.

  Evidence: careers-industry/assets/js/sections/review-event.js:269, 271-279, 307.
- `load`, **bug, fixed** (`review-event-load-token-signed-in-race`, found batch 2 (Expo)): When a signed-in person opens a Reviewer's emailed link, the two requests race: if `GET reviews/<slug>` answers after the token request, `st.data = d` replaces the link's sign-up with the signed-in account's own `mine` (often none).

  With both `A.ME` and `TOK`, `load` sends both requests. The token job does `st.data = st.data || {}; st.data.mine = d.mine;`, but the signed-in job does `st.data = d`, replacing the whole object, and `cic_rev_viewer_data` always puts the signed-in account's own `mine` (`cic_rev_mine`) in that answer. Which sign-up is shown depends on which answer lands last.

  Evidence: careers-industry/assets/js/sections/review-event.js:274-278; careers-industry-core/inc/reviews/reviewers.php:856-859.

### careers-industry/assets/js/site.js

- `window.CI_SITE`, **dead-code, fixed** (`site-sec-api-signin-href-twice`, found batch 6 (theme JavaScript)): SEC_API lists `signinHref` twice. The second entry overwrites the first with the same function, so this is harmless.

  Evidence: site.js:424 `signinHref: signinHref,` and site.js:475 `signinHref: signinHref,`
- `window.CI_SITE.PROJECTS`, **bug, fixed** (`community-example-throws-on-empty-projects`, found batch 6 (theme JavaScript)): The Community page's `community.example` section throws when the shared example projects list (`A.PROJECTS`) is empty, because it reads `ex[2]` from `undefined`. The PHP converter for the same section guards against this; the JavaScript doesn't.

  `community.js` has no units in the source index (its sections are anonymous), so this note sits on `PROJECTS`, the list it reads. `var ex = A.PROJECTS.filter(...)[0] || A.PROJECTS[0];` is `undefined` when the list is empty, and `art(ex[2])` then throws a TypeError. Staff can empty the list: it is the shared wording 'Partner with us|Sponsored studios › Example projects' (inc/shared-text.php), the field editor's Remove button has no minimum, and `ci_text_clean` keeps an empty list, which `TD` then uses because it is still an array. `renderSection` has a `try`/`finally` but no `catch`, so on a page made only of sections `render()` stops and the page is not drawn. On a page built from blocks `mountSection` catches the error, logs it and leaves the section as it was. `convert-drawn.php` falls back to `[ '', '', 0 ]` for the same case. `partners.js` and `event-pages.js` map over the list, so an empty list does not break them.

  Evidence: careers-industry/assets/js/sections/community.js:26-27; careers-industry/assets/js/site.js:191,393,1148,1178-1185; careers-industry/assets/js/field-editor.js:85; careers-industry/inc/convert-drawn.php:196-205; careers-industry/inc/shared-text.php:15-18; careers-industry/inc/site-text.php:126-160
- `window.CI_SITE.art`, **bug, fixed** (`site-art-throws-on-bad-picture-style`, found batch 6 (theme JavaScript)): `art(i)` throws when `i` is not 0, 1 or 2: `sets[i]` is undefined, and then `sets[0]` is read from it. Its callers pass staff's 'Picture style (0, 1 or 2)' column, which the field editor lets staff set to any number, so one wrong value stops the section drawing.

  The example projects' third column is a number. The field editor draws a number field (`type="number" step="any"`) with no range, and `ci_text_clean` keeps any int or float, so 3, -1 or 1.5 can be saved. `community.js` (`art(ex[2])`), `partners.js` (`art(p[2])`) and `event-pages.js` (`art(p[2])`, the Exhibitions gallery) pass it straight in. On a page made only of sections the error stops `render()`, so the page is not drawn. On a page built from blocks `mountSection` catches and logs it. Clamping or defaulting the index in `art` would fix all three.

  Evidence: careers-industry/assets/js/site.js:358-365,191; careers-industry/assets/js/field-editor.js:64; careers-industry/inc/site-text.php:137; careers-industry/assets/js/sections/community.js:27; careers-industry/assets/js/sections/partners.js:36; careers-industry/assets/js/sections/event-pages.js:56
- `window.CI_SITE.renderPal`, **bug, fixed** (`site-quick-find-searches-sample-events`, found batch 6 (theme JavaScript)): Quick find's Events group searches the ten sample Events on pages whose facts carry no Events list. ci_front_data sends `events` only for the Event-showing views (home, events, workshops, speakers, exhibitions, reviews, field-trips, expo, alumni) and some section pages. On the jobs, credit or advising pages, EVENTS falls back to the hard-coded samples, so visitors can find Events that don't exist.

  Evidence: site.js:155 `var EVENTS = (CI.events ? CI.events.map(...) : [ ...ten sample rows... ])`; site.js:1613 `['Events', q ? EVENTS.filter(...)`; careers-industry/inc/setup.php:288 `if ( in_array( $view, [ 'home', 'events', 'workshops', 'speakers', 'exhibitions', 'reviews', 'field-trips', 'expo', 'alumni' ], true ) || ...) { $data['events'] = ...`
- `window.CI_SITE.renderPal.go~3`, **bug, fixed** (`site-quick-find-job-on-block-page-loses-query`, found batch 6 (theme JavaScript)): On a job board page built from blocks, choosing a role in Quick find doesn't open its drawer. `current` is set only by render() (pages made only of sections), so this goes to `/jobs?q=title`. On that page mount()'s blocks path never reads `?q=`, so the search box stays empty.

  Evidence: site.js:1612 `go: function () { if (current === 'jobs') openDrawer(j.id); else location.href = routeUrl('jobs') + '?q=' + encodeURIComponent(j.title); }`. mount's ci-native branch (1382-1399) never sets `current` or `S.jq`; only the later path does: `if (QS.get('q') && r === 'jobs') S.jq = QS.get('q');`.
- `window.CI_SITE.renderSP`, **bug, fixed** (`site-sp-card-animation-rgin-missing`, found batch 7 (theme styles, data, templates and patterns)): The past student portfolio cards (`.sp-card`) name the animation `rgIn`, but `@keyframes rgIn` is defined nowhere, so the cards appear without their entrance animation.

  `site.css` has no units, so this note sits on the function that draws the cards. `guide.css` has `@keyframes rdIn`, a different name. The reduced-motion rule `.sp-card { animation: none; }` at site.css:223 therefore cancels nothing.

  Evidence: careers-industry/assets/css/site.css:212 `.sp-card { … animation: rgIn .5s var(--ease) both; }`; `grep -rn rgIn careers-industry careers-industry-core` finds only that line; renderSP (site.js:639, :648) prints `class="sp-card"`.
- `window.CI_SITE.trackJob`, **bug, fixed** (`site-track-job-already-there-leaves-button-off`, found batch 6 (theme JavaScript)): When the role is already in the tracker, trackJob shows a toast and returns, but never turns the Track application button back on. The button stays disabled until the page reloads.

  Evidence: site.js:269 `if (btn) btn.disabled = true;`; site.js:272 `if (apps.some(function (a) { return a.key === j.key; })) { toast(TR('Messages|Tracker › Already there', 'Already in your tracker.')); return; }`. Only the `.catch` (280) sets `btn.disabled = false`.

### careers-industry/inc/blocks.php

- `ci_render_view`, **bug, fixed** (`site-css-title-weights-not-light`, found batch 7 (theme styles, data, templates and patterns)): The title weight rules contradict their comment: every h1, h2 and h3 inside `main#view`, the large titles included (`.hero h1`, `.phead h1`, `.band h2`, `.start h2`, `.pw-h h2`, `.done h2`…), ends up weight 500, not light (300).

  `site.css` has no units, so this note sits on the function that prints `main#view`. Both rules use `!important`, so specificity decides. `#view :is(h1, h2, h3):not(.rd-page *)` is (1,1,1); `:is(.hero h1, .phead h1, …, .meter .pnum, .filters .big-count, …)` takes its most specific argument, (0,2,0). So the 500 rule wins for every heading drawn in `#view` (`ci_render_view`, `ci_render_page_area`, `event-page.php` and `pathway-page.php` all print `<main id="view">`). Only the non-heading items in the second list (`.nu-d`, `.meter .pnum`, `.tile .num`, `.ev .day`, `.xh-t`, `.xn`, `.marquee span`…) get 300. The comment at site.css:746 says large titles are light.

  Evidence: careers-industry/assets/css/site.css:746-751; `<main id="view"` in inc/blocks.php:119,121,146,188,191, inc/event-page.php:83,86,89, inc/pathway-page.php:77.

### careers-industry/inc/convert.php

- `ci_conv_page`, **bug, fixed** (`conv-section-numbers-ignore-existing`, found batch 5 (theme PHP)): Section numbers count only top-level `ci/section` blocks that are still whole sections, and a block's existing `num` is ignored, so converting again a page whose earlier numbered sections are already blocks can give a kept section a wrong, repeated number.

  `$sec_n` increases only for a top-level `ci/section` block without `c` whose `s` is in `CI_CONV_SN`; ordinary blocks, features and sections nested in groups are not counted, and the `num` a kept section already carries is overwritten. `ci_conv_can` offers a page built from blocks for conversion again when a whole section on it now has a generator (the 1.29.0 case the screen describes: pages converted before live parts became features). Example: if a credit page was converted when `credit.glance` became blocks with eyebrow `2.1` and `credit.apply` was kept with `num` `2.2`, converting again makes `credit.apply` the first counted section, so its generator gets `$num` `2.1`, the same as the glance above it. By contrast `ci_add_meeting_section` in sections.php also counts numbered sections inside other blocks (by searching their markup for `"s":"…"`). Using the block's own `num` when it has one would keep the numbers. The e2e test only converts fresh section pages, so it doesn't catch this.

  Evidence: careers-industry/inc/convert.php:215, 222-241, 256-258; careers-industry/inc/convert-admin.php:106-115; careers-industry/inc/sections.php:767-775.

### careers-industry/inc/expo-pages.php

- `ci_conv_expo_landing`, **question, fixed** (`expo-landing-defaults-say-tba`, found batch 2 (Expo)): The landing page's default wording still says student registration and partner pricing are "[TBA]", while the converted landing puts the live sign-up right after the students section and the Sponsorship Packages and Table Registration right after the employers section.

  The defaults in `site-text.json` (and the same defaults in `expo.js`, which the converter's `expo.students` and `expo.employers` generators read through the wording keys) are "Registration details for students are [TBA]." and "Pricing and registration [TBA].", with a Request a table button that opens the contact form. `ci_conv_expo_landing` places the students section followed by the sign-up feature, and the employers section in one "Show to" group with the Packages feature, followed by Table Registration. Unless staff edit the wording, the page says pricing is to be announced next to the priced packages. Question for the owner: should the defaults change now that these features exist?

  Evidence: careers-industry/inc/site-text.json:2852, 2893; careers-industry/assets/js/sections/expo.js:29, 34, 36; careers-industry/inc/convert-sections.php:158-175; careers-industry/inc/expo-pages.php:112-113, 125-132.

### careers-industry/inc/guide-layout.php

- `ci_gl_clean_master`, **bug, fixed** (`gl-master-name-substr-bytes`, found batch 5 (theme PHP)): A master's name is cut to 80 bytes with substr, which can split a multi-byte letter (é, ü…) and leave broken UTF-8 in the saved value.

  `mb_substr( …, 0, 80 )` would count letters instead of bytes.

  Evidence: careers-industry/inc/guide-layout.php:279 ($o['name'] = substr( sanitize_text_field( $m['name'] ), 0, 80 );).
- `ci_gl_history`, **bug, fixed** (`guide-history-oldest-200-revisions`, found batch 5 (theme PHP)): The guide's History reads the page's OLDEST 200 revisions, so on a page with more than 200 it never shows the newest versions.

  `wp_get_post_revisions` is asked for `order => ASC`, `posts_per_page => 200`; `get_posts` honors `posts_per_page`, so this returns the first 200 revisions by date. The list is then reversed and cut to 40, so the 40 newest of the oldest 200 are shown. WordPress keeps unlimited revisions unless `WP_POST_REVISIONS` is set. Asking for `DESC` with the limit, then reversing before the dedupe pass, would keep the newest.

  Evidence: careers-industry/inc/guide-layout.php:442-452 (order ASC, posts_per_page 200) and :488 (array_slice( array_reverse( $out ), 0, 40 )).

### careers-industry/inc/menus.php

- `ci_header_groups`, **bug, fixed** (`header-groups-duplicate-keys`, found batch 5 (theme PHP)): Two top-level header menu items whose labels make the same slug get the same group key, so chrome.php prints two panels with the same id and the second button's aria-controls points at the first panel.

  The key is `sanitize_title( $t['label'] )` with no check for repeats; `ci_render_header` uses it in `id="ng-…"` and `aria-controls`. The panels still open (site.js finds each through its `.ng` group, not by id), but the HTML is invalid and assistive technology follows the wrong panel.

  Evidence: careers-industry/inc/menus.php:115; careers-industry/inc/chrome.php:88-89; careers-industry/assets/js/site.js:1126.

### careers-industry/inc/pathway-page.php

- `ci_pathway_page_html`, **bug, fixed** (`pathway-page-radius-token-missing`, found batch 7 (theme styles, data, templates and patterns)): The staff preview notice (`.pp-preview`) and the photo (`.pp-photo`) on a Pathway's or Industry's own page ask for `border-radius: var(--radius)`, but no `--radius` token exists, so both get square corners.

  `site.css` has no units, so this note sits on the function that prints the elements. `tokens.css` defines only `--radius-none`, `--radius-sm`, `--radius-md`, `--radius-lg` and `--radius-pill`; no stylesheet, `theme.json` or script defines `--radius`. A `var()` that names an undefined property with no fallback is invalid at computed-value time, so `border-radius` falls back to its initial value, 0.

  Evidence: careers-industry/assets/css/site.css:241 and :246 (`border-radius: var(--radius)`); careers-industry/assets/css/tokens.css:45-49; `grep -rn -- '--radius:'` over the theme and plugin finds nothing; pathway-page.php:29 prints `<p class="wrap pp-preview">`, :46 prints `<img class="pp-photo">`.

### careers-industry/inc/setup.php

- `ci_local_inter_css`, **bug, fixed** (`editor-canvas-missing-inter-font-face`, found batch 7 (theme styles, data, templates and patterns)): The block editor's canvas never gets Inter Tight's `@font-face` rules, so its text is drawn in Helvetica Neue or Arial rather than the site's text font.

  With both InterTight .woff2 files committed, `--font-sans` ("Inter Tight", "Helvetica Neue", Arial, sans-serif) falls back in the canvas unless the editor's computer has Inter Tight installed. A likely fix: `wp_add_inline_style( 'ci-fonts', ci_local_inter_css() )` in the `enqueue_block_assets` callback when `ci_has_local_inter()`, as `setup.php` does for the site.

  Evidence: setup.php:78 adds ci_local_inter_css() to `ci-fonts` only inside the wp_enqueue_scripts callback, which runs on the site. The canvas gets its styles from add_editor_style (setup.php:14: tokens.css, fonts.css, editor.css) and from the enqueue_block_assets callback in inc/sections.php:565-578. That callback adds fonts.css and ci_tokens_css() but not ci_local_inter_css(), and it loads Google Fonts only when !ci_has_local_inter(). The only other use of ci_local_inter_css is sections.php:548 (CI_ED.fontCss), which editor.js:462 and guide-editor.js:170 write only into their separate preview documents. fonts.css has only Fraunces' rules. A grep for `font-face` in careers-industry/ finds only fonts.css and setup.php.

### careers-industry/inc/shared-text.php

- `ci_shared_borrowed_check`, **bug, fixed** (`shared-borrowed-check-top-level-only`, found batch 5 (theme PHP)): Only top-level `ci/section` blocks are checked, so a borrowing section placed inside a group or columns (which `sections.php` draws since 1.23.0) is not seen: the page doesn't get the owner's edits and the editor doesn't lock or label that wording.

  For example a `home.partners` or `community.example` section placed in a group on a page built from blocks shows its own (normally default) list instead of Partner with us's edited one. The owner side (`ci_shared_text`, `ci_shared_freeze`) uses `ci_page_blocks` and does see nested sections.

  Evidence: shared-text.php:102-106 loops over `ci_parsed_blocks( $post )` (sections.php:407-414: plain `parse_blocks`, top level) without looking at `innerBlocks`; sections.php:366-378 (`ci_section_blocks` recurses into inner blocks) and sections.php:417 (`ci_page_blocks_build` uses it), so such a section is drawn with its own wording; shared-text.php:129-140 adds only what `ci_shared_text_for` returns.

### careers-industry/inc/site-text.php

- `ci_footer_page`, **bug, fixed** (`site-messages-enter-resets-field`, found batch 5 (theme PHP)): Pressing Enter in any wording box on the Site messages screen submits the form with the first "Back to the original" button, so the first field with saved wording is reset to its default along with the save.

  Only happens when at least one field already has saved wording. Making Save the default (for example a hidden default submit button placed first in the form) avoids it; `type="button"` alone would stop the reset button working at all.

  Evidence: site-text.php:298 prints `<button class="button-link" name="ci_reset" value="…">` with no `type`, so it is a submit button that comes before `submit_button( 'Save' )` at :304; HTML's implicit submission clicks the form's first submit button, which sends its name and value; the admin_init code at :238 turns the field whose md5 equals `$_POST['ci_reset']` into `null`, and `ci_text_save` then removes that saved value. The search box (:270) is outside the form, so Enter there does nothing.
- `ci_text_clean`, **bug, fixed** (`text-clean-default-0-warning`, found batch 5 (theme PHP)): When a list is cleaned against a default that is an object with names (not a list), `$default[0]` is read outside the `??`, so PHP 8 raises an "Undefined array key 0" warning for each item.

  Harmless to the result (the item is cleaned against `null`), but it logs warnings. `( $default[0] ?? null )` would avoid it.

  Evidence: site-text.php:150: `$default[ $k ] ?? ( $list && $default ? $default[0] : null )`; the 13 object defaults in site-text.json (the five `Event pages|…` ones, `Resume guide|Industrial Design example`, the portfolio guide examples) are cleaned by `ci_clean_t` (sections.php:290, and :278 for added design types) from block attributes, which an editor or a crafted save can send as a list.
- `ci_text_save`, **bug, fixed** (`text-save-drops-header-footer-keys`, found batch 5 (theme PHP)): Any save on the Site messages screen that changes a field rewrites `ci_site_text` from `ci_text_saved()`, which keeps only keys in the field list, so it deletes the old `Header & footer|…` wording that `parts.php` deliberately leaves in the option for header and footer blocks placed straight in templates customized before 1.24.

  After a staff member saves a change on Site messages, a header or footer block placed straight in a pre-1.24 customized template (with no wording of its own) shows the theme's original wording instead of the wording saved on the old screen.

  Evidence: site-text.php:56 (`array_intersect_key( $o, ci_text_fields() )`), :168 (`$saved = ci_text_saved()`), :205-206 (`if ( $n ) update_option( CI_TEXT_OPT, $saved, true )`); site-text.json has no `Header & footer|` keys (tools/site-text.js:90 only finds literal `ci_t()` calls in chrome.php, pages.php and blocks.php; parts.php:85 builds the key at run time); parts.php:81-85 (`ci_part_text` falls back to `ci_t( 'Header & footer|…' )`), parts.php:161-163 (the moved wording "also stays in the option … for header and footer blocks placed straight in a template customized before 1.24"); sections.php:729-730 (the sections move deliberately keeps only the `Header & footer|` keys); tests/e2e/specs/14-site-parts.spec.js:107 expects those keys to be left in the option.

### dev/wp_shim.php

- `update_post_meta`, **question, fixed** (`shim-update-post-meta-stores-nothing`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The `update_post_meta` stand-in returns true but writes nothing, while `get_post_meta` reads `$GLOBALS['__meta']`, so a value saved through the stand-in can never be read back.

  Not called by a full checks run today.

  Evidence: dev/wp_shim.php:117 (`function update_post_meta() { return true; }`), :90 (get_post_meta reads `$GLOBALS['__meta']`); dev/checks.php:3051 declares its own `delete_post_meta` that does touch `__meta`.

  Fixed: in Bulk actions phase 1 (2026-12-17) `update_post_meta` writes to `$GLOBALS['__meta']` while a check sets `$GLOBALS['__meta_write']`, so the Listed and In the Strip checks read back what `cic_org_set_listed` and `cic_org_set_strip` saved. Without the flag it still writes nothing, so other checks are unchanged.

### tests/e2e/mu-plugins/ci-e2e.php

- `ci_e2e_mail_clear`, **bug, fixed** (`ci-e2e-mail-capture-ignores-lock`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The pre_wp_mail capture ignores the results of GET_LOCK and add_option, so a lock timeout can lose an email while wp_mail still reports success.

  If the 10-second wait times out, the request goes on without the lock, and two requests can read the same ci_e2e_mail_next. WordPress's add_option then either returns false, because the option already exists, or overwrites it through its ON DUPLICATE KEY UPDATE when both pass the existence check. Either way one email is never stored, and a test waiting for it times out rather than failing with a clear cause. The risk is low: the capture holds the lock only for a few quick queries, and playwright.config.js runs one worker. The note is anchored here because the pre_wp_mail closure has no named unit.

  Evidence: tests/e2e/mu-plugins/ci-e2e.php, the pre_wp_mail closure: `$wpdb->get_var( "SELECT GET_LOCK( 'ci_e2e_mail', 10 )" )`, result unused; `add_option( 'ci_e2e_m_' . $i, … )`, return unchecked; then RELEASE_LOCK and `return true`.
- `ci_e2e_mail_list`, **security, fixed** (`ci-e2e-routes-open-behind-home-guard`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): Every /ci-e2e/v1 route's permission is __return_true. The only protection is the guard at the top of the file, and its third check reads the site's home option, not the host a request arrived on.

  A local or development site whose home is localhost but which can be reached from outside (a tunnel, a reverse proxy, or a port bound beyond 127.0.0.1) would open all 102 routes to anyone. They could read every email, including reset and confirmation links (GET /mail), and read the debug log. They could change any account's role and set or return a password (ci-person, expo-kind, pending-account), delete accounts by email (privacy/run) and clear rate limits (/limits). They could also save unfiltered HTML (/event), get signed links (event-rev-seed, expo-surveys, expo-invite) and wipe the Expo tables (expo-seed). Mitigations today: tests/e2e/docker-compose.yml binds the port to 127.0.0.1 only and defines CI_E2E and WP_ENVIRONMENT_TYPE local, and release.yml (its Build zips step) and docs/site/scripts/build-zips.sh zip only careers-industry/ and careers-industry-core/. Nothing checks that the file stays out of a release, and the guard checks neither REMOTE_ADDR nor the request's Host.

  Evidence: tests/e2e/mu-plugins/ci-e2e.php: the guard reads get_option('home') and wp_get_environment_type(); `$open = '__return_true'` at the start of the rest_api_init closure; /debug-log; /limits; /privacy/run (what=delete runs wp_delete_user on any email); /event calls kses_remove_filters(); event-rev-seed returns cic_rev_manage_link; expo-surveys returns cic_sign('expo-survey|…'); /ci-person (as=alumni calls wp_set_password and returns the password); /expo-kind; expo-invite returns cic_sign(cic_expo_invite_data(…)); /pending-account; /expo-seed deletes from every cic_expo_tables() table.

### tests/e2e/specs/07-accessibility.spec.js

- `axe`, **comment-mismatch, fixed** (`a11y-spec-header-last-test`, found Site tour phase 2 (docs close-out)): The comment at the top of `07-accessibility.spec.js` says "The last test is the Site tour's card and panel", but the last test is now the one for the tours of faculty, partners and alumni (axe and the outline's contrast).

  The header has no named unit, so the note sits on `axe`, the first function the Site tour tests name.

  Evidence: the file's first comment; the test "the Site tours for faculty, partners and alumni: axe, and the highlight's outline is 3:1 against its background" comes after "the Site tour's card and panel meet WCAG 2.2 AA, by keyboard, in both themes".

### tests/e2e/specs/22-portfolio-reviews.spec.js

- `subLinks`, **bug, fixed** (`spec22-ci-snapshot-text-check-cannot-fail`, found batch 8b (Checking & shipping: the end-to-end test specs)): "A Review Event page shows its details" checks that the page's HTML doesn't contain `ci-snapshot`, but nothing the theme prints on a front-end page contains that text, so the check can't fail.

  The check means to prove a Review Event's page is never served with the Reviews page's stored snapshot. Checking for `data-snapshot` (and for a filled `.ci-mount`) would test that.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:47 `expect(await res.text()).not.toContain('ci-snapshot')`; careers-industry/inc/blocks.php:119 marks a printed snapshot `data-snapshot="1"`; careers-industry/inc/sections.php:266-267 prints a section's snapshot inside `.ci-mount` with no marker; `grep -rn ci-snapshot careers-industry careers-industry-core` finds only the admin page slug `ci-snapshots` (snapshot.php, convert-admin.php), never printed on a signed-out front-end page. The real guard is `get_query_var( 'ci_rev' ) !== ''` in ci_snapshot_html and ci_snapshot_mount (careers-industry/inc/snapshot.php:192, 202).

### tests/e2e/specs/32-partner-orgs.spec.js

- `staffSet`, **bug, fixed** (`spec32-javascript-link-test-cannot-fail`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test 'the Employers page never draws a javascript: link' cannot fail. The javascript: website never reaches the site data, so the theme's safeUrl guard in partnerCards is never exercised.

  Beta Co is reset (no website), set Listed with staffSet, and then staff save its website as javascript:alert(1). The save refuses that address, so Beta Co keeps no website and the site data never holds a javascript: address. partnerCards and safeUrl never see one, so the page has no 'javascript:' whatever the theme does. To test the theme's guard, the test would need to put a javascript: address into the site data directly, for example through a helper route that writes cic_org_site without the plugin's cleaning.

  Evidence: tests/e2e/specs/32-partner-orgs.spec.js:350-360; careers-industry-core/inc/accounts/org-public.php:33-48 (cic_org_clean_details leaves a javascript: website out of the clean values); careers-industry-core/inc/accounts/orgs.php:305-321 (cic_org_save_public_fields saves only the clean values and flashes 'Website not saved'); careers-industry/assets/js/site.js:28-32,349-351 (safeUrl, partnerCards)

### tests/e2e/specs/38-career-interests.spec.js

- `tick`, **bug, fixed** (`spec38-ci-live-not-reset-in-finally`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "signed out, the page asks you to sign in; faculty, partners, alumni and staff see no ticks" turns accounts live with `ci-live?on=1`. It turns them off again only in its last line, which is not in a `finally`, so a failure in between leaves accounts live on that site for every test that follows.

  The test itself has no name, so the note is filed under `tick`, the nearest named function: it sits in the "Ticking on the Pathways page" group that `tick` serves. Effects: (1) In a full local run (workers: 1, files in name order), spec 39 runs next, and its check at 39-pathway-pages.spec.js:351 that a signed-out visitor gets no `[data-ci-tick]` fails. (2) In CI (retries: 1), Playwright runs a serial file again from the start, and the beforeAll's `ci-reset` does not turn accounts back off, so the retry fails at :312 too. Moving the `?on=0` into a `finally`, as spec 39's snapshot and page-move tests do, or into the afterAll would keep the change inside this test.

  Evidence: tests/e2e/specs/38-career-interests.spec.js:313 posts `ci-live?on=1`; :326 posts `ci-live?on=0` as the test's last line; the afterAll at :32-36 does not reset it; tests/e2e/mu-plugins/ci-e2e.php:2786-2800 (`ci-live`) writes `cic_acct['live']`, and `ci-reset` (:2804-2830) does not touch it. The only other spec that posts `ci-live` is spec 39 (:352 and :355, inside one test). setup.sh and global-setup.js never set `live`. While accounts are live, a signed-out page gets the sign-in link inside `[data-ci-tick]` (careers-industry/assets/js/site.js:493-494).

### tests/e2e/specs/39-pathway-pages.spec.js

- `row`, **bug, fixed** (`spec39-ci-live-not-reset-in-finally`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "signed out, the page offers the sign-in only once accounts are live; nobody else sees a tick" turns accounts live with `ci-live?on=1` and turns them off again with no `finally`. If the check in between fails, accounts stay live on that site.

  The test reads its address with `row`, the nearest named function. Only one check sits between the two posts, so the window is small. Spec 39 is the last file in a run, so the leftover reaches only a CI retry of this file (its check at :351 then fails as well) and any later run on the same site.

  Evidence: tests/e2e/specs/39-pathway-pages.spec.js:352 posts `ci-live?on=1`, :354 checks the sign-in link, :355 posts `ci-live?on=0`; the afterAll at :25-28 runs `pp-reset` and `ci-reset`, and neither touches `cic_acct` (tests/e2e/mu-plugins/ci-e2e.php:2804-2830, :3044-3090).

### tests/e2e/specs/62-site-tour.spec.js

- `signInAs`, **comment-mismatch, fixed** (`site-tour-spec-header-phase-1`, found Site tour phase 2 (docs close-out)): The comment at the top of `62-site-tour.spec.js` still describes phase 1: a student's tour, offered on the student Overview, with "no one else gets any of it", while the file now also tests the tours for faculty, Employer and Community Partners and alumni.

  The header has no named unit, so the note sits on `signInAs`, the file's first function.

  Evidence: the file's first comment ("The Site tour (… phase 1): a student walks …", "It is offered once on the student Overview … no one else gets any of it"); the tests "faculty: two Overview loads send one site_tour_offered" and the group "the tours for faculty, partners and alumni".

### tools/patterns.py

- `btn`, **bug, fixed** (`patterns-buttons-link-to-missing-pages`, found batch 7 (theme styles, data, templates and patterns)): Four stand-in buttons in the theme's patterns link to addresses the theme never makes: `/partner-with-us/` (Navy band, and the Landing page), `/career-advising/` (Promo box; Heading, text and buttons) and `/expo/` twice (Photo hero).

  The links come from the module-level pattern definitions in `tools/patterns.py`, which pass them to `btn`. `ci_page_defs` in `careers-industry/inc/pages.php` gives the real pages the slugs `partners` (/partners/), `advising` (/advising/) and `illinois-design-expo` under `events` (/events/illinois-design-expo/). Nothing in the theme or plugin redirects the old addresses, and `site.js` rewrites only `#` links. The other real links in the same patterns, `/contact/` and `/jobs/`, do match pages, so these look like old addresses rather than deliberate `#` stand-ins. A page made from these patterns keeps a button that leads to a not-found page until staff change its link.

  Evidence: tools/patterns.py:113 (TEXTBTN /career-advising/), :127 (BAND /partner-with-us/), :143 (PROMO /career-advising/), :167 (HERO /expo/ x2); careers-industry/patterns/navy-band.php:21, page-landing.php:138, promo.php:26, text-with-buttons.php:20, photo-hero.php:21,23; careers-industry/inc/pages.php:19 ('advising'), :21 ('partners'), :35 ('expo' => slug 'illinois-design-expo', parent 'events'); careers-industry/assets/js/site.js rewriteLinks (only a[href^="#"]).
