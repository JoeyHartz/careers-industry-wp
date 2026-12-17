# tests/e2e/specs/61-account-tabs.spec.js

The end-to-end tests of an Administrator's account page tabs other than the Overview. Recent inquiries lists the New ones first, oldest first, with a New pill and Home's New Inquiries number; To review says "Employer Partner" with a capital P; and an Event whose sign-ups were all cancelled leaves Event sign-ups.

An Administrator's account page on the site has tabs besides the Overview: To review, Advising & inquiries, Event sign-ups and Shortcuts. This file's three end-to-end tests check three of their lists. Recent inquiries puts the inquiries nobody has answered first and agrees with the number on Home, the first screen staff see in the WordPress admin. A partner waiting for approval reads "Employer Partner". An Event whose sign-ups were all cancelled is no longer listed.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/61-account-tabsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/61-account-tabs.spec.mdx`)

Documented: 4. With facts: 4.

## `openTab`

- Id: `tests/e2e/specs/61-account-tabs.spec.js#openTab`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/61-account-tabsspec/#fn-openTab` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/61-account-tabs.spec.mdx`)

Opens the account page on one tab, and waits for the dashboard's data.

- Runs when:
  - test `tests/e2e/specs/61-account-tabs.spec.js`: every test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `GET /ci/v1/me/admin`: waits for its answer, which must be a success

## `inquiry`

- Id: `tests/e2e/specs/61-account-tabs.spec.js#inquiry`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/61-account-tabsspec/#fn-inquiry` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/61-account-tabs.spec.mdx`)

Makes one test inquiry, titled "E2E Inquiry Account" and the word given, with a status and a date, and hands back its ID.

- Runs when:
  - test `tests/e2e/specs/61-account-tabs.spec.js`: Recent inquiries
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/inq-make`: the title starts "E2E Inquiry Account", so `inq-reset` removes it

## `event`

- Id: `tests/e2e/specs/61-account-tabs.spec.js#event`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/61-account-tabsspec/#fn-event` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/61-account-tabs.spec.mdx`)

Makes a Published Event three days from now, marks it as a test record, and hands back its ID.

- Runs when:
  - test `tests/e2e/specs/61-account-tabs.spec.js`: Event sign-ups
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event`
  - http `POST /wp-json/ci-e2e/v1/relp-mark`

## `signups`

- Id: `tests/e2e/specs/61-account-tabs.spec.js#signups`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/61-account-tabsspec/#fn-signups` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/61-account-tabs.spec.mdx`)

Writes sign-up rows for an Event straight into the sign-ups table, and checks the route said yes.

- Runs when:
  - test `tests/e2e/specs/61-account-tabs.spec.js`: Event sign-ups
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event-signups`
