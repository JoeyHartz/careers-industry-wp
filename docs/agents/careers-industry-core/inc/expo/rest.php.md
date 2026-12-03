# careers-industry-core/inc/expo/rest.php

The Expo's addresses in the site's REST API, under ci/v1/expo, that the theme's scripts call. Small helpers that keep private answers out of caches, ask for a signed-in person, limit how often they write, and find their own registration, pitch or My Expo.

The Expo's pages are drawn by scripts in the browser. Each time one needs data, or a person signs up, registers or answers something, the script sends a request to an address of the site's REST API, and this file sets those addresses up under `/wp-json/ci/v1/`. Each address passes the work to a function in another Expo file, and sends back its answer as JSON.

Page: `/codebase/careers-industry-core/inc/expo/rest/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rest.mdx`)

Documented: 9. With facts: 9.

## `cic_expo_private`

- Id: `careers-industry-core/inc/expo/rest.php#cic_expo_private`
- Page: `/codebase/careers-industry-core/inc/expo/rest/#fn-cic_expo_private` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rest.mdx`)

Wraps an answer about one person or organization in a response that says never to keep it in a cache.

- Runs when:
  - rest `GET /ci/v1/expo/me`: and nearly every other route in this file, from the route callback
  - call `careers-industry-core/inc/expo/reps.php`: the Representative's signed-link route
- Called by:
  - `careers-industry-core/inc/expo/rest.php#cic_expo_private_any`
- Sends:
  - header `Cache-Control: no-store, private`: on the response it makes
  - response `WP_REST_Response`: the data with the given status (200 when left out)

Known quirks:

- **comment-mismatch, open** (`expo-rest-public-route-carries-people`, found batch 2 (Expo)): The file header says the public GET /expo route "carries no people", but its data names the Program's shown presenters and Panelists, with their organizations.

  This is the one route whose answer `cic_expo_private` doesn't mark `no-store, private`, so the note is attached here; the GET /expo closure is not a unit. The data holds no email addresses and no table labels, so the header likely means "no private details". As written, though, it isn't true.

  Evidence: careers-industry-core/inc/expo/rest.php:3: "The public one carries no people". GET /expo (rest.php:99-110) answers cic_expo_front(), and that function's docblock (expos.php:326-328) says "of people only the Program's shown presenters and Panelists by name and organization". The end-to-end test "GET /expo lists the published Workshop with its presenters, and no time or Space" (tests/e2e/specs/28-expo-program.spec.js:396) expects people with names and organizations.

## `cic_expo_private_any`

- Id: `careers-industry-core/inc/expo/rest.php#cic_expo_private_any`
- Page: `/codebase/careers-industry-core/inc/expo/rest/#fn-cic_expo_private_any` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rest.mdx`)

Does the same as `cic_expo_private` for an answer or an error alike, so a refusal is not cached either.

- Runs when:
  - rest `GET /ci/v1/expo/survey`: from the route callback, for the survey or its refusal
  - rest `POST /ci/v1/expo/survey`: from the route callback
  - rest `GET /ci/v1/expo/optout`: from the route callback
  - rest `POST /ci/v1/expo/optout`: from the route callback
- Calls:
  - `careers-industry-core/inc/expo/rest.php#cic_expo_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - header `Cache-Control: no-store, private`: on an answer and on an error alike
  - response `WP_REST_Response`: the data, or the error made into its response by `rest_convert_error_to_response`

## `cic_expo_rest_signed_in`

- Id: `careers-industry-core/inc/expo/rest.php#cic_expo_rest_signed_in`
- Page: `/codebase/careers-industry-core/inc/expo/rest/#fn-cic_expo_rest_signed_in` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rest.mdx`)

The permission callback for the routes that need someone signed in: yes, or 401 "Sign in first."

- Runs when:
  - rest `GET /ci/v1/expo/me`: the permission callback, as for every route in this file except `GET /expo` and the GET and POST of `/expo/panel`, `/expo/survey` and `/expo/optout`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `WP_Error cic_expo_signin 401`: or `true`

Known quirks:

- **comment-mismatch, open** (`expo-rest-signed-in-docblock-signed-links`, found batch 2 (Expo)): The docblock says the signed-in check is for "every route but GET /expo", and the file header says "these routes only ask that someone is signed in". In fact six signed-link routes use `__return_true`.

  Lines 5-6 of the header list the signed links as exceptions to taking IDs from the request, but the header never lists them as exceptions to signing in.

  Evidence: careers-industry-core/inc/expo/rest.php:30 ("Signed in: every route but GET /expo.") and rest.php:7. GET and POST of /expo/panel (484, 493), of /expo/survey (511, 519) and of /expo/optout (541, 549) have 'permission_callback' => '__return_true'.

## `cic_expo_rest_rate`

- Id: `careers-industry-core/inc/expo/rest.php#cic_expo_rest_rate`
- Page: `/codebase/careers-industry-core/inc/expo/rest/#fn-cic_expo_rest_rate` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rest.mdx`)

Counts one change by this person against a shared limit of 30 an hour, or refuses with 429.

- Runs when:
  - rest `POST /ci/v1/expo/registration`: first in the route callback, as in PATCH `/expo/registration`, `/expo/registration/withdraw`, POST and DELETE `/expo/attend`, `/expo/registration/logo`, POST `/expo/pitches`, PATCH `/expo/pitches/(?P<id>\d+)` and its `withdraw`, and `/expo/panel/mine`
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_rate_ok`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - transient `cic_rl_expo_w_u<uid>`: this person's count, through `cic_rate_ok`
- Writes:
  - transient `cic_rl_expo_w_u<uid>`: one more, for an hour, through `cic_rate_ok`
