# careers-industry-core/inc/accounts/actas.php

An Administrator acting on someone's behalf - signing in as their account, a banner the whole time, both names in the log, the things nobody may do this way, and Switch back.

Sometimes a partner emails Industry Relations a job instead of posting it. This file lets an Administrator sign in as that partner's account and post it for them. While they do, a banner sits at the bottom of every page, and every line in the activity log carries both names. A button in the banner, "Switch back", returns them to their own account.

Page: `/codebase/careers-industry-core/inc/accounts/actas/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/actas.mdx`)

Documented: 3. With facts: 3.

## `cic_acting_admin`

- Id: `careers-industry-core/inc/accounts/actas.php#cic_acting_admin`
- Page: `/codebase/careers-industry-core/inc/accounts/actas/#fn-cic_acting_admin` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/actas.mdx`)

Says which Administrator is acting right now, as a user ID, or 0 when nobody is. It reads the answer from the browser's own sign-in session.

- Runs when:
  - hook `init`: the Switch back closure in this file (priority 1), to find the Administrator to return to
  - hook `wp_footer`: the banner closure in this file (priority 99)
  - filter `rest_pre_dispatch`: the closure in this file that refuses seven `ci/v1` routes while acting
  - test `dev/checks.php`: its source is read by the S5 "acting" checks
  - test `tests/e2e/specs/08-security.spec.js`: "acting on someone’s behalf": the banner, the refused routes, and that a `cic_actas` cookie changes nothing
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_role`
  - `careers-industry-core/inc/analytics.php#cic_analytics_front_config`
  - `careers-industry-core/inc/analytics.php#cic_analytics_who`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
- Reads:
  - cookie `wordpress_logged_in_*`: the session token, through `wp_get_session_token`
  - user-meta `session_tokens`: the signed-in session's `cic_actas` key, through `WP_Session_Tokens`
- Assumes:
  - Returns the Administrator's user ID only when the current sign-in session carries `cic_actas`, that ID is not the signed-in user, and that user still has `manage_options`; otherwise 0.
  - It never reads a cookie or user meta named `cic_actas`: the tag lives in the session record, so it ends when the session ends.

## `cic_actas_start`

- Id: `careers-industry-core/inc/accounts/actas.php#cic_actas_start`
- Page: `/codebase/careers-industry-core/inc/accounts/actas/#fn-cic_actas_start` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/actas.mdx`)

Signs the browser in as another account, in a new 4-hour session marked with the Administrator's ID, and logs that it started.

- Runs when:
  - hook `admin_init`: the closure in this file, when an Administrator sends `cic_actas_start` with a valid `cic_actas` nonce
  - test `dev/checks.php`: its source is read by the S5 "acting" checks
  - test `tests/e2e/specs/08-security.spec.js`: "acting on someone’s behalf"
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "an Administrator acting as the student doesn’t see the Review Notes"
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - table `wp_cic_log`: an `acting_start` line about the person, with the Administrator as actor
  - user-meta `session_tokens`: the person's new session, with `cic_actas` set to the Administrator's ID and a 4-hour life (`CIC_ACTAS_HOURS`)
  - global `CIC_EXT_LOGIN`: defined as `true` if not yet defined
  - global `current user`: `wp_set_current_user` to the person, for the rest of the request
- Sends:
  - header `Set-Cookie`: the Administrator's sign-in cookies cleared, then the person's set (not "remember me")
- Assumes:
  - The caller has checked the nonce. It refuses with a `WP_Error` (`cic_actas`) when the one asking lacks `manage_options`, the account doesn't exist, is an Administrator, or is the one asking.
  - It does not look at the account's status: a declined or suspended account is accepted if asked for directly.
  - The Administrator's own session record is not destroyed, only its cookies cleared.

Known quirks:

- **question, open** (`actas-start-ignores-status`, found batch 3 (Accounts)): cic_actas_start doesn't check the account's status, so a crafted form can act as a declined, suspended or removed account; only the button hides it.

  Low risk, since only an Administrator can send it with a valid `cic_actas` nonce, but the rule lives in the screen, not in the function that acts.

  Evidence: careers-industry-core/inc/accounts/actas.php:36 checks `manage_options`, existence, Administrator and self only; admin.php:806-808 shows `cic_actas_button` only for status `approved` or `pending`; the admin_init closure at actas.php:120-134 passes any `cic_actas_start` ID.
- **dead-code, open** (`ext-login-constant-no-effect`, found batch 3 (Accounts)): Defining CIC_EXT_LOGIN in cic_actas_start appears to have no effect: its only reader is external.php's authenticate filter, and wp_set_auth_cookie never runs that filter.

  The same holds for external.php's own definitions in `cic_ext_signin_done` and the `/me/password` route, which also sign in with `wp_set_auth_cookie`. The `authenticate` guard itself still matters for wp-login.php.

  Evidence: careers-industry-core/inc/accounts/actas.php:40-42 `define( 'CIC_EXT_LOGIN', true )`; the only check is external.php:601 inside `add_filter( 'authenticate', … )`; actas.php:53 signs in with `wp_set_auth_cookie`, which applies `attach_session_information` and `auth_cookie_expiration` but not `authenticate`. Nothing in the plugin calls `wp_signon` or `wp_authenticate`. external.php:739-743 (cic_ext_signin_done) and 1409-1411 (/me/password).

## `cic_actas_button`

- Id: `careers-industry-core/inc/accounts/actas.php#cic_actas_button`
- Page: `/codebase/careers-industry-core/inc/accounts/actas/#fn-cic_actas_button` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/actas.mdx`)

Draws the "Act on their behalf" part of a person's page in Accounts: a sentence about what acting means, and the "Act as …" button.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
- Sends:
  - output `Act on their behalf`: a heading, a description and a form with the `cic_actas` nonce and the button `cic_actas_start`
- Assumes:
  - Prints nothing for a missing account or an Administrator. Its caller shows it only for an approved or pending account.

Known quirks:

- **text-mismatch, open** (`actas-blocked-list-incomplete`, found batch 3 (Accounts)): The button's description and the file's top comment name three things nobody can do while acting, but the REST filter refuses seven.

  Staff aren't told that a student's sharing, an alum's public profile, the student information terms and agreeing to the privacy notice and terms can't be changed on someone's behalf either. The e2e test `08-security.spec.js` checks `/me/share`, `/me/public` and `/me/agree` too.

  Evidence: careers-industry-core/inc/accounts/actas.php:140 (and the header comment actas.php:3-6) name the password, two-step verification and deleting the account; actas.php:108 also refuses `/ci/v1/me/share`, `/ci/v1/me/public`, `/ci/v1/me/agree` and `/ci/v1/directory/terms`.
