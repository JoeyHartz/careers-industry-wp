# careers-industry-core/inc/accounts/site-tour.php

The Site tour's rules on the server - who is offered which tour, its stops, the one setting it keeps for each account, what the theme hands the page, and the REST route that records each step and sends its PostHog event.

The Site tour is a short guided walk through the site for a new account: a panel beside each part of the site that says what it is for, with Next, Back and Exit tour. Every Approved account a person signs up as has one: students, faculty, Employer Partners, Community Partners and alumni, each with their own tour of up to seven stops. A student's goes through their account, Jobs, Applications, Events, Advising, the resume guide and Pathways; the others' are listed under `cic_site_tour_stops`.

Page: `/codebase/careers-industry-core/inc/accounts/site-tour/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/site-tour.mdx`)

Documented: 7. With facts: 7.

## `cic_site_tour_role_for`

- Id: `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_role_for`
- Page: `/codebase/careers-industry-core/inc/accounts/site-tour/#fn-cic_site_tour_role_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/site-tour.mdx`)

The rule for who gets a Site tour, with no WordPress in it: an Approved account of a kind that has a tour, when it isn't an Administrator and nobody is acting as it.

- Runs when:
  - test `dev/checks.php`: the `site tour role:` checks
- Called by:
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_role`
- Assumes:
  - PURE. Hands back `$kind` only when the account isn't an Administrator, nobody is acting as it, its status is `approved` and its kind is in `CIC_SITE_TOUR_ROLES` (`student`, `faculty`, `employer`, `community`, `alumni`); else `''`.

## `cic_site_tour_role`

- Id: `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_role`
- Page: `/codebase/careers-industry-core/inc/accounts/site-tour/#fn-cic_site_tour_role` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/site-tour.mdx`)

The Site tour for one account, by user ID: its kind when it has a tour, or `''`.

- Runs when:
  - rest `POST /ci/v1/me/site-tour`: the route's closure in this file, for the person signed in, before it reads the body
  - test `dev/checks.php`: reads its code: acting counts only when `$uid === get_current_user_id()`
  - test `tests/e2e/specs/62-site-tour.spec.js`: no tour for the Administrator, an Administrator acting as a student or a pending student; each other kind is offered its own
- Calls:
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_role_for`
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/accounts/core.php#cic_is_admin_user`
  - `careers-industry-core/inc/accounts/actas.php#cic_acting_admin`
- Called by:
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_front`
  - `careers-industry/inc/chrome.php#ci_account_button`
- Reads:
  - other `the account`: `get_userdata( $uid )`
- Assumes:
  - `cic_acting_admin()` reads this browser's sign-in session, so acting is counted only for the person signed in.

## `cic_site_tour_stops`

- Id: `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_stops`
- Page: `/codebase/careers-industry-core/inc/accounts/site-tour/#fn-cic_site_tour_stops` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/site-tour.mdx`)

The stops of a role's tour, in order, by id. `tour.js` knows each stop's page, what to highlight and its words; this decides which stops a person gets.

- Runs when:
  - test `dev/checks.php`: the `site tour stops:` checks
- Called by:
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_front`
- Assumes:
  - PURE. Each role's stops in the design's table order; a stop that opens an account tab is kept only when `$can['tabs']` holds that tab's id (`post` needs `jobs`, `meetings` needs `advising`), and the employer's `expo` only when `$can['expo']` is exactly `true`. A missing key counts as no tabs and no Expo; a role not in the table gets `[]`.
  - The ids match the stop table in the theme's `assets/js/tour.js`, which drops any id it doesn't know.
  - No role has more than 7 stops, the most the route's `stops` accepts.

## `cic_site_tour_expo_open`

