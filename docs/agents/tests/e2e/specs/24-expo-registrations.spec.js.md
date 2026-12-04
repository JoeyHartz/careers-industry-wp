# tests/e2e/specs/24-expo-registrations.spec.js

The end-to-end tests of Table Registrations. One registration per organization, a limited Sponsorship Package never oversold, only an organization's active Members see its registration, logos are checked, and staff confirm, decline, invoice and seat partners on the Expo's screens.

A Partner Organization takes part in the Expo by making a Table Registration: it picks a Sponsorship Package and names the Representatives who staff its table. Staff then confirm it, and a confirmed one makes the organization an Exhibitor. This file holds the end-to-end tests of that, mostly through the plugin's REST API and the staff screens in the WordPress dashboard. The tests on the Expo page itself are in `25-expo-pages.spec.js`.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrationsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrations.spec.mdx`)

Documented: 14. With facts: 14.

## `newContext`

- Id: `tests/e2e/specs/24-expo-registrations.spec.js#newContext`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrationsspec/#fn-newContext` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrations.spec.mdx`)

Opens a new browser context, the browser's version of a fresh private window, and remembers it so it can be closed after the file's last test.

- Called by:
  - `tests/e2e/specs/24-expo-registrations.spec.js#signedIn`
- Writes:
  - global `contexts`: each new browser context, closed by the file's `test.afterAll`

## `signedIn`

- Id: `tests/e2e/specs/24-expo-registrations.spec.js#signedIn`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrationsspec/#fn-signedIn` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrations.spec.mdx`)

Opens a tab in a context of its own and signs a test person in there, and hands the tab back.

- Runs when:
  - test `tests/e2e/specs/24-expo-registrations.spec.js`: almost every test, once per person it acts as, and the `staff screens` group's `test.beforeAll`
- Calls:
  - `tests/e2e/specs/24-expo-registrations.spec.js#newContext`
  - `tests/e2e/helpers.js#login`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `api`

- Id: `tests/e2e/specs/24-expo-registrations.spec.js#api`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrationsspec/#fn-api` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrations.spec.mdx`)

Sends one request to the plugin's REST API as the tab's signed-in person, and hands back its status code and its body.

- Runs when:
  - test `tests/e2e/specs/24-expo-registrations.spec.js`: most tests of the `storage`, `REST` and `logo` groups, and the staff tests that check the partner's side
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `<method> /wp-json/ci/v1/<path>`: from `page.request`, with `X-WP-Nonce`

## `holdExpo`

- Id: `tests/e2e/specs/24-expo-registrations.spec.js#holdExpo`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrationsspec/#fn-holdExpo` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrations.spec.mdx`)

Takes the test Expo's lock through the test site for a few seconds, waits until it is really held, and hands back the hold so the test can wait for it to end.

- Runs when:
  - test `tests/e2e/specs/24-expo-registrations.spec.js`: the tests "two members registering at once…" and "the last limited package goes to one organization"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PK`: `PK.id`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/expo-hold/<PK.id>?secs=<secs>`: not awaited: it answers only when it lets the lock go
  - http `GET /wp-json/ci-e2e/v1/expo-hold/<PK.id>`: again and again for up to 5 seconds, until `held` is true
- Assumes:
  - `secs` is short enough that requests waiting on the lock (up to 10 seconds in `cic_expo_locked`) don't give up.

## `form`

- Id: `tests/e2e/specs/24-expo-registrations.spec.js#form`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrationsspec/#fn-form` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrations.spec.mdx`)

Builds the fields of a simple Table Registration: a package, "UX interns", and one Representative.

- Runs when:
  - test `tests/e2e/specs/24-expo-registrations.spec.js`: tests of the `storage` and `REST` groups that send a registration
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `set`

- Id: `tests/e2e/specs/24-expo-registrations.spec.js#set`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrationsspec/#fn-set` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrations.spec.mdx`)

Makes `alum2` an employer in Acme Labs, revokes that, or takes it away, and hands back whether `alum2` counts as an employer now.

- Runs when:
  - test `tests/e2e/specs/24-expo-registrations.spec.js`: the test "an alum whose employer status is revoked…": `approved`, `revoked`, then `off` in `finally`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/expo-alum-employer?login=alum2&to=employer2&status=<status>`

## `postLogo`

- Id: `tests/e2e/specs/24-expo-registrations.spec.js#postLogo`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrationsspec/#fn-postLogo` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrations.spec.mdx`)

Uploads a file as the organization's logo, as the tab's signed-in person, and hands back the status code and the body.

- Runs when:
  - test `tests/e2e/specs/24-expo-registrations.spec.js`: the `logo` group, and the staff test "a confirmed Exhibitor's logo shows…"
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/expo/registration/logo`: a multipart upload with the file under `logo`, with `X-WP-Nonce`

## `addDays`

- Id: `tests/e2e/specs/24-expo-registrations.spec.js#addDays`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrationsspec/#fn-addDays` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrations.spec.mdx`)

Adds a number of days to a date written as year-month-day, and hands back the new date the same way.

- Runs when:
  - test `tests/e2e/specs/24-expo-registrations.spec.js`: the staff tests "staff create an Expo…" and "an Expo dated in the past by mistake is refused…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)

Known quirks:

