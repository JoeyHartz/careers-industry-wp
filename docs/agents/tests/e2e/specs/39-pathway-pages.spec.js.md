# tests/e2e/specs/39-pathway-pages.spec.js

The end-to-end tests of Pathway and Industry pages. Staff turn a page on, it gets an address from its name, old addresses redirect, a page that is off is "not found" for everyone but staff, the page shows what staff wrote, students tick "I'm interested" on it, names link to it everywhere, and the sitemap lists it.

Every Pathway and Industry can have a public page of its own, once staff switch it on: it then has a page. This file holds the end-to-end tests of those pages: the switch and the address on the edit screen, which addresses answer and for whom, what a page shows, the "I'm interested" tick on it, the links to it from other screens, and the sitemap. Its first comment says the same, and names step 3 of the Pathways and Career Interests design note.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pagesspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pages.spec.mdx`)

Documented: 8. With facts: 8.

## `state`

- Id: `tests/e2e/specs/39-pathway-pages.spec.js#state`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pagesspec/#fn-state` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pages.spec.mdx`)

Asks the test site for every Pathway and Industry, with its page switch, address, old addresses and link.

- Runs when:
  - test `tests/e2e/specs/39-pathway-pages.spec.js`: the tests that look for the Industry with a page, or every page that is on
- Called by:
  - `tests/e2e/specs/39-pathway-pages.spec.js#firstIndustry`
  - `tests/e2e/specs/39-pathway-pages.spec.js#row`
- Reads:
  - request `[{ id, kind, name, status, page, slug, old, url }]`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/pp-state`

## `row`

- Id: `tests/e2e/specs/39-pathway-pages.spec.js#row`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pagesspec/#fn-row` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pages.spec.mdx`)

Finds one Pathway or Industry by its kind and name in the test site's list.

- Runs when:
  - test `tests/e2e/specs/39-pathway-pages.spec.js`: most tests, to read a page's address and link as they are now
- Calls:
  - `tests/e2e/specs/39-pathway-pages.spec.js#state`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

Known quirks:

- **bug, open** (`spec39-ci-live-not-reset-in-finally`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "signed out, the page offers the sign-in only once accounts are live; nobody else sees a tick" turns accounts live with `ci-live?on=1` and turns them off again with no `finally`. If the check in between fails, accounts stay live on that site.

  The test reads its address with `row`, the nearest named function. Only one check sits between the two posts, so the window is small. Spec 39 is the last file in a run, so the leftover reaches only a CI retry of this file (its check at :351 then fails as well) and any later run on the same site.

  Evidence: tests/e2e/specs/39-pathway-pages.spec.js:352 posts `ci-live?on=1`, :354 checks the sign-in link, :355 posts `ci-live?on=0`; the afterAll at :25-28 runs `pp-reset` and `ci-reset`, and neither touches `cic_acct` (tests/e2e/mu-plugins/ci-e2e.php:2804-2830, :3044-3090).

## `set`

- Id: `tests/e2e/specs/39-pathway-pages.spec.js#set`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pagesspec/#fn-set` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pages.spec.mdx`)

Saves one Pathway or Industry through the test site, the way its edit screen saves it, and hands back its entry as it now is.

- Runs when:
  - test `tests/e2e/specs/39-pathway-pages.spec.js`: most tests, to switch a page on or off, give it an address or text, rename it or change its status
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ id, kind, name, status, page, slug, old, url }`: the entry after the save
- Sends:
  - http `POST /wp-json/ci-e2e/v1/pp-set`: JSON `{ kind, name, fields?, title?, status? }`; the answer must be a success

## `firstIndustry`

- Id: `tests/e2e/specs/39-pathway-pages.spec.js#firstIndustry`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pagesspec/#fn-firstIndustry` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pages.spec.mdx`)

Finds the first Industry in the test site's list.

- Runs when:
  - test `tests/e2e/specs/39-pathway-pages.spec.js`: the first three tests
- Calls:
  - `tests/e2e/specs/39-pathway-pages.spec.js#state`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `pick`

- Id: `tests/e2e/specs/39-pathway-pages.spec.js#pick`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pagesspec/#fn-pick` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pages.spec.mdx`)

Opens the Pathways page and reads Brand & identity's link from the data the page was given.

- Runs when:
  - test `tests/e2e/specs/39-pathway-pages.spec.js`: five times in "has a page needs the switch and a published entry…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `window.CI.site.pathwayPick.pathways`: Brand & identity's `url`, or `'gone'` when it isn't there
- Sends:
  - http `GET /pathways/`: the page, opened in the test's tab

## `part`

- Id: `tests/e2e/specs/39-pathway-pages.spec.js#part`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pagesspec/#fn-part` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pages.spec.mdx`)

Finds one part of a Pathway's or Industry's page by its heading.

- Runs when:
  - test `tests/e2e/specs/39-pathway-pages.spec.js`: the tests of what a page shows, and "turning the page off takes the links away everywhere"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `main section.pp-part`: the one with a level-2 heading named `h`

Known quirks:

- **question, open** (`spec39-page-off-skips-directory`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "turning the page off takes the links away everywhere" checks the Pathways page, My interests and the Industry page. It does not check the students directory card or the opened profile, which the test before it showed linking the same name.

  The directory's links come from the same `url` in `cic_ci_options` (via `cic_pp_url`), so they very likely go too. The test's name promises more than the test checks.

  Evidence: tests/e2e/specs/39-pathway-pages.spec.js:414-430 (no visit to `/account/#students`); :402-411 check that the directory card and `#ac-modal` link Brand & identity while its page is on.

## `ticked`

- Id: `tests/e2e/specs/39-pathway-pages.spec.js#ticked`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pagesspec/#fn-ticked` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pages.spec.mdx`)

Reads the names of the Pathways and Industries `student` has ticked, as the site shows them.

- Runs when:
  - test `tests/e2e/specs/39-pathway-pages.spec.js`: the "I'm interested" tests and "on the Pathways page a name is a link…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `shown`: `{ pathways, industries }` as names
- Sends:
  - http `GET /wp-json/ci-e2e/v1/ci-person?who=student`

## `shape`

- Id: `tests/e2e/specs/39-pathway-pages.spec.js#shape`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pagesspec/#fn-shape` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/39-pathway-pages.spec.mdx`)

Opens an address and describes the answer in the ways a visitor could compare two "not found" pages.

- Runs when:
  - test `tests/e2e/specs/39-pathway-pages.spec.js`: twice in the test that the "not found" for a page that is off gives nothing away
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `script[src]`: addresses without `?…`, sorted
  - dom `link[rel=canonical], link[rel=shortlink], meta[name=description], meta[name=robots]`: in the head, as HTML, sorted
  - request `the status, the title and the `Cache-Control` header`
- Sends:
  - http `GET <path>`: opened in the test's tab
