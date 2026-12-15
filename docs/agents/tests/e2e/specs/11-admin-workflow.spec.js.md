# tests/e2e/specs/11-admin-workflow.spec.js

The end-to-end tests of staff's everyday screens in wp-admin. Inquiries get a status, advising buttons report once, weekly hours use time pickers, partners are approved in bulk, and Expertise Areas are edited in Settings.

This file holds seven end-to-end tests of the screens Careers staff use every day in the dashboard (wp-admin). Each one signs in as the test Administrator, uses a screen the way staff would, and checks what the screen shows next. Together they check that inquiries can be tracked, that a button pressed once does its work once, that the weekly advising hours can be set with time pickers, that several partners can be approved at once, and that the list of Expertise Areas can be edited.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/11-admin-workflowspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/11-admin-workflow.spec.mdx`)

Documented: 3. With facts: 3.

## `clearMailFor`

- Id: `tests/e2e/specs/11-admin-workflow.spec.js#clearMailFor`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/11-admin-workflowspec/#fn-clearMailFor` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/11-admin-workflow.spec.mdx`)

Empties the test site's caught email, the same way the shared helper `clearMail` does.

- Runs when:
  - test `tests/e2e/specs/11-admin-workflow.spec.js`: the test "an action in wp-admin reports once, and refreshing the page doesn’t repeat it"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `DELETE /wp-json/ci-e2e/v1/mail`

Known quirks:

- **question, open** (`spec11-clearmailfor-duplicates-clearmail`, found batch 8b (Checking & shipping: the end-to-end test specs)): clearMailFor duplicates the clearMail helper the file already imports.

  Evidence: tests/e2e/specs/11-admin-workflow.spec.js:3 imports clearMail from ../helpers; line 51 defines clearMailFor sending the same DELETE /wp-json/ci-e2e/v1/mail; it is used once, at line 46.

## `day`

- Id: `tests/e2e/specs/11-admin-workflow.spec.js#day`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/11-admin-workflowspec/#fn-day` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/11-admin-workflow.spec.mdx`)

Finds one weekday's row on the advising settings form: the cell around that day's hours box.

- Runs when:
  - test `tests/e2e/specs/11-admin-workflow.spec.js`: the test "weekly advising hours are set with time pickers and saved in the same format"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `input[name="cic_adv[hours][n]"]`: and its parent, where the time pickers are
- Assumes:
  - The settings screen's script puts each day's time pickers in the same parent as the hidden hours box.

## `readyPartner`

- Id: `tests/e2e/specs/11-admin-workflow.spec.js#readyPartner`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/11-admin-workflowspec/#fn-readyPartner` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/11-admin-workflow.spec.mdx`)

Makes a new employer partner who has signed up, confirmed their email and set up two-step sign-in, so they are waiting for staff to review them, and hands back their email address.

- Runs when:
  - test `tests/e2e/specs/11-admin-workflow.spec.js`: the test "several partners are approved at once, each with the choices on their row", once per partner
- Calls:
  - `tests/e2e/helpers.js#waitForMail`
  - `tests/e2e/helpers.js#linkIn`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/auth/join`: as an employer partner; expects 201
  - http `POST the cic_verify= link`: from the confirmation email; the POST the "Confirm my email" button sends, since a GET only asks
  - http `POST /wp-json/ci/v1/auth/signin`
  - http `POST /wp-json/ci/v1/auth/setup`: `method: email`
  - http `POST /wp-json/ci/v1/auth/setup/confirm`: the six-digit code from the email's subject; expects 200
  - http `POST /wp-json/ci/v1/auth/signout`: any error ignored
- Assumes:
  - The `request` belongs to a fresh browser context, so its sign-in cookies don't mix with another person's.

Known quirks:

- **question, open** (`spec11-dashboard-reviews-card-test-loose`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test titled "the dashboard shows Review Events that need a look" only checks that the Portfolio reviews card is visible and links to the reviews tab; cic_home_attention draws that card whenever there is any Review Event, needing a look or not.

  Anchored on readyPartner because the test itself has no named unit; the file's three units are all helpers for other tests.

  Evidence: tests/e2e/specs/11-admin-workflow.spec.js:153 title; lines 159-161 check visibility and href only; careers-industry-core/inc/admin-menu.php#cic_home_attention (lines 9-18) draws the card when $rv['events'] is non-zero, with $rv['need'] only as its count. (Before step 4 of the admin redesign the card was drawn by cic_dashboard_page.)