- Sends:
  - response `WP_Error cic_expo_slow 429`: or `true`
- Assumes:
  - One count of 30 an hour is shared by every route that calls it; each call counts whether or not the change then works.

## `cic_expo_rest_my_reg`

- Id: `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`
- Page: `/codebase/careers-industry-core/inc/expo/rest/#fn-cic_expo_rest_my_reg` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rest.mdx`)

Finds the caller's own organization's Table Registration for the current Expo, or says why not.

- Runs when:
  - rest `PATCH /ci/v1/expo/registration`: from the route callback
  - rest `POST /ci/v1/expo/registration/withdraw`: from the route callback
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_current`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can_message`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_for_org`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_expos`: the current Expo, through `cic_expo_current`
  - user-meta `cic_org`: the caller's organization, through `cic_user_org`
  - other `users`: the caller's role and status, through `cic_expo_can`
  - table `wp_cic_expo_regs`: the organization's registration, through `cic_expo_reg_for_org`
- Sends:
  - response `WP_Error cic_expo_none 404, or cic_expo_<code> 403 from `cic_expo_can``: or the registration's row
- Assumes:
  - The organization is always the caller's own, never taken from the request.
  - `''` and `closed` from `cic_expo_can` are let through.

## `cic_expo_rest_attending`

- Id: `careers-industry-core/inc/expo/rest.php#cic_expo_rest_attending`
- Page: `/codebase/careers-industry-core/inc/expo/rest/#fn-cic_expo_rest_attending` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rest.mdx`)

Turns a sign-up's row into what the attend routes answer: whether the person is attending, and since when.

- Runs when:
  - rest `GET /ci/v1/expo/me`: from the route callback
  - rest `POST /ci/v1/expo/attend`: from the route callback
  - rest `DELETE /ci/v1/expo/attend`: from the route callback
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. The row has `status`, and `updated` (UTC, without a zone) when attending; `attending_since` is ISO 8601 or `null`.

## `cic_expo_rest_my_pitch`

- Id: `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_pitch`
- Page: `/codebase/careers-industry-core/inc/expo/rest/#fn-cic_expo_rest_my_pitch` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rest.mdx`)

Finds a pitch by its ID only if it is the caller's own and for the current Expo, or gives 404 "No such pitch."

- Runs when:
  - rest `PATCH /ci/v1/expo/pitches/(?P<id>\d+)`: from the route callback
  - rest `POST /ci/v1/expo/pitches/(?P<id>\d+)/withdraw`: from the route callback
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_current`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_get`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_expos`: the current Expo, through `cic_expo_current`
  - table `wp_cic_expo_pitches`: the pitch, through `cic_expo_pitch_get`
- Sends:
  - response `WP_Error cic_expo_none 404`: the same for someone else's pitch, another Expo's, or none; or the pitch's row

## `cic_expo_rest_taking_part`

- Id: `careers-industry-core/inc/expo/rest.php#cic_expo_rest_taking_part`
- Page: `/codebase/careers-industry-core/inc/expo/rest/#fn-cic_expo_rest_taking_part` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rest.mdx`)

Gives the current Expo when the caller takes part in it, for the My Expo routes, or says why not.

- Runs when:
  - rest `GET /ci/v1/expo/my`: from the route callback
  - rest `GET /ci/v1/expo/my.ics`: from the route callback
  - rest `GET /ci/v1/expo/program-times`: from the route callback
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_current`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_taking_part`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_expos`: the current Expo, through `cic_expo_current`
  - other `whether the person takes part`: through `cic_expo_taking_part`
- Sends:
  - response `WP_Error cic_expo_none 404 or cic_expo_not_taking_part 403`: or the Expo's row

## `cic_expo_rest_body`

- Id: `careers-industry-core/inc/expo/rest.php#cic_expo_rest_body`
- Page: `/codebase/careers-industry-core/inc/expo/rest/#fn-cic_expo_rest_body` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/rest.mdx`)

Reads the request's fields, whether they came as JSON or as a form.

- Runs when:
  - rest `POST /ci/v1/expo/registration`: and every other route in this file that reads fields from the body
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the request's body`: its JSON fields, else its form fields
