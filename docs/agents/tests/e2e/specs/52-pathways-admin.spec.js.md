# tests/e2e/specs/52-pathways-admin.spec.js

The end-to-end tests of Site Content › Pathways. Site Content has one Pathways item and the old lists' addresses open it; each major shows its Pathways in the public page's order; Show Role Titles and Add a Role Title here; Move up and Move down change the public page for one major only; the Industries tab; a Role Title in no Pathway is named; and someone who can't edit the Pathways can't move them.

This file holds the end-to-end tests of Site Content › Pathways, the one staff screen for the Pathways, Role Titles and Industries that the public Pathways page shows. It took the place of three menu items on 15 December 2026, in step 3 of the admin's new menus. Its first comment says so, and that Move up and Move down change the public page's order. It has seven tests.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/52-pathways-adminspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/52-pathways-admin.spec.mdx`)

Documented: 5. With facts: 5.

## `state`

- Id: `tests/e2e/specs/52-pathways-admin.spec.js#state`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/52-pathways-adminspec/#fn-state` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/52-pathways-admin.spec.mdx`)

Asks the helper route `pathways-state` for every Pathway and Role Title as the site has them.

- Runs when:
  - test `tests/e2e/specs/52-pathways-admin.spec.js`: the order, Show Role Titles, draft and contributor tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/pathways-state`

## `publicPage`

- Id: `tests/e2e/specs/52-pathways-admin.spec.js#publicPage`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/52-pathways-adminspec/#fn-publicPage` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/52-pathways-admin.spec.mdx`)

Opens the public Pathways page and reads, for each major, its groups of Role Titles and its Industries, from the data the page is drawn from.

- Runs when:
  - test `tests/e2e/specs/52-pathways-admin.spec.js`: the order, Show Role Titles, Move and Industries tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `window.CI.site.pathways`: on `/pathways/`

## `rows`

- Id: `tests/e2e/specs/52-pathways-admin.spec.js#rows`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/52-pathways-adminspec/#fn-rows` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/52-pathways-admin.spec.mdx`)

Finds the screen's Pathway rows.

- Runs when:
  - test `tests/e2e/specs/52-pathways-admin.spec.js`
- Called by:
  - `tests/e2e/specs/52-pathways-admin.spec.js#names`

## `names`

- Id: `tests/e2e/specs/52-pathways-admin.spec.js#names`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/52-pathways-adminspec/#fn-names` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/52-pathways-admin.spec.mdx`)

Reads the Pathways' names on the screen, in order.

- Runs when:
  - test `tests/e2e/specs/52-pathways-admin.spec.js`: the order and Move tests
- Calls:
  - `tests/e2e/specs/52-pathways-admin.spec.js#rows`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `sub`

- Id: `tests/e2e/specs/52-pathways-admin.spec.js#sub`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/52-pathways-adminspec/#fn-sub` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/52-pathways-admin.spec.mdx`)

Reads the items of one admin menu, without the numbers some items carry as badges.

- Runs when:
  - test `tests/e2e/specs/52-pathways-admin.spec.js`: the first test, for the Site Content menu
- Called by: none recorded (only callers that have facts are listed; grep for the name)
