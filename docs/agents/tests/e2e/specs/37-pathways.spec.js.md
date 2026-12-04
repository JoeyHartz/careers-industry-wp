# tests/e2e/specs/37-pathways.spec.js

The end-to-end tests of Pathways as records. A new site's 20 Pathways, the one-time move from the labels typed on Role Titles, the Role Title screen's Pathway fields, what a draft or unticked Pathway does to the Pathways page, the staff lists, the rule that a Pathway in use can't be deleted, and the notice about similar names.

A Pathway groups the Role Titles for one kind of design work, under Graphic Design, Industrial Design or both. Before, each Role Title carried a label staff typed for each major, and Role Titles with the same label were shown together. Now each Pathway is a record of its own. This file holds the end-to-end tests of that change.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/37-pathwaysspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/37-pathways.spec.mdx`)

Documented: 7. With facts: 7.

## `pageGroups`

- Id: `tests/e2e/specs/37-pathways.spec.js#pageGroups`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/37-pathwaysspec/#fn-pageGroups` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/37-pathways.spec.mdx`)

Opens the Pathways page and reads the groups the page was given for each major, as `{ gd: [[name, [Role Titles]], …], id: […] }`.

- Runs when:
  - test `tests/e2e/specs/37-pathways.spec.js`: most tests, to read the Pathways page's groups, and through `names`
- Called by:
  - `tests/e2e/specs/37-pathways.spec.js#names`
- Reads:
  - dom `window.CI.site.pathways`: each major's entry: its key (`[5]`) and groups (`[3]`)
- Sends:
  - http `GET /pathways/`: in the tab

## `state`

- Id: `tests/e2e/specs/37-pathways.spec.js#state`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/37-pathwaysspec/#fn-state` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/37-pathways.spec.mdx`)

Reads the Pathways and Role Titles as the database holds them, from the test site's `pathways-state` route.

- Runs when:
  - test `tests/e2e/specs/37-pathways.spec.js`: almost every test, and through `roleId`, `pathwayId` and `save`
- Called by:
  - `tests/e2e/specs/37-pathways.spec.js#pathwayId`
  - `tests/e2e/specs/37-pathways.spec.js#roleId`
  - `tests/e2e/specs/37-pathways.spec.js#save`
- Reads:
  - request `{ v, similar, pathways, roles }`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/pathways-state`

## `roleId`

- Id: `tests/e2e/specs/37-pathways.spec.js#roleId`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/37-pathwaysspec/#fn-roleId` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/37-pathways.spec.mdx`)

Finds a Role Title's ID by its title.

- Runs when:
  - test `tests/e2e/specs/37-pathways.spec.js`: the tests that open a Role Title's edit screen
- Calls:
  - `tests/e2e/specs/37-pathways.spec.js#state`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `pathwayId`

- Id: `tests/e2e/specs/37-pathways.spec.js#pathwayId`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/37-pathwaysspec/#fn-pathwayId` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/37-pathways.spec.mdx`)

Finds a Pathway's ID by its name.

- Runs when:
  - test `tests/e2e/specs/37-pathways.spec.js`: the tests that change, delete or forge a Pathway
- Calls:
  - `tests/e2e/specs/37-pathways.spec.js#state`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `save`

- Id: `tests/e2e/specs/37-pathways.spec.js#save`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/37-pathwaysspec/#fn-save` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/37-pathways.spec.mdx`)

Saves "Book designer" from its edit screen with a chosen Graphic Design Pathway, forging an option into the list when the value isn't one of them, and reads back where it points.

- Runs when:
  - test `tests/e2e/specs/37-pathways.spec.js`: "a Pathway that is not one, or is of the other major, is saved as none", four times
- Calls:
  - `tests/e2e/specs/37-pathways.spec.js#state`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#message`: WordPress's saved message
- Writes:
  - dom `#cic-pathway_gd`: an added `option` with the forged value, chosen; or a real option chosen by its text
- Sends:
  - http `GET /wp-admin/post.php?action=edit&post=<Book designer's ID>`
  - http `POST the Role Title's edit form`: by pressing Update (`#publish`)

## `set`

- Id: `tests/e2e/specs/37-pathways.spec.js#set`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/37-pathwaysspec/#fn-set` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/37-pathways.spec.mdx`)

Changes a Pathway through WordPress's REST API, as the signed-in admin, and checks the change was accepted.

- Runs when:
  - test `tests/e2e/specs/37-pathways.spec.js`: "a Pathway set to draft, or with its major unticked…", four times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `whether the answer was a success`
- Sends:
  - http `POST /wp-json/wp/v2/ci_pathway/<id>`: with `X-WP-Nonce`; `status` or `ci_major`

## `names`

- Id: `tests/e2e/specs/37-pathways.spec.js#names`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/37-pathwaysspec/#fn-names` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/37-pathways.spec.mdx`)

Lists the names of the Graphic Design groups on the Pathways page.

- Runs when:
  - test `tests/e2e/specs/37-pathways.spec.js`: "a Pathway set to draft, or with its major unticked…", after each change
- Calls:
  - `tests/e2e/specs/37-pathways.spec.js#pageGroups`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