- **comment-mismatch, open** (`spec24-last-years-packages-name-wrong`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test named "staff create an Expo, copying last year's packages, move its date and add a package" copies the packages of the seeded current Expo, "Illinois Design Expo (e2e)", 40 days ahead: the file's `expo-seed` call doesn't send `?last_year=1`, so no last year's Expo exists.

  The test itself checks the label "Copy Sponsorship Packages from Illinois Design Expo (e2e)" and the notice "Copied 2 Sponsorship Packages from Illinois Design Expo (e2e)". The name describes what staff would do in real use, not what the test does. The page says so in its test list. Attached to `addDays`, the helper this test uses, because tests are not units.

  Evidence: tests/e2e/specs/24-expo-registrations.spec.js:52,343-358; tests/e2e/mu-plugins/ci-e2e.php:1378-1380,1408-1420

## `submit`

- Id: `tests/e2e/specs/24-expo-registrations.spec.js#submit`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrationsspec/#fn-submit` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrations.spec.mdx`)

Clicks something that sends a form, and waits for the page the form sends the browser back to.

- Runs when:
  - test `tests/e2e/specs/24-expo-registrations.spec.js`: the `staff screens` group, for every staff button
- Called by:
  - `tests/e2e/specs/24-expo-registrations.spec.js#pay`
- Assumes:
  - The click loads a new page; if it doesn't, the wait for navigation times out.

## `bothAcme`

- Id: `tests/e2e/specs/24-expo-registrations.spec.js#bothAcme`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrationsspec/#fn-bothAcme` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrations.spec.mdx`)

Sends the queued emails, then waits for one email with this subject to each of Acme Labs' two Members.

- Runs when:
  - test `tests/e2e/specs/24-expo-registrations.spec.js`: the staff tests after Confirm, invoiced and paid
- Calls:
  - `tests/e2e/helpers.js#runCron`
  - `tests/e2e/helpers.js#waitForMail`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - `employer2` and `employer3` are both approved Members of Acme Labs (the group's `test.beforeAll` puts `employer3` back).

## `acme`

- Id: `tests/e2e/specs/24-expo-registrations.spec.js#acme`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrationsspec/#fn-acme` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrations.spec.mdx`)

Finds Acme Labs' row in the staff screen's table of Table Registrations.

- Runs when:
  - test `tests/e2e/specs/24-expo-registrations.spec.js`: most tests of the `staff screens` group
- Called by:
  - `tests/e2e/specs/24-expo-registrations.spec.js#pay`
- Reads:
  - global `admin`: the staff tab, set by the group's `test.beforeAll`
  - dom `#expo-regs tbody tr`: the row containing "Acme Labs"

## `pay`

- Id: `tests/e2e/specs/24-expo-registrations.spec.js#pay`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrationsspec/#fn-pay` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrations.spec.mdx`)

Picks a payment state in Acme Labs' row and saves it.

- Runs when:
  - test `tests/e2e/specs/24-expo-registrations.spec.js`: the test "staff mark Acme Labs invoiced, then paid…"
- Calls:
  - `tests/e2e/specs/24-expo-registrations.spec.js#acme`
  - `tests/e2e/specs/24-expo-registrations.spec.js#submit`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `admin`: the staff tab, passed to `submit`
- Writes:
  - dom `select[name=pay]`: in Acme Labs' row

## `nonce`

- Id: `tests/e2e/specs/24-expo-registrations.spec.js#nonce`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrationsspec/#fn-nonce` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrations.spec.mdx`)

Reads the security nonce from a form on the staff screen.

- Runs when:
  - test `tests/e2e/specs/24-expo-registrations.spec.js`: the test "an Expo that is over keeps its details and packages…", twice
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `admin`: the staff tab, set by the `staff screens` group's `test.beforeAll`
  - dom `input[name=_wpnonce]`: the first inside the form `sel` names

## `post`

- Id: `tests/e2e/specs/24-expo-registrations.spec.js#post`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrationsspec/#fn-post` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/24-expo-registrations.spec.mdx`)

Posts one of the staff screen's forms by hand, as staff, to the test Expo's screen.

- Runs when:
  - test `tests/e2e/specs/24-expo-registrations.spec.js`: the test "an Expo that is over keeps its details and packages…": `save_package` and `reg_act`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PK`: `PK.id`
  - global `admin`: the staff tab: the form is posted from `admin.request`, with its sign-in
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-events&tab=expo&expo=<PK.id>`: as staff, with `expo`, an empty `view`, and the form's fields; the request follows the handler's redirect back to the screen

Known quirks:

- **question, open** (`spec24-expo-over-text-check-passes-anyway`, found batch 8b (Checking & shipping: the end-to-end test specs)): In "an Expo that is over keeps its details and packages…", the checks that each hand-posted form's answer contains "This Expo is over; its details are kept for reports." pass whether or not the action was refused, because every screen of an Expo that is over prints that sentence in its `#expo-over` notice.

  `cic_expo_admin_expo` echoes `CIC_EXPO_OVER` in `#expo-over` whenever `cic_expo_is_closed( $e )` and the Expo isn't cancelled, and the request follows `cic_expo_admin_actions`' redirect to that screen, so the answer always holds it. Only the checks after `admin.reload()` (no "Too late" package, the declined row still Declined) show that `cic_expo_do_package` and `cic_expo_do_act` refused the forms. Checking the error notice (`.notice-error`) would make the two text checks mean something.

  Evidence: tests/e2e/specs/24-expo-registrations.spec.js:554-561; careers-industry-core/inc/expo/admin.php:989-992, 442-444, 512-514
