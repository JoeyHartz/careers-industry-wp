# careers-industry-core/inc/helpers.php

Small tools the whole plugin shares. Reading feeds from other sites, signed links, limits on how often people can try things, sending email, locks, safe spreadsheet cells, one-time notices and the search box and pages of long staff lists.

Some jobs come up in every feature: sending an email, making a link only its owner can use, stopping a form from being sent a thousand times, making sure two people can't take the last place at once. This file holds one small function for each such job, so every feature does it the same way. The plugin's main file loads it first, before any other file, because the rest use it.

Page: `/codebase/careers-industry-core/inc/helpers/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Documented: 26. With facts: 26.

## `cic_tz`

- Id: `careers-industry-core/inc/helpers.php#cic_tz`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_tz` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Gives a time zone by name, `America/Chicago` unless asked for another, and remembers each one it made.

- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_tz`
- Assumes:
  - An empty name means America/Chicago, not the WordPress site time zone.
  - An unknown name gives America/Chicago, cached under the unknown name.
  - The cache lasts for one request.

## `cic_http_get`

- Id: `careers-industry-core/inc/helpers.php#cic_http_get`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_http_get` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Reads an address on another site, with safe settings: it refuses local addresses, gives up after a set time, and stops reading at 8 megabytes.

- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_fetch`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_read`
  - `careers-industry-core/inc/jobs.php#cic_jobs_fetch`
- Sends:
  - http `GET $url`: with `wp_safe_remote_get`: no local or private addresses, at most 5 redirects, 8 MB at most, a CareersIndustry user agent and the given Accept header
- Assumes:
  - Waits 15 seconds unless told; both callers pass 12.
  - Hands back WordPress's response array or a `WP_Error`; the caller checks the status.

## `cic_feed_copy`

- Id: `careers-industry-core/inc/helpers.php#cic_feed_copy`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_feed_copy` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Hands back a feed's last good copy if it is a copy of this same feed and young enough, or nothing.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_fetch`
  - `careers-industry-core/inc/jobs.php#cic_jobs_fetch`
- Assumes:
  - PURE.
  - A copy without `key` and `time`, with non-array `data`, or for another `key` gives null.
  - A copy exactly `$max` seconds old is still used.

## `cic_sign`

- Id: `careers-industry-core/inc/helpers.php#cic_sign`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_sign` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Makes a signature for some text, a long code that only this site can make, so a link can carry its own proof that the site made it.

- Called by:
  - `careers-industry-core/inc/accounts/files.php#cic_file_url`
  - `careers-industry-core/inc/advising.php#cic_adv_link`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_link`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_optout_link`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_optout_rest_url`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_link`
  - `careers-industry-core/inc/helpers.php#cic_verify`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_portfolio_link`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_link`
- Reads:
  - other `AUTH_KEY and AUTH_SALT`: through `wp_salt( 'auth' )`: the constants in `wp-config.php`, or WordPress's saved `auth_key` and `auth_salt` options when they aren't defined
- Assumes:
  - The same text always gives the same 64-character hex signature; changing the site's salts breaks every signed link already sent.

## `cic_verify`

- Id: `careers-industry-core/inc/helpers.php#cic_verify`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_verify` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Checks that a signature from a link is the one this site would make for the same text.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_sign`
- Called by:
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_optout_find`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_find`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`
- Reads:
  - other `AUTH_KEY and AUTH_SALT`: through `cic_sign`
- Assumes:
  - A signature that isn't a string is refused.
  - Compares in constant time (`hash_equals`).

## `cic_no_store`

- Id: `careers-industry-core/inc/helpers.php#cic_no_store`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_no_store` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Tells the browser, and any server in between, never to keep a copy of this page, because it carries a personal link.

- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_page`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_gate`
  - `careers-industry-core/inc/coming-soon.php#cic_soon_render`