- Id: `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_expo_open`
- Page: `/codebase/careers-industry-core/inc/accounts/site-tour/#fn-cic_site_tour_expo_open` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/site-tour.mdx`)

Whether the Employer Partner's tour has its Expo stop: the Expo the pages show now is published and not over, and the Expo page is published.

- Runs when:
  - test `dev/checks.php`: reads its code: the `function_exists` checks, `'published'`, `! cic_expo_is_over( $e )` and `cic_expo_page()`
  - test `tests/e2e/specs/62-site-tour.spec.js`: the employer's Expo stop with a draft Expo, a published one, and a draft again
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_current`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_over`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page`
- Called by:
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_front`
- Reads:
  - table `wp_cic_expo_expos`: through `cic_expo_current()`, remembered for the request
  - option `ci_pages`: through `cic_expo_page()`, for the Expo page
- Assumes:
  - `false` when the Expo part of the plugin isn't loaded.
  - Doesn't look at whether Table Registration is still open.

Known quirks:

- **question, open** (`site-tour-expo-stop-ignores-registration-close`, found Site tour phase 2 (docs close-out)): The Employer Partner's Expo stop stays until the Expo is over, even after Table Registration has closed, while its words say "register your organization's table here" and the comment on `cic_site_tour_stops` calls it "whether the Expo is open to register for".

  `cic_site_tour_expo_open()` checks only that the current Expo is `published`, not over (`cic_expo_is_over()`), and that the Expo page is published; it never reads the registration deadline (`cic_expo_close_ts()`). Between the deadline and the Expo's end, an Employer Partner's tour still sends them to Table registration. The phase 2 plan's Ruling 3 defines the stop's condition as published and not ended, so the code follows the plan; the comment and the stop's sentence say more than that. A comment in `62-site-tour.spec.js` also says "only while an Expo is open to register for".

  Evidence: site-tour.php `cic_site_tour_expo_open` and the docblock of `cic_site_tour_stops`; tour.js `STOPS.employer.expo` (`Site tour|Employer partner › 6 › Text`); expos.php `cic_expo_close_ts`; docs/superpowers/plans/2026-12-19-site-tour-phase-2-tours-for-faculty-partners-and-alumni.md, Ruling 3.

## `cic_site_tour_offer_due`

- Id: `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_offer_due`
- Page: `/codebase/careers-industry-core/inc/accounts/site-tour/#fn-cic_site_tour_offer_due` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/site-tour.mdx`)

Whether Overview still offers a role's tour: yes until the tour was started, finished or turned down for that role.

- Runs when:
  - rest `POST /ci/v1/me/site-tour`: the route's `{ offer }` answer, from the new record
  - test `dev/checks.php`: the `site tour offer:` checks
- Called by:
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_front`
- Assumes:
  - PURE. A record that isn't an array with a string `role`, or is for another role, is due; otherwise due only while `started`, `finished` and `declined` are all 0.

## `cic_site_tour_apply`

- Id: `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_apply`
- Page: `/codebase/careers-industry-core/inc/accounts/site-tour/#fn-cic_site_tour_apply` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/site-tour.mdx`)

Applies one step of the tour to an account's record: hands back the new record, and whether the step should be sent to PostHog as an event.

- Runs when:
  - rest `POST /ci/v1/me/site-tour`: the route's closure, once per accepted step, at `time()`
  - test `dev/checks.php`: the `site tour apply:` checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. An empty record or another role's is replaced by a fresh one offered at `$now`; `offered` is an event only then; `declined`, `started` and `finished` set their time and are events; `exited` changes nothing and is an event; any other action changes nothing and is not.
  - The caller has already refused any action outside the five.

## `cic_site_tour_front`

- Id: `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_front`
- Page: `/codebase/careers-industry-core/inc/accounts/site-tour/#fn-cic_site_tour_front` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/site-tour.mdx`)

What the theme puts on the page as `CI.tour` for one account: the role, the stop ids and whether the offer is due, or `null` when there is no tour.

- Calls:
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_role`
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_stops`
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_expo_open`
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_offer_due`
  - `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`
- Called by:
  - `careers-industry/inc/setup.php#ci_tour_front`
- Reads:
  - user-meta `cic_site_tour`: the tour's record, for `offer`
- Sends:
  - other `CI.tour`: returned: `role`, `stops` and `offer`, or `null`; the theme's `ci_tour_front` adds `css`
- Assumes:
  - `null` for `$uid` 0 or an account with no tour, so the theme loads nothing of the tour.
