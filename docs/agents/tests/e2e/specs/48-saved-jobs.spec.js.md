# tests/e2e/specs/48-saved-jobs.spec.js

The end-to-end tests of the saved jobs report's routes. Signed out each is 401, and 403 for a student (who can still save jobs) and for an Administrator without Manage relationships; with it, GET rel/saved counts a seeded site's saves exactly under the Organization each posting matches, a partner job on its own Organization and a posting no longer in the feed not live, and leaves out alumni's and faculty's saves; an Organization's panel has the same numbers; the feed's stale and failed states; the CSV export is one row per saved posting per student, formula-safe, and logged; and Add as prospect makes a Prospect with its website, refuses one already added or gone, and changes nothing public.

This file holds the end-to-end tests of the saved jobs report: which students saved which postings on the job board, grouped by the Organization each posting belongs to, and the employers in the job feed that aren't Organizations yet, which staff can add as Prospects. It has five tests, all of the staff routes: who may use them, the report's counts, the job feed's states, the CSV export, and Add as prospect. It calls the routes as a signed-in Administrator given Manage relationships. The file is serial, with a clean-up before and after.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

Documented: 8. With facts: 8.

## `key`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#key`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-key` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

A posting's saved key, as the job board builds it: its link, title, company and location joined with `|`.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: when the file loads
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The job board (site.js) and the plugin's cic_sj_key build a saved key the same way.

## `givePermission`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#givePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-givePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

Gives the signed-in `admin` Manage relationships through Settings › Permissions, as spec 45 does.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the test of the report's counts, after admin signs in
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-settings&tab=perms`: the Manage relationships form on Settings › Permissions

## `rel`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#rel`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-rel` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

Calls a `ci/v1/rel/` route as whoever the page is signed in as, and hands back the response.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: every staff route the tests call
- Called by:
  - `tests/e2e/specs/48-saved-jobs.spec.js#report`
- Sends:
  - http `/wp-json/ci/v1/rel/…`: with the page's REST nonce as `X-WP-Nonce`

## `report`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#report`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-report` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

Reads the saved jobs report, expecting a 200 that isn't cached.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the tests of the counts, the feed's states and Add as prospect
- Calls:
  - `tests/e2e/specs/48-saved-jobs.spec.js#rel`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/rel/saved`

## `parseCsv`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#parseCsv`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-parseCsv` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

Reads a CSV file's text into rows of cells: quoted cells, `""` inside them, and CRLF line endings.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the export test
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `posting`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#posting`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-posting` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

A posting as the report gives it, for comparing: title, company, location, whether it is live, and its students.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the test of the report's counts
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `row`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#row`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-row` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

One Organization's line in the report, found by its ID.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the test of the report's counts
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `names`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#names`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-names` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

The names of a posting's students, in the report's order.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the test of the report's counts
- Called by: none recorded (only callers that have facts are listed; grep for the name)