- Sends:
  - header `WordPress no-cache headers`: `nocache_headers`
  - header `Cache-Control: no-cache, must-revalidate, max-age=0, no-store, private`: only when headers are not sent yet
- Assumes:
  - Must run before any output to have any effect.

## `cic_status_line`

- Id: `careers-industry-core/inc/helpers.php#cic_status_line`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_status_line` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Writes a short status line for a staff screen: a tick and the text in green, or a cross and the text in red.

- Runs when:
  - test `dev/checks.php`: the `admin look` check that it carries a class, not a `style`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
  - `careers-industry-core/inc/analytics.php#cic_analytics_settings_form`
  - `careers-industry-core/inc/jobs-trends.php#cic_trends_line`
  - `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`
- Sends:
  - output `<span class="cic-is-ok"> or <span class="cic-is-bad">`: returned, not printed; colored by `admin-ui.css`
- Assumes:
  - PURE apart from escaping. The text is escaped here, so callers print the result as it is.
  - The screen loads `admin-ui.css` (every Careers & Industry screen does), or the line has no color.

## `cic_client_ip`

- Id: `careers-industry-core/inc/helpers.php#cic_client_ip`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_client_ip` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Gives the address of the computer making this request, so limits can count tries per connection.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks: with REMOTE_ADDR set to 192.0.2.2
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_turnstile_check`
  - `careers-industry-core/inc/helpers.php#cic_rate_key`
  - `careers-industry-core/inc/security.php#cic_login_key`
- Reads:
  - request `$_SERVER[REMOTE_ADDR]`
- Assumes:
  - The `cic_client_ip` filter may replace the address; no forwarded header is read here.
  - Never empty: no address gives `x`.

## `cic_rate_key`

- Id: `careers-industry-core/inc/helpers.php#cic_rate_key`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_rate_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Gives the name of the transient that counts tries for one limit: one account's count when an account is given, otherwise this connection's.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_client_ip`
- Called by:
  - `careers-industry-core/inc/helpers.php#cic_rate_ok`
- Reads:
  - request `$_SERVER[REMOTE_ADDR]`: only without `$uid`, through `cic_client_ip`
- Assumes:
  - `cic_rl_<bucket>_u<uid>` per account, `cic_rl_<bucket>_<md5 of the address>` per connection.

## `cic_rate_ok`

- Id: `careers-industry-core/inc/helpers.php#cic_rate_ok`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_rate_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Counts one more try against a limit, and says whether the try may go ahead. It answers `false` once the limit is reached.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_rate_key`
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_bot_check`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_check`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/rest.php#cic_expo_rest_rate`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_optout_find`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_find`
- Reads:
  - transient `cic_rl_<bucket>_…`: the count
- Writes:
  - transient `cic_rl_<bucket>_…`: the count plus one, for `$window` seconds from now
  - option `cic_lock_<md5>`: only on a database without GET_LOCK, through `cic_lock`
- Assumes:
  - Each allowed try sets the count again for a whole `$window`, so the window restarts with every allowed try.
  - A refused try is not counted.
  - When the lock can't be had in 2 seconds the try is refused.

Known quirks:

- **question, open** (`rate-ok-window-restarts-each-try`, found batch 2 (Expo)): Each counted try sets the transient again with the full window, so the count only expires after a whole window with no tries. It doesn't count "N tries in the last window", as the callers' comments say.

  Suppose bad survey links come in from one connection less than an hour apart. Then they add up past 30 even when no hour holds 30 of them. The survey answering page says the count is kept in a transient that lasts an hour, and the facts say "kept for an hour from the last one". `cic_rate_ok` also returns false when its own lock is busy, so a caller can answer 429 below the limit.

  Evidence: cic_rate_ok runs set_transient( $key, $n + 1, $window ) on every try it allows, which restarts the expiry. The docblock of cic_expo_survey_find (survey.php) says "once 30 have failed in an hour the answer is 429".

## `cic_send_cap`

