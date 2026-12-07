# tests/e2e/specs/43-relationships-page.spec.js

The end-to-end test of touchpoints, notes and the Relationships page's staff routes. Touchpoints and notes are on no public page, an Erasure removes a Contact's ones, and the ci/v1/rel/ routes refuse everyone without Manage relationships and save only what the rules allow.

This file holds the end-to-end test of touchpoints and notes, staff's private record of what happened with an Organization or a Contact, and of the staff routes the Relationships page reads and writes. It seeds records and looks for them everywhere a visitor or a student could see them, erases a Contact and checks what goes with it, then calls each route as every kind of person and checks what each one saves and refuses. Its first comment says so. The file is serial, with a clean-up before and after.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Documented: 5. With facts: 5.

## `givePermission`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#givePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-givePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Gives the signed-in `admin` Manage relationships through Settings › Permissions, as spec 42 does.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: the refusals, index and connected Contact tests, after admin signs in
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-settings&tab=perms`: the Manage relationships form on Settings › Permissions

## `seed`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#seed`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-seed` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Makes Organizations, Contacts, touchpoints and notes through the helper route `relp-seed`, and hands back their IDs.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: at the start of most tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/relp-seed`

## `rel`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#rel`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-rel` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Calls one of the staff routes as whoever `page` is signed in as, with the nonce the Relationships page would send.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: every route test
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `/wp-json/ci/v1/rel/…`: GET, POST or DELETE, with X-WP-Nonce, through page.request

## `refuse`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#refuse`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-refuse` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Calls five staff routes one way and expects every one to refuse with the same status and code, and to say nothing about the seeded records.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: the refusals test, five times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The seeded names, summary, note and email are in no refusal.

## `count`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#count`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-count` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

How many touchpoints Dana has, read through `relp-list`.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: the touchpoint test, before and after the refused requests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/relp-list`
