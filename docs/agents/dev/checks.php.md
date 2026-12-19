# dev/checks.php

The seventh part of checks.php. The checks added by the audit of accounts, Events, the Expo, the plugin's core and the theme's PHP, the checks the 2026-12-13 audit added among them, the helper that reads a function's text, and the stand-ins those checks need.

Page: `/codebase/checking-and-shipping/dev/checks/audit/` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

Documented: 54. With facts: 50.

## `fn_body`

- Id: `dev/checks.php#fn_body`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-fn_body` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

Hands back the whole text of one top-level function in a file, from `function` to its closing brace, without running it.

- Runs when:
  - call `dev/checks.php`: the text checks all through the file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `$file`
- Assumes:
  - The function starts at the start of a line and ends at the first line that starts with `}`.

## `cic_expo_all`

- Id: `dev/checks.php#cic_expo_all`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-cic_expo_all` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for reading every Expo. It turns the rows the check set up into Expos.

- Runs when:
  - call `dev/checks.php`: stand-in for `careers-industry-core/inc/expo/expos.php#cic_expo_all`, called by the lifted `cic_expo_front` and `cic_expo_current` in the P1 checks
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_row`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['p1_rows']`: the Expo rows the check sets up

## `cic_expo_front_build`

- Id: `dev/checks.php#cic_expo_front_build`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-cic_expo_front_build` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for building the Expo's public data. It counts how many times it was asked, which is what the caching checks need.

- Runs when:
  - call `dev/checks.php`: stand-in for `careers-industry-core/inc/expo/expos.php#cic_expo_front_build`, called by the lifted `cic_expo_front` in the P1 checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['p1_built']`
- Writes:
  - global `$GLOBALS['p1_built']`: one more on every call

## `cic_expo_verified_email`

- Id: `dev/checks.php#cic_expo_verified_email`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-cic_expo_verified_email` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for a person's confirmed email. It always answers the same made-up address.

- Runs when:
  - call `dev/checks.php`: stand-in called by the lifted `cic_expo_who` in the P13 checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Always `p@x.test`.

## `cic_expo_attendee`

- Id: `dev/checks.php#cic_expo_attendee`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-cic_expo_attendee` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for a person's attendee record. It counts each time it is asked and always says the person is attending.

- Runs when:
  - call `dev/checks.php`: stand-in called by the lifted `cic_expo_who` in the P13 checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['who13']`
- Writes:
  - global `$GLOBALS['who13']`: one more on every call: how often a person was worked out

## `cic_expo_member_reg`

- Id: `dev/checks.php#cic_expo_member_reg`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-cic_expo_member_reg` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for a Member's Table Registration. It always answers that there is none.

- Runs when:
  - call `dev/checks.php`: stand-in called by the lifted `cic_expo_who` in the P13 checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Always `null`.

## `cic_expo_roles`

- Id: `dev/checks.php#cic_expo_roles`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-cic_expo_roles` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for a person's roles in the Expo's Program. It always answers none.

- Runs when:
  - call `dev/checks.php`: stand-in called by the lifted `cic_expo_who` in the P13 checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Always `[]`.

## `cic_expo_is_reviewer`

- Id: `dev/checks.php#cic_expo_is_reviewer`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-cic_expo_is_reviewer` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for whether a person is a Reviewer at the Expo. It always answers no.

- Runs when:
  - call `dev/checks.php`: stand-in called by the lifted `cic_expo_who` in the P13 checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Always `false`.

## `user_can`

- Id: `dev/checks.php#user_can`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-user_can` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for WordPress's `user_can`. It says an account can only when a check listed it in `$GLOBALS['__admins']`; otherwise it says it can't.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `user_can`, called by the lifted `cic_expo_who` in the P13 checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Always `false`, for every later check too; `wp_shim.php` has no `user_can`.

## `wp_doing_cron`

- Id: `dev/checks.php#wp_doing_cron`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-wp_doing_cron` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for WordPress's `wp_doing_cron`, which says whether the request is a cron run. It says yes while a check has set `$GLOBALS['__cron']`.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `wp_doing_cron`, called by the lifted `cic_contact_keep_trash` in the Contacts checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `__cron`

