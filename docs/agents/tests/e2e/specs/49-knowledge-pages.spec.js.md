# tests/e2e/specs/49-knowledge-pages.spec.js

The end-to-end tests of knowledge pages. Every door a page could leak through (its address, search, feeds, /wp/v2, the sitemap, the staff route and the admin screens) shows neither its title nor its text signed out, to a student or to an Administrator without Manage relationships; staff list, add, change and delete pages through the routes, with every refusal, a 404 for a link to an Organization in the Trash, a page whose Event went to the Trash still saved with that link kept, the Organization panel's knowledge, and the delete logged; the Event edit screen's box and the Expo screen's section list a record's pages for staff only, and not with the module switched off, with no Add a page for a new Event; and on the Knowledge tab staff list, search, open, add, edit and delete pages, follow the Organization panel's fold, close a panel back to the page, are told when a page was deleted behind the tab, add a page about a Cancelled Expo, see markup in a title as text, and use it 320 pixels wide.

This file holds the end-to-end tests of Knowledge pages: the School's How-tos, Policies and Event wrap-ups, which staff write for each other and link to Events, Expos and Organizations. It has ten tests. The first tries every door a page could leak through, as three kinds of people who mustn't see it. The second calls the staff routes as a signed-in Administrator given Manage relationships. The third opens an Event's edit screen and an Expo's screen. The last seven use the Relationships page's Knowledge tab and an Organization's Knowledge pages fold in the browser. The file is serial, with a clean-up before and after.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pagesspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pages.spec.mdx`)

Documented: 13. With facts: 13.

## `myName`

- Id: `tests/e2e/specs/49-knowledge-pages.spec.js#myName`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pagesspec/#fn-myName` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pages.spec.mdx`)

The signed-in staff member's display name, as a page's "Updated … by" line has it.

- Runs when:
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: the Knowledge tab's list test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/wp/v2/users/me`: with the page's REST nonce

## `openTab`

- Id: `tests/e2e/specs/49-knowledge-pages.spec.js#openTab`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pagesspec/#fn-openTab` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pages.spec.mdx`)

Opens the Relationships page on the Knowledge tab, with anything more in its address, and hands back the tab's panel.

- Runs when:
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: the five Knowledge tab tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `width`

- Id: `tests/e2e/specs/49-knowledge-pages.spec.js#width`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pagesspec/#fn-width` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pages.spec.mdx`)

How wide the page is, in pixels, scroll included.

- Runs when:
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: the 320 px test
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `givePermission`

- Id: `tests/e2e/specs/49-knowledge-pages.spec.js#givePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pagesspec/#fn-givePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pages.spec.mdx`)

Ticks Manage relationships for the signed-in `admin` on Settings › Team and access.

- Runs when:
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: the route test and the screens test, after admin signs in
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-settings&tab=team`: the Manage relationships form on Settings › Team and access

## `rel`

- Id: `tests/e2e/specs/49-knowledge-pages.spec.js#rel`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pagesspec/#fn-rel` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pages.spec.mdx`)

Sends a request to a `ci/v1/rel/` route as whoever the page is signed in as.

- Runs when:
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: every staff route the tests call signed in
- Called by:
  - `tests/e2e/specs/49-knowledge-pages.spec.js#relOk`
- Sends:
  - http `/wp-json/ci/v1/rel/…`: with the page's REST nonce as `X-WP-Nonce`

## `relOk`

- Id: `tests/e2e/specs/49-knowledge-pages.spec.js#relOk`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pagesspec/#fn-relOk` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pages.spec.mdx`)

A staff route's answer, after checking its status.

- Runs when:
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: the route test, for each call that should work
- Calls:
  - `tests/e2e/specs/49-knowledge-pages.spec.js#rel`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `helper`

- Id: `tests/e2e/specs/49-knowledge-pages.spec.js#helper`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pagesspec/#fn-helper` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pages.spec.mdx`)

Posts to a test helper route and hands back its JSON, after checking it worked.

- Runs when:
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: kp-seed, plan-event, plan-expo, relp-seed, relp-switch and task-event-trash
- Called by:
  - `tests/e2e/specs/49-knowledge-pages.spec.js#makeEvent`
  - `tests/e2e/specs/49-knowledge-pages.spec.js#makeExpo`
  - `tests/e2e/specs/49-knowledge-pages.spec.js#seed`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/…`

## `seed`

- Id: `tests/e2e/specs/49-knowledge-pages.spec.js#seed`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pagesspec/#fn-seed` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pages.spec.mdx`)

Makes knowledge pages through `kp-seed` and hands back their IDs.

- Runs when:
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: each test, to make its pages
- Calls:
  - `tests/e2e/specs/49-knowledge-pages.spec.js#helper`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/kp-seed`

## `makeEvent`

- Id: `tests/e2e/specs/49-knowledge-pages.spec.js#makeEvent`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pagesspec/#fn-makeEvent` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pages.spec.mdx`)

Makes an Event through spec 46's `plan-event` and hands back its ID.

- Runs when:
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: the route test and the screens test
- Calls:
  - `tests/e2e/specs/49-knowledge-pages.spec.js#helper`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/plan-event`

## `makeExpo`

- Id: `tests/e2e/specs/49-knowledge-pages.spec.js#makeExpo`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pagesspec/#fn-makeExpo` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pages.spec.mdx`)

Makes an Expo through spec 46's `plan-expo` and hands back its ID.

- Runs when:
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: the route test and the screens test
- Calls:
  - `tests/e2e/specs/49-knowledge-pages.spec.js#helper`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/plan-expo`

## `eventEditor`

- Id: `tests/e2e/specs/49-knowledge-pages.spec.js#eventEditor`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pagesspec/#fn-eventEditor` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pages.spec.mdx`)

Opens an Event's edit screen, or Events › Add New, with its boxes showing, as spec 46 does.

- Runs when:
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: the screens test, for each look at the Event box
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `uniq`

- Id: `tests/e2e/specs/49-knowledge-pages.spec.js#uniq`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pagesspec/#fn-uniq` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pages.spec.mdx`)

Six random letters and digits, to make the words a test looks for unique.

- Runs when:
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: the doors test
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `tryDoors`

- Id: `tests/e2e/specs/49-knowledge-pages.spec.js#tryDoors`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pagesspec/#fn-tryDoors` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/49-knowledge-pages.spec.mdx`)

Tries every door as one person and checks none shows the page.

- Runs when:
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: the doors test: signed out, as a student, and as an Administrator without Manage relationships
- Called by: none recorded (only callers that have facts are listed; grep for the name)