- Id: `careers-industry-core/inc/helpers.php#cic_send_cap`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_send_cap` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Caps how many emails a public form sends to an address someone typed: a few a day to one address, and a larger number a day across the site.

- Called by:
  - `careers-industry-core/inc/accounts/convert.php#cic_pemail_request`
- Reads:
  - transient `cic_sc_<bucket>_<md5 of address and day>`
  - transient `cic_sc_<bucket>_all_<day>`
- Writes:
  - transient `cic_sc_<bucket>_<md5 of address and day>`: a day
  - transient `cic_sc_<bucket>_all_<day>`: a day
- Assumes:
  - Counts only when it answers true.
  - The day is the site's date (`wp_date`), so the counts change name at the site's midnight.
  - No lock: two requests at once can both read the same count.
  - A caller decides what a refusal means: the advising request route refuses the whole request, the other callers skip only the email.

Known quirks:

- **question, open** (`send-cap-counts-without-lock`, found batch 4 (rest of the plugin)): `cic_send_cap` counts without a lock, unlike `cic_rate_ok`, so parallel requests can each read the same count and send past the cap.

  A burst of simultaneous submissions to one address could exceed the per-address cap by the number of requests in flight. The public forms also run cic_rate_ok, so the overshoot is small, but the cap is not strict.

  Evidence: careers-industry-core/inc/helpers.php:122-128 read and write the two transients with no lock. Compare helpers.php:95-111, where cic_rate_ok takes cic_lock first, as its comment at :93 explains.

## `cic_mail`

- Id: `careers-industry-core/inc/helpers.php#cic_mail`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Sends one email from the site: in the site's branded frame, from the address set in Settings, with an optional reply-to address, unsubscribe link and calendar invites.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_mail_unsub_headers`
  - `careers-industry-core/inc/helpers.php#cic_mail_wrap`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_mailq_run`
  - `careers-industry-core/inc/emails.php#cic_email`
- Reads:
  - option `cic_mail_from`: `name` and `email`
- Sends:
  - email `$subject to $to`: through `wp_mail`, as HTML in the branded frame, From the setting or `$args[from]`, with Reply-To, List-Unsubscribe and calendar invites when given
- Assumes:
  - Its `phpmailer_init` code is added for this one email and taken off again after.
  - The envelope sender is set to the From address; with no valid From, WordPress's own is used.
  - `ical_more` keeps only strings, attached as invite-2.ics, invite-3.ics and so on.

## `cic_mail_unsub_headers`

- Id: `careers-industry-core/inc/helpers.php#cic_mail_unsub_headers`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_mail_unsub_headers` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Makes the two headers that let a mail app show a one-click Unsubscribe button, when the unsubscribe address is a plain `https` address.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/helpers.php#cic_mail`
- Assumes:
  - PURE.
  - Only `https://` addresses with no whitespace, `<` or `>` give the two headers; anything else gives none.

## `cic_mail_wrap`

- Id: `careers-industry-core/inc/helpers.php#cic_mail_wrap`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_mail_wrap` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Puts an email's message inside the site's branded frame: a cream background, a white card with an orange top edge, the "Careers & Industry" name, and a dark footer.

- Called by:
  - `careers-industry-core/inc/accounts/external.php#cic_mail_system`
  - `careers-industry-core/inc/emails.php#cic_email_edit_page`
  - `careers-industry-core/inc/helpers.php#cic_mail`
- Assumes:
  - PURE. `$inner` is put in as it is, not escaped.

## `cic_mail_button`

- Id: `careers-industry-core/inc/helpers.php#cic_mail_button`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_mail_button` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Writes a button for an email: a rounded link in dark blue, or in orange for the main one, built so Outlook shows it as a button.

- Called by:
  - `careers-industry-core/inc/emails.php#cic_email_render_text`
- Assumes:
  - PURE apart from escaping.

## `cic_csv_safe`

