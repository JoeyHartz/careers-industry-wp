# tests/e2e/specs/43-relationships-page.spec.js

The end-to-end test of touchpoints, notes and the Organizations list with its pages (the Relationships app). Touchpoints and notes are on no public page, an Erasure removes a Contact's ones, the ci/v1/rel/ routes refuse everyone without Manage relationships except an Administrator reading the plain list, and save only what the rules allow, and the list's search, segments and filters work, at phone width too.

This file holds the end-to-end test of touchpoints and notes, staff's private record of what happened with an Organization or a Contact, of the staff routes the Organizations list and its pages (the Relationships app) read and write, and of the list itself, which every Administrator sees and Manage relationships fills out with Contacts and the relationship. It seeds records and looks for them everywhere a visitor or a student could see them, erases a Contact and checks what goes with it, calls each route as every kind of person and checks what each one saves and refuses, then opens the page in a browser and uses its search, segments and filters. Its first comment says so. The file is serial, with a clean-up before and after.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Documented: 17. With facts: 12.

## `givePermission`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#givePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-givePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Gives the signed-in `admin` Manage relationships through Settings › Team and access, as spec 42 does.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: the refusals, index and connected Contact tests, after admin signs in
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-settings&tab=team`: the Manage relationships form on Settings › Team and access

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

Calls one of the staff routes as whoever `page` is signed in as, with the nonce the Relationships app would send.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: every route test
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by:
  - `tests/e2e/specs/43-relationships-page.spec.js#plain`
- Sends:
  - http `/wp-json/ci/v1/rel/…`: GET, POST or DELETE, with X-WP-Nonce, through page.request

## `refuse`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#refuse`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-refuse` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Calls staff routes one way, all five unless told which, and expects every one to refuse with the same status and code, and to say nothing about the seeded records.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: the refusals test, signed out, as `student` and as `editor`; and through `plain`, with the writing routes only
- Called by:
  - `tests/e2e/specs/43-relationships-page.spec.js#plain`
- Assumes:
  - The seeded names, summary, note and email are in no refusal.

## `plain`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#plain`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-plain` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Checks what an Administrator without Manage relationships gets from the routes: the writing ones refuse, and the Organizations list and an Organization's page answer with nothing about the relationship.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: the refusals test, for `admin` without the permission and with the module off
- Calls:
  - `tests/e2e/specs/43-relationships-page.spec.js#refuse`
  - `tests/e2e/specs/43-relationships-page.spec.js#rel`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/rel/index`
  - http `GET /wp-json/ci/v1/rel/org/{id}`
- Assumes:
  - `page` is signed in as an Administrator who can't manage relationships.

## `count`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#count`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-count` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

How many touchpoints Dana has, read through `relp-list`.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: the touchpoint test, before and after the refused requests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/relp-list`

## `takePermission`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#takePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-takePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Takes Manage relationships from the signed-in `admin` through Settings › Team and access.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: the Organizations list test and the linking test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-settings&tab=team`: the Manage relationships form, unticked

## `openPage`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#openPage`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-openPage` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Opens the Organizations list (one of its tabs, or a record's page, as `query` says) and waits until its lists are drawn.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: every page test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#cic-rel-count`
- Sends:
  - http `GET /wp-admin/admin.php?page=cic-orgs`

## `search`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#search`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-search` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Types a search into the page's box and waits for its count line.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: the search, markup and phone tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#cic-rel-count`
- Writes:
  - dom `#cic-rel-q`

## `namesUnder`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#namesUnder`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-namesUnder` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Gives the names listed under one heading while searching, "Organizations" or "Contacts".

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: the search and phone tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `h2.cic-rel__h + ul .cic-rel__name`

## `listed`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#listed`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-listed` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Gives the names of every row the list shows.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: the segments test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#cic-rel-list .cic-rel__name`

## `menu`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#menu`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-menu` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

The words of the Organizations menu's items, in order.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: the Organizations list test, without and with the permission
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#toplevel_page_cic-orgs .wp-submenu a`

## `openPanel`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#openPanel`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-openPanel` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Opens the page at a record's address and waits for its panel's name.

- Facts: none recorded yet.

## `foldButton`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#foldButton`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-foldButton` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Finds a fold's toggle button in the panel by the fold's key.

- Facts: none recorded yet.

## `openFold`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#openFold`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-openFold` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Opens a fold of the panel unless it is already open.

- Facts: none recorded yet.

## `apToday`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#apToday`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-apToday` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

Today's date as the panel writes it, such as "Dec. 7, 2026".

- Facts: none recorded yet.

## `count~2`

- Id: `tests/e2e/specs/43-relationships-page.spec.js#count~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-pagespec/#fn-count~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/43-relationships-page.spec.mdx`)

How many touchpoints Acme has, read through `relp-list`.

- Facts: none recorded yet.