## `wp_check_invalid_utf8`

- Id: `dev/checks.php#wp_check_invalid_utf8`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-wp_check_invalid_utf8` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for WordPress's `wp_check_invalid_utf8`, which checks that text is valid UTF-8. With `$strip`, it drops the bytes that aren't, as WordPress does.

- Runs when:
  - test `dev/checks.php`: the touchpoints checks, through the lifted `cic_tp_text`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `wp_generate_password`

- Id: `dev/checks.php#wp_generate_password`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-wp_generate_password` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for WordPress's `wp_generate_password`, which makes a random string. This one uses letters and digits only, whatever `$special` says.

- Runs when:
  - test `dev/checks.php`: the plan templates checks, through the lifted `cic_plan_clean_steps`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_adv_opts`

- Id: `dev/checks.php#cic_adv_opts`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-cic_adv_opts` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for the advising settings. It hands back only the blocked dates, as the check set them.

- Runs when:
  - call `dev/checks.php`: stand-in for `careers-industry-core/inc/advising.php#cic_adv_opts`, called by the lifted `cic_adv_blocked_dates` in the Q2 checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['blk7']`: the blocked-dates text the check sets

## `cic_adv_tz`

- Id: `dev/checks.php#cic_adv_tz`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-cic_adv_tz` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for the advising time zone. It always answers Chicago.

- Runs when:
  - call `dev/checks.php`: stand-in for `careers-industry-core/inc/advising.php#cic_adv_tz`, called by the lifted `cic_adv_blocked_dates` in the Q2 checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Always `America/Chicago`.

## `delete_post_meta`

- Id: `dev/checks.php#delete_post_meta`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-delete_post_meta` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for WordPress's `delete_post_meta`: it removes one value from the post meta a check stored.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `delete_post_meta`, called by the lifted snapshot and converted-page functions in the P3 and Q32 checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['__meta']`: the post meta `wp_shim.php`'s `get_post_meta` reads

## `clean_post_cache`

- Id: `dev/checks.php#clean_post_cache`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-clean_post_cache` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for WordPress's `clean_post_cache`. It does nothing, because there is no cache here.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `clean_post_cache`, called by the lifted `ci_snapshot_put` and `ci_conv_before_put`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Does nothing.

## `wp_insert_post`

- Id: `dev/checks.php#wp_insert_post`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-wp_insert_post` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for WordPress's `wp_insert_post`: it adds a row to the pretend posts table and hands back its new ID.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `wp_insert_post`, called by the lifted `ci_snapshot_put` and `ci_conv_before_put`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$wpdb`: the P3 stand-in's `next`
- Writes:
  - global `$wpdb`: the P3 stand-in's `next` and `rows`
- Assumes:
  - `$GLOBALS['wpdb']` is the P3 stand-in, with `next` and `rows`.

## `wp_delete_post`

- Id: `dev/checks.php#wp_delete_post`
- Page: `/codebase/checking-and-shipping/dev/checks/audit/#fn-wp_delete_post` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/audit.mdx`)

A stand-in for WordPress's `wp_delete_post`: it removes a row from the pretend posts table.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `wp_delete_post`, called by the lifted snapshot and converted-page functions
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$wpdb`: removes the post from the P3 stand-in's `rows`

## `cic_acct_tables`

- Id: `dev/checks.php#cic_acct_tables`
- Page: `/codebase/checking-and-shipping/dev/checks/events/#fn-cic_acct_tables` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/events.mdx`)

A stand-in for the plugin's list of account tables. It names only the sign-up table.

- Runs when:
  - call `dev/checks.php`: stand-in for `careers-industry-core/inc/accounts/core.php#cic_acct_tables`, called by the lifted `cic_signup_get`, `cic_signup_live` and `cic_signup_move_locked`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Names only the `signups` table, as `wp_cic_signups`.

## `cic_event_rev`