- Id: `careers-industry-core/inc/helpers.php#cic_csv_safe`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_csv_safe` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Makes one cell of a CSV download safe to open in a spreadsheet: text that starts like a formula gets a `'` in front, so the spreadsheet shows it instead of running it.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_attend_csv`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_csv`
  - `careers-industry-core/inc/expo/day.php#cic_expo_report_csv`
  - `careers-industry-core/inc/expo/schedule.php#cic_expo_schedule_csv`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_csv`
  - `careers-industry-core/inc/relationships/csv.php#cic_csv_write`
- Assumes:
  - PURE.
  - Numbers, null, empty strings and numeric strings pass unchanged; a string starting with = + - @, a tab or a carriage return gets a ' in front.

## `cic_lock`

- Id: `careers-industry-core/inc/helpers.php#cic_lock`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_lock` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Takes a named lock in the database, so only one request at a time can do a piece of work. It waits a few seconds for another request to finish, then gives up.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks: with a stand-in database, both ways
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock_name`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_decide`
  - `careers-industry-core/inc/accounts/external.php#cic_current_pw_check`
  - `careers-industry-core/inc/accounts/external.php#cic_email_code_check`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_move`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_promote_now`
  - `careers-industry-core/inc/advising.php#cic_adv_create`
  - `careers-industry-core/inc/advising.php#cic_adv_set_status`
  - `careers-industry-core/inc/analytics.php#cic_analytics_erase`
  - `careers-industry-core/inc/analytics.php#cic_analytics_flush`
  - `careers-industry-core/inc/analytics.php#cic_analytics_forget`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`
  - `careers-industry-core/inc/helpers.php#cic_rate_ok`
  - `careers-industry-core/inc/pathways.php#cic_pathways_convert`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`
  - `careers-industry-core/inc/relationships/people.php#cic_people_lock`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`
  - `careers-industry-core/inc/security.php#cic_login_limit`
- Reads:
  - other `MySQL GET_LOCK`: a named lock, not a table
  - option `cic_lock_<md5 of name>`: only without GET_LOCK
- Writes:
  - option `cic_lock_<md5 of name>`: only without GET_LOCK: added holding now + 60 seconds, deleted when it has expired
- Assumes:
  - Waits up to `$wait` seconds (5 unless told).
  - On a database without GET_LOCK, tries every tenth of a second; a lock older than a minute is taken over.

## `cic_unlock`

- Id: `careers-industry-core/inc/helpers.php#cic_unlock`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_unlock` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Lets go of a lock `cic_lock` took, so the next request can take it.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock_name`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_decide`
  - `careers-industry-core/inc/accounts/external.php#cic_current_pw_check`
  - `careers-industry-core/inc/accounts/external.php#cic_email_code_check`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cancel`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_move`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_promote_now`
  - `careers-industry-core/inc/advising.php#cic_adv_create`
  - `careers-industry-core/inc/advising.php#cic_adv_set_status`
  - `careers-industry-core/inc/analytics.php#cic_analytics_erase`
  - `careers-industry-core/inc/analytics.php#cic_analytics_flush`
  - `careers-industry-core/inc/analytics.php#cic_analytics_forget`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
  - `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`
  - `careers-industry-core/inc/helpers.php#cic_rate_ok`
  - `careers-industry-core/inc/pathways.php#cic_pathways_convert`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`
  - `careers-industry-core/inc/relationships/people.php#cic_people_create`
  - `careers-industry-core/inc/relationships/people.php#cic_people_erase`
  - `careers-industry-core/inc/relationships/people.php#cic_people_later`
  - `careers-industry-core/inc/relationships/people.php#cic_people_link`
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
  - `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_remind`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`
  - `careers-industry-core/inc/security.php#cic_login_limit`
- Writes:
  - other `MySQL RELEASE_LOCK`: a named lock, not a table
  - option `cic_lock_<md5 of name>`: deleted, whichever way the lock was taken

## `cic_lock_name`

