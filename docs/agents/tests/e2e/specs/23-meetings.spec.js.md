# tests/e2e/specs/23-meetings.spec.js

The end-to-end tests of who books and sends what. Students book career advising, partners and alumni send inquiries and book meetings, faculty do neither, and the server refuses each of them what the page doesn't offer.

The site offers three ways to reach Industry Relations, and each is for different people. Students book career advising. Employer partners, community partners and alumni send an inquiry, or book a meeting, on the Start an Inquiry page. Faculty do neither. This file holds the end-to-end tests of that split. For each kind of person, it checks what the page shows and that the server refuses what the page doesn't offer, so nobody can get round the page by sending the request by hand.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/23-meetingsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/23-meetings.spec.mdx`)

Documented: 3. With facts: 3.

## `nonceFor`

- Id: `tests/e2e/specs/23-meetings.spec.js#nonceFor`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/23-meetingsspec/#fn-nonceFor` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/23-meetings.spec.mdx`)

Opens the home page as the signed-in person, then asks WordPress for their nonce, the security code that makes a request count as theirs. It is the same kind of nonce the site's own scripts send.

- Runs when:
  - test `tests/e2e/specs/23-meetings.spec.js`: the student, faculty and partner-or-alum tests, before each request sent by hand
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /`: opens the home page in the signed-in tab
- Assumes:
  - The page is already signed in.

## `post`

- Id: `tests/e2e/specs/23-meetings.spec.js#post`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/23-meetingsspec/#fn-post` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/23-meetings.spec.mdx`)

Sends one POST request to the plugin's REST API as the signed-in person, with their nonce.

- Runs when:
  - test `tests/e2e/specs/23-meetings.spec.js`: the student, faculty and partner-or-alum tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/<path>`: `inquiry` or `advising/request`, from `page.request` with `X-WP-Nonce`

## `openSlots`

- Id: `tests/e2e/specs/23-meetings.spec.js#openSlots`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/23-meetingsspec/#fn-openSlots` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/23-meetings.spec.mdx`)

Asks the site for its open career advising or meeting times, and hands back the answer, every open time in one list, and one time to ask for.

- Runs when:
  - test `tests/e2e/specs/23-meetings.spec.js`: every test, before a booking request sent by hand
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/advising`: with `?type=meeting` when a type is given
- Assumes:
  - The refusals the tests expect come before the route checks the time, so a made-up time a week ahead will do when none is open.

Known quirks:

- **question, open** (`spec23-signed-out-advising-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "signed out, meetings need an account; inquiries and advising stay open" never sends a career advising request, so nothing checks that advising stays open to signed-out visitors.

  The test sends a meeting request (expects 401) and an inquiry (expects 201), and that is all. `cic_adv_can_book( 'advising' )` does let a signed-out caller book (an empty kind is not in `CIC_MEETING_KINDS` or `faculty`), but no test here proves it.

  Evidence: tests/e2e/specs/23-meetings.spec.js:109-114; careers-industry-core/inc/advising.php:102-109