- Id: `dev/checks.php#cic_event_rev`
- Page: `/codebase/checking-and-shipping/dev/checks/events/#fn-cic_event_rev` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/events.mdx`)

A stand-in for finding an Event's Review Event. It looks the Event up in a list the check filled in.

- Runs when:
  - call `dev/checks.php`: stand-in for `careers-industry-core/inc/events/booking.php#cic_event_rev`, called by the lifted `cic_event_people`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__rev']`: Review Event rows by Event ID, set by the check

## `cic_event_rev_counts`

- Id: `dev/checks.php#cic_event_rev_counts`
- Page: `/codebase/checking-and-shipping/dev/checks/events/#fn-cic_event_rev_counts` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/events.mdx`)

A stand-in for counting the people of a Review Event. It reads the count from a list the check filled in.

- Runs when:
  - call `dev/checks.php`: stand-in for `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`, called by the lifted `cic_event_people`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__rev_people']`: people counts by Review Event ID, set by the check
- Assumes:
  - Hands back only `people`; the real one has more keys.

## `get_userdata`

- Id: `dev/checks.php#get_userdata`
- Page: `/codebase/checking-and-shipping/dev/checks/events/#fn-get_userdata` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/events.mdx`)

A stand-in for WordPress's `get_userdata`: it finds an account in a list the check filled in.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `get_userdata`, called by the lifted `cic_signup_mail_args` and `cic_account_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__users']`: accounts by ID, set by the check

## `cic_org_is_prospect`

- Id: `dev/checks.php#cic_org_is_prospect`
- Page: `/codebase/checking-and-shipping/dev/checks/expo-and-partners/#fn-cic_org_is_prospect` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/expo-and-partners.mdx`)

A stand-in for the Relationship rule: an Organization is a Prospect when its ID is in `$GLOBALS['__prospects']`.

- Facts: none recorded yet.

## `cic_org_ways_all`

- Id: `dev/checks.php#cic_org_ways_all`
- Page: `/codebase/checking-and-shipping/dev/checks/expo-and-partners/#fn-cic_org_ways_all` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/expo-and-partners.mdx`)

A stand-in for the Ways engaged tags of every Organization. It hands back none.

- Facts: none recorded yet.

## `cic_orgs_all`

- Id: `dev/checks.php#cic_orgs_all`
- Page: `/codebase/checking-and-shipping/dev/checks/expo-and-partners/#fn-cic_orgs_all` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/expo-and-partners.mdx`)

A stand-in for the list of every Organization: five, with IDs 1 to 5 (an employer, a community one, a Prospect, an unlisted one and a draft).

- Facts: none recorded yet.

## `cic_org_details`

- Id: `dev/checks.php#cic_org_details`
- Page: `/codebase/checking-and-shipping/dev/checks/expo-and-partners/#fn-cic_org_details` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/expo-and-partners.mdx`)

A stand-in for an Organization's public details: Listed unless it is 4, In the Strip for 1, 3 and 4.

- Facts: none recorded yet.

## `check`

- Id: `dev/checks.php#check`
- Page: `/codebase/checking-and-shipping/dev/checks/harness/#fn-check` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/harness.mdx`)

Counts one check. When it failed, it also counts a failure and prints `FAIL` and the check's label.

- Runs when:
  - call `dev/checks.php`: once for every check, from the file's top level
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$fails`
  - global `$n`
- Writes:
  - global `$fails`: one more when `$ok` is false
  - global `$n`: one more on every call
- Sends:
  - output `FAIL  <label>`: printed only when `$ok` is false
- Assumes:
  - `$ok` is read as true or false, so any value PHP reads as true passes.

Known quirks:

- **comment-mismatch, open** (`checks-fail-on-deprecations`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The file's comments and developing.md say a PHP warning or notice fails the run. The handler counts every message `error_reporting()` includes (E_ALL), so deprecation messages fail it too.

  This matters on a newer PHP. A function deprecated in a later version would fail CI on that version, with a `FAIL  PHP:` line. That may be wanted, but the comments should say so. Unit chosen because the handler is top-level code, and `check` is the other thing that adds to `$fails`.

  Evidence: dev/checks.php:3 and :11 say "any PHP warning or notice". dev/checks.php:12 sets error_reporting( E_ALL ), and :13's handler adds to $fails for any $no that error_reporting() includes. docs/developing.md:27 and docs/developing/audit-fixes.md:11 repeat "warning or notice".

## `lift`

- Id: `dev/checks.php#lift`
- Page: `/codebase/checking-and-shipping/dev/checks/harness/#fn-lift` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/harness.mdx`)

Copies one top-level function out of a file by its name and runs its code, so the function exists in this run. It refuses when a function of that name already came from somewhere else.

- Runs when:
  - call `dev/checks.php`: before each group of checks, once per function it needs
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `$file`: the plugin or theme file the function is copied from
  - global `$lifted`: static: each lifted name, lowercase, and its file
- Writes:
  - global `$lifted`: static
  - other `the run's functions`: `eval` declares the function
- Assumes:
  - The function is written at the very start of a line (`function name(`), so it is top-level.
  - No `{` or `}` inside a string or comment of the function throws the brace count off.
  - Throws `RuntimeException` when the name isn't found, or when a function of that name already came from another file; where the call is not inside a `try`, the run stops before its summary; many groups wrap `lift` in `try { … } catch` and count one failed check instead.

Known quirks:

- **dead-code, open** (`checks-lift-repeats`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): Eleven functions are lifted more than once from the same file. Each later lift returns at once and does nothing.

  Harmless. Each later group re-lists what it needs, which may be meant to keep the groups readable on their own. But each repeat reads like the first time the function appears, and a reader may think a fresh copy is loaded. A short comment, or dropping the repeats, would make that clear.

  Evidence (as of the 2026-12-13 audit fixes): dev/checks.php:171 and 2780 (cic_client_ip); 270, 1915 and 5280 (cic_ev_tz); 612, 1536 and 6114 (cic_log_label); 772 and 2626 (cic_ics_fold); 827 and 1034 (cic_rev_timing, cic_rev_session_end, cic_rev_same_day); 1592 and 2495 (cic_event_form_values); 1658 and 1916 (cic_event_row); 2403 and 2412 (cic_query_key_name); 5039 and 6202 (cic_tp_text). lift() returns when realpath($from) === realpath($file) (dev/checks.php:25).
- **question, open** (`checks-lift-braces-in-strings`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): lift's brace walk counts `{` and `}` inside strings and comments, so a lone brace in a string of a lifted function would cut it short or run past its end.

  Today an unbalanced brace would give eval a ParseError. Where the lift is inside one of the file's `try { lift( … ); } catch ( Throwable $e )` blocks (e.g. :409, :411, :1945) that becomes a misleading "<name> exists" failure; elsewhere it stops the run before its summary. Either way CI fails rather than passes. Balanced braces in a string are harmless. Walking tokens, as fn_calls does, would remove the limit.

  Evidence: dev/checks.php:31-34 counts every { and } character in the raw text. fn_calls (dev/checks.php:81-94) uses token_get_all and so skips strings. js_fn_src's comment (dev/checks.php:3144) admits the same limit: "no braces in its strings".

## `before`

- Id: `dev/checks.php#before`
- Page: `/codebase/checking-and-shipping/dev/checks/harness/#fn-before` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/harness.mdx`)

Says whether one piece of text comes before another in a string, and only when both are there.

- Runs when:
  - call `dev/checks.php`: the text checks that compare two positions
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Compares first occurrences only.

## `in_order`

- Id: `dev/checks.php#in_order`
- Page: `/codebase/checking-and-shipping/dev/checks/harness/#fn-in_order` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/harness.mdx`)

Says whether a list of positions was all found and each is after the one before.

- Runs when:
  - call `dev/checks.php`: the text checks that need several positions in order
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Fewer than two positions is `false`, and equal positions are not in order.

## `block`

- Id: `dev/checks.php#block`
- Page: `/codebase/checking-and-shipping/dev/checks/harness/#fn-block` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/harness.mdx`)

Cuts one whole block, call or array out of a piece of code: from where it starts through the bracket that closes it.

- Runs when:
  - call `dev/checks.php`: the text checks that look inside one block, call or array
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - `$open` is `{`, `(` or `[`; brackets inside strings or comments are counted too.

## `add_settings_error`

- Id: `dev/checks.php#add_settings_error`
- Page: `/codebase/checking-and-shipping/dev/checks/reviews/#fn-add_settings_error` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/reviews.mdx`)

A stand-in for WordPress's `add_settings_error`: it keeps each settings error in a list a check can read.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `add_settings_error`, called by `cic_analytics_clean` for a bad key
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['__settings_errors']`: one `[ setting, code, message, type ]` per error
- Assumes:
  - Declared only when no `add_settings_error` exists; `wp_shim.php` has none.

## `cic_acting_admin`

- Id: `dev/checks.php#cic_acting_admin`
- Page: `/codebase/checking-and-shipping/dev/checks/reviews/#fn-cic_acting_admin` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/reviews.mdx`)

A stand-in for the plugin's `cic_acting_admin`: it says which Administrator is acting as someone, from a number a check sets.

- Runs when:
  - call `dev/checks.php`: stand-in for the plugin's `cic_acting_admin` (in `inc/accounts/actas.php`), called by `cic_analytics_front_config` and `cic_analytics_who` in the analytics checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__acting']`: the acting Administrator's ID; 0 when unset. The analytics check sets it to 1, then back to 0
- Assumes:
  - Declared only when no `cic_acting_admin` exists; the checks never load `actas.php`.

## `wp_generate_uuid4`

- Id: `dev/checks.php#wp_generate_uuid4`
- Page: `/codebase/checking-and-shipping/dev/checks/reviews/#fn-wp_generate_uuid4` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/reviews.mdx`)

A stand-in for WordPress's `wp_generate_uuid4`: it hands back `u-1`, `u-2` and so on, a new one each call.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `wp_generate_uuid4`, called by `cic_analytics_capture` in the `analytics events:` checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Declared only when no `wp_generate_uuid4` exists; hands back `u-1`, `u-2`… from a `static` count.

## `cic_account_tabs`

- Id: `dev/checks.php#cic_account_tabs`
- Page: `/codebase/checking-and-shipping/dev/checks/reviews/#fn-cic_account_tabs` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/reviews.mdx`)

A stand-in for the plugin's `cic_account_tabs`: it counts how often each account is asked for and hands back two tabs that show which call made them.

- Runs when:
  - call `dev/checks.php`: stand-in for the plugin's `cic_account_tabs` (in `inc/accounts/rest.php`), called by `cic_account_tabs_page` lifted for the `account tabs page:` checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['atN']`: how many times each account was asked for
- Assumes:
  - Declared only when no `cic_account_tabs` exists; the checks never load `rest.php` whole.

## `maybe_unserialize`

- Id: `dev/checks.php#maybe_unserialize`
- Page: `/codebase/checking-and-shipping/dev/checks/reviews/#fn-maybe_unserialize` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/reviews.mdx`)

A stand-in for WordPress's `maybe_unserialize`: it turns text PHP's `serialize` wrote back into the value, and leaves anything else as it was.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `maybe_unserialize`, called by `cic_analytics_flush` in the `analytics flush:` checks and by `cic_analytics_forget` and `cic_analytics_erase` in the phase 3 checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Declared only when no `maybe_unserialize` exists; a string `unserialize` can't read comes back unchanged.

## `wp_cache_delete`

- Id: `dev/checks.php#wp_cache_delete`
- Page: `/codebase/checking-and-shipping/dev/checks/reviews/#fn-wp_cache_delete` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/reviews.mdx`)

A stand-in for WordPress's `wp_cache_delete`: it records each cache entry it was asked to clear.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `wp_cache_delete`, called by `cic_analytics_flush` in the `analytics flush:` checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['__cache_del']`: one `[ key, group ]` per call
- Assumes:
  - Declared only when no `wp_cache_delete` exists.

## `wp_remote_post`

- Id: `dev/checks.php#wp_remote_post`
- Page: `/codebase/checking-and-shipping/dev/checks/reviews/#fn-wp_remote_post` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/reviews.mdx`)

A stand-in for WordPress's `wp_remote_post`: it records each request instead of sending it, and answers with what the check chose.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `wp_remote_post`, called by `cic_analytics_flush` in the `analytics flush:` checks and by `cic_analytics_erase` in the `analytics erase:` checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__post_res']`: the answer a check chose; code 200 when unset
- Writes:
  - global `$GLOBALS['__posts']`: one `[ url, args ]` per call
- Assumes:
  - Declared only when no `wp_remote_post` exists; sends nothing.

## `wp_schedule_single_event`

- Id: `dev/checks.php#wp_schedule_single_event`
- Page: `/codebase/checking-and-shipping/dev/checks/reviews/#fn-wp_schedule_single_event` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/reviews.mdx`)

A stand-in for WordPress's `wp_schedule_single_event`: it records each one-off job it was asked to schedule.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `wp_schedule_single_event`, called by `cic_analytics_flush` in the `analytics flush:` checks and by `cic_analytics_forget` and `cic_analytics_erase` in the phase 3 checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['__single']`: one `[ time, hook ]` per call
- Assumes:
  - Declared only when no `wp_schedule_single_event` exists.

## `get_user_meta`

- Id: `dev/checks.php#get_user_meta`
- Page: `/codebase/checking-and-shipping/dev/checks/reviews/#fn-get_user_meta` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/reviews.mdx`)

A stand-in for WordPress's `get_user_meta`: it answers one account's value from a list a check fills.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `get_user_meta`, called by `cic_analytics_forget` in the `analytics forget:` checks, and by the relationships code the later checks run
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__um']`: `[ user ID ][ key ]`; `''` when unset
- Assumes:
  - Declared only when no `get_user_meta` exists; answers as the relationships checks' own stand-in does.

## `delete_user_meta`

- Id: `dev/checks.php#delete_user_meta`
- Page: `/codebase/checking-and-shipping/dev/checks/reviews/#fn-delete_user_meta` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/reviews.mdx`)

A stand-in for WordPress's `delete_user_meta`: it removes one account's value from the list `get_user_meta` reads.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `delete_user_meta`, called by `cic_analytics_forget` in the `analytics forget:` checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['__um']`: `[ user ID ][ key ]` removed
- Assumes:
  - Declared only when no `delete_user_meta` exists.

## `cic_log`

- Id: `dev/checks.php#cic_log`
- Page: `/codebase/checking-and-shipping/dev/checks/reviews/#fn-cic_log` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/reviews.mdx`)

A stand-in for the plugin's activity log, `cic_log`: it records each row it was asked to write, exactly as given.

- Runs when:
  - call `dev/checks.php`: stand-in for the plugin's `cic_log`, called by `cic_analytics_forget` and `cic_analytics_erase` in the phase 3 checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['__log']`: one `[ action, subject, detail, actor ]` per call
- Assumes:
  - Declared only when no `cic_log` exists; the checks never lift the real one.

## `ph_ungated`

- Id: `dev/checks.php#ph_ungated`
- Page: `/codebase/checking-and-shipping/dev/checks/reviews/#fn-ph_ungated` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/reviews.mdx`)

Finds each function in a piece of PHP source that makes a request (`wp_remote_`) without testing `cic_analytics_on` before it.

- Runs when:
  - call `dev/checks.php`: the two "analytics gate" checks: once on a made-up source, once on `analytics.php`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `$src`: PHP source text; only functions written at the start of a line, from `function` to the `}` at the start of a line
- Assumes:
  - A function gates its requests when `cic_analytics_on()` appears in its text before its first `wp_remote_`; it doesn't follow calls into other functions.

## `js_fn_src`

- Id: `dev/checks.php#js_fn_src`
- Page: `/codebase/checking-and-shipping/dev/checks/scripts-and-pathways/#fn-js_fn_src` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/scripts-and-pathways.mdx`)

Cuts one JavaScript function out of a script's text, from `function` to its closing brace.

- Runs when:
  - call `dev/checks.php`: the theme-script checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - No brace inside one of the function's strings, comments or regular expressions throws the count off.
  - The pattern allows spaces before `function`, so a nested function is found too, despite the comment's "top-level".

Known quirks:

- **comment-mismatch, open** (`checks-js-fn-src-not-top-level`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The comment says the helper finds a top-level `function name(`, but its pattern allows leading spaces, so it finds nested functions too. The site.js functions it is used on are nested.

  The code works as the checks need it to. Only the comment is wrong. Because the pattern allows nested functions, two functions with the same name at different depths in one script would both match, and the first in the file would be taken.

  Evidence: dev/checks.php:3144-3145: the comment says "a top-level `function name(`", and the pattern is `'/^\s*function ' . preg_quote( $name, '/' ) . '\s*\(/m'`. Targets are indented inside other code: careers-industry/assets/js/site.js:28 (safeUrl), :239 (savedLoad), :256 (signinBack), :1631 (trapTab).

## `js_run`

- Id: `dev/checks.php#js_run`
- Page: `/codebase/checking-and-shipping/dev/checks/scripts-and-pathways/#fn-js_run` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/scripts-and-pathways.mdx`)

Runs a piece of JavaScript with Node.js and hands back the one value it printed, read from its JSON. It hands back `null` when Node.js can't run.

- Runs when:
  - call `dev/checks.php`: the theme-script and Career Interests checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `Node.js's output`: decoded from JSON; its error output is never read
- Sends:
  - other `node -`: starts Node.js and writes `$code` to its input
- Assumes:
  - `node` is on the path; without it the answer is `null`.
  - The code prints exactly one JSON value.

Known quirks:

- **question, open** (`checks-js-run-drops-stderr`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): js_run never reads Node.js's error output, so a script that throws shows up only as a `null` answer and a bare "node ran …" failure.

  When a check fails, the reason (a syntax error in the cut-out function, say) is lost. Printing the error output when decoding fails would make the failure clear. Reading stdout to the end before stderr could also stall if Node.js ever wrote more to stderr than the pipe holds, though the current scripts print little.

  Evidence: dev/checks.php:3154 opens three pipes. :3158 reads only $pipes[1]. :3159 closes $pipes[2] unread. The inline copy at :843-850 for ciShowMatch() does the same.

## `ci_copy_expect_at`

- Id: `dev/checks.php#ci_copy_expect_at`
- Page: `/codebase/checking-and-shipping/dev/checks/scripts-and-pathways/#fn-ci_copy_expect_at` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/scripts-and-pathways.mdx`)

Reads one value out of a wording default by following a path of list places and object names, or hands back `null` when a step isn't there.

- Runs when:
  - call `dev/checks.php`: `$ci_copy_expect`, once per row of a page's copy expectations, and the helper's own self-test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - A row's wanted value is never `null`, so a path that leads nowhere always fails its check.

## `ci_pattern_stale_headings`

- Id: `dev/checks.php#ci_pattern_stale_headings`
- Page: `/codebase/checking-and-shipping/dev/checks/scripts-and-pathways/#fn-ci_pattern_stale_headings` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/scripts-and-pathways.mdx`)

Lists the headings in a page pattern that are no longer any of a page's wording defaults, so a pattern can't keep a heading the page has changed.

- Runs when:
  - call `dev/checks.php`: the copy expectations, once on `patterns/page-expo.php`, and twice in its own self-tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `$html`: the pattern's text
  - global `$ci_copy_def`: every default by its key, passed in as `$defaults`
- Assumes:
  - A heading matches a default only when its text, with entities decoded and spaces trimmed, is exactly a string in that page's defaults.
  - Only `<h2>` headings are compared; eyebrows and paragraphs aren't.

## `cic_org_list_requests`

- Id: `dev/checks.php#cic_org_list_requests`
- Page: `/codebase/checking-and-shipping/dev/checks/scripts-and-pathways/#fn-cic_org_list_requests` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/scripts-and-pathways.mdx`)

A stand-in for the waiting requests to be listed: whatever a check put in `$GLOBALS['__sl_req']`.

- Runs when:
  - test `dev/checks.php`: the `listed:` and `strip:` checks, through the lifted `cic_org_set_listed` and `cic_org_set_strip`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__sl_req']`

## `cic_org_list_blocked`

- Id: `dev/checks.php#cic_org_list_blocked`
- Page: `/codebase/checking-and-shipping/dev/checks/scripts-and-pathways/#fn-cic_org_list_blocked` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/scripts-and-pathways.mdx`)

A stand-in for why a request can't be approved yet: the words a check set for that ID.

- Runs when:
  - test `dev/checks.php`: the `listed:` and `strip:` checks, through the lifted `cic_org_set_listed` and `cic_org_set_strip`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__sl_blocked']`

## `cic_org_list_decide`

- Id: `dev/checks.php#cic_org_list_decide`
- Page: `/codebase/checking-and-shipping/dev/checks/scripts-and-pathways/#fn-cic_org_list_decide` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/scripts-and-pathways.mdx`)

A stand-in for approving or declining a request: it records the call and hands back what a check chose.

- Runs when:
  - test `dev/checks.php`: the `listed:` and `strip:` checks, through the lifted `cic_org_set_listed` and `cic_org_set_strip`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__sl_decide_ret']`
- Writes:
  - global `$GLOBALS['__sl_decide']`

## `cic_bust_site_data`

- Id: `dev/checks.php#cic_bust_site_data`
- Page: `/codebase/checking-and-shipping/dev/checks/scripts-and-pathways/#fn-cic_bust_site_data` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/scripts-and-pathways.mdx`)

A stand-in for rebuilding the public data: it counts the calls.

- Runs when:
  - test `dev/checks.php`: the `listed:` and `strip:` checks, through the lifted `cic_org_set_listed` and `cic_org_set_strip`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['__sl_bust']`

## `inline_script_calls`

- Id: `dev/checks.php#inline_script_calls`
- Page: `/codebase/checking-and-shipping/dev/checks/site-wide/#fn-inline_script_calls` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/site-wide.mdx`)

Finds every `wp_add_inline_script` call in a file, each with the line it is on.

- Runs when:
  - call `dev/checks.php`: the inline JSON check, once per PHP file in the theme's `inc/`
- Calls:
  - `dev/checks.php#fn_calls`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `fn_calls`

- Id: `dev/checks.php#fn_calls`
- Page: `/codebase/checking-and-shipping/dev/checks/site-wide/#fn-fn_calls` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/site-wide.mdx`)

Finds every call of a named function in a PHP file and hands back each call's arguments as written, with its line number.

- Runs when:
  - call `dev/checks.php`: the sign-up email checks, for each `cic_email_def` call in `accounts/signups.php`
- Called by:
  - `dev/checks.php#inline_script_calls`
- Reads:
  - file `$file`
- Assumes:
  - Any plain name equal to `$name` counts, including a method call or the function's own definition.
  - The name is followed by its argument list in brackets.

## `add_option`

- Id: `dev/checks.php#add_option`
- Page: `/codebase/checking-and-shipping/dev/checks/site-wide/#fn-add_option` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/site-wide.mdx`)

A stand-in for WordPress's `add_option`: it adds an option only when there is no option of that name yet, and refuses every one while a check asks it to.

- Runs when:
  - call `dev/checks.php`: stand-in for WordPress's `add_option`, called by the lifted `cic_lock` in its option-row fallback, and by `cic_analytics_capture` and `cic_analytics_forget` in the analytics checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__opt']`: the options `wp_shim.php` keeps
- Writes:
  - global `$GLOBALS['__opt']`: only when the name isn't there yet and `$GLOBALS['__add_fail']` isn't set
- Assumes:
  - Declared only when no `add_option` exists; `wp_shim.php` has none.