- Id: `careers-industry-core/inc/helpers.php#cic_lock_name`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_lock_name` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Makes a lock's full name for MySQL: the site's table prefix, `cic_`, and the name, cut to 64 characters.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
- Reads:
  - global `$wpdb->prefix`
- Assumes:
  - Cut to 64 characters, MySQL's longest lock name.

## `cic_admin_only_caps`

- Id: `careers-industry-core/inc/helpers.php#cic_admin_only_caps`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_admin_only_caps` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Gives the permissions for a private post type that only Administrators may read or change: every permission WordPress asks for becomes `manage_options`.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. Ten post capabilities map to `manage_options`; `create_posts` maps to `$create`.

## `cic_is_post`

- Id: `careers-industry-core/inc/helpers.php#cic_is_post`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_is_post` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Says whether this request is a POST, a form being sent, rather than a page being opened.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `$_SERVER[REQUEST_METHOD]`: GET when missing

## `cic_flash`

- Id: `careers-industry-core/inc/helpers.php#cic_flash`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_flash` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Saves a notice for the staff member signed in, to show once on the next screen they open: green for done, red for refused, yellow for done with something left to do.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
  - `careers-industry-core/inc/relationships/admin.php#cic_people_run_post`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_start_post`
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_perm_save`
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_settings_save`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_connect_post`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_invite_post`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_not_post`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_told_seen_post`
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_box_save`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
- Writes:
  - transient `cic_flash_<user ID>`: [ success|error|warning, text, html ] for 5 minutes
- Assumes:
  - A second notice before the first is shown replaces it.
  - The `admin_notices` code in this file shows it once and deletes it.

## `cic_flash_back`

- Id: `careers-industry-core/inc/helpers.php#cic_flash_back`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_flash_back` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Sends the browser back to the screen the form came from, and stops.

- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_perm_save`
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_settings_save`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_connect_post`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_invite_post`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_not_post`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_told_seen_post`
- Reads:
  - request `HTTP referer`: through `wp_get_referer`
- Sends:
  - redirect `the referring staff screen, or the staff home`: `wp_safe_redirect`, then exit

## `cic_list_q`

- Id: `careers-industry-core/inc/helpers.php#cic_list_q`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_list_q` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Reads a staff list's page number and search words from the address.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_activity`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
  - `careers-industry-core/inc/helpers.php#cic_list_pager`
  - `careers-industry-core/inc/helpers.php#cic_list_search`
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
- Reads:
  - request `$_GET[paged]`: at least 1
  - request `$_GET[s]`: cleaned and trimmed

## `cic_list_search`

- Id: `careers-industry-core/inc/helpers.php#cic_list_search`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_list_search` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Writes a search box for a staff list, which keeps the screen's other settings (its page, tab and filter) when it is sent.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_list_q`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
- Reads:
  - request `$_GET`: every string value but s, paged and msg, carried as hidden fields
- Assumes:
  - The box always has the id `cic-ls`.
  - Hands back HTML; the caller prints it.

## `cic_list_pager`

- Id: `careers-industry-core/inc/helpers.php#cic_list_pager`
- Page: `/codebase/careers-industry-core/inc/helpers/#fn-cic_list_pager` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/helpers.mdx`)

Writes "12 items · page 2 of 5" with Previous and Next buttons under a staff list, or only the count when everything fits on one page.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_list_q`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_activity`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
- Reads:
  - request `$_GET[paged]`: through `cic_list_q`
- Assumes:
  - One page or fewer shows only the count.
  - From a page past the end, the label shows the last page and Previous links to it.

Known quirks:

- **comment-mismatch, open** (`list-pager-docblock-says-nothing-printed`, found batch 4 (rest of the plugin)): The doc comment says the pager prints "nothing when everything fits on one page", but it then prints a line with the item count ("N items").

  The code prints `<p class="cic-pager description">` with "1 item" or "N items" when there is one page or none.

  Evidence: careers-industry-core/inc/helpers.php:320 (comment) against helpers.php:324-326.
