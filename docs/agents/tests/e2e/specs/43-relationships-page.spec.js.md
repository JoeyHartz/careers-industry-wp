# tests/e2e/specs/43-relationships-page.spec.js

The end-to-end test of touchpoints and notes. They are on no public page, feed, sitemap, search or REST answer, and an Erasure of a Contact removes its touchpoints and notes but keeps its Organization's other ones.

This file holds the end-to-end test of touchpoints and notes, staff's private record of what happened with an Organization or a Contact. It seeds them and looks for them everywhere a visitor or a student could see them, then erases a Contact and checks what goes with it. Its first comment says so in three lines. The file is serial, with a clean-up before and after.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Documented: 2. With facts: 2.

## `givePermission`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#givePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-givePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Gives the signed-in `admin` Manage relationships through Settings › Permissions, as spec 42 does.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-settings&tab=perms`: the Manage relationships form on Settings › Permissions
- Assumes:
  - Nothing in this file calls it yet; it is here for the tests of the page's screens.

## `seed`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#seed`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-seed` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Makes Organizations, Contacts, touchpoints and notes through the helper route `relp-seed`, and hands back their IDs.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: at the start of both tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/relp-seed`
