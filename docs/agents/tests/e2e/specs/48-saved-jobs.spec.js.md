# tests/e2e/specs/48-saved-jobs.spec.js

The end-to-end tests of the saved jobs report, its routes and its screens. Signed out each is 401, and 403 for a student (who can still save jobs) and for an Administrator without Manage relationships; with it, GET rel/saved counts a seeded site's saves exactly under the Organization each posting matches, a partner job on its own Organization and a posting no longer in the feed not live, and leaves out alumni's and faculty's saves; an Organization's panel has the same numbers; the feed's stale and failed states; the CSV export is one row per saved posting per student, formula-safe, and logged; and Add as prospect makes a Prospect with its website, refuses one already added or gone, finds a name with < and %41 (only a key, not sanitized) and matches it to its cleaned stored name, refuses a name that cleans to nothing, and changes nothing public; without the permission the Jobs menu is Active, Closed, Application tracking, Trends and Settings. The Jobs menu's Saved and New prospects pages, the old Saved jobs addresses, Export CSV, Add as prospect (and one answered after another row's Add), the feed line (with the count line empty when the feed failed), the panel's Saved jobs fold, markup shown as text, a phone's width, an empty site, and a student name with & shown as written.

This file holds the end-to-end tests of the saved jobs report: which students saved which postings on the job board, grouped by the Organization each posting belongs to, and the employers in the job feed that aren't Organizations yet, which staff can add as Prospects. It has eighteen tests. The first seven are of the staff routes: who may use them (and, in the first, what the Jobs menu shows an Administrator without the permission), the report's counts, the job feed's states, the CSV export, and Add as prospect (three times: as a whole, for a name with `<` and `%41`, and for a name that cleans to nothing). It calls the routes as a signed-in Administrator given Manage relationships. The other eleven open the Jobs menu's Saved and New prospects pages and an Organization's panel in a browser. The file is serial, with a clean-up before and after.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

Documented: 16. With facts: 16.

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

Gives the signed-in `admin` Manage relationships through Settings › Administration, as spec 45 does.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the test of the report's counts, after admin signs in
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-settings&tab=team`: the Manage relationships form on Settings › Administration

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

## `today`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#today`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-today` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

Today's date in Chicago as Y-m-d, as the site writes it in the CSV's name.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the Export CSV test
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `seedScreen`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#seedScreen`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-seedScreen` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

Puts the site back to this file's seed for the screen tests: the job feed, Kestrel and Birch, the three students, an alum and the partner job.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the first screen test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/sj-reset, sj-feed and sj-seed`

## `openJobs`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#openJobs`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-openJobs` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

Opens Jobs › Saved or Jobs › New prospects and waits until the report has loaded.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the screen tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-admin/admin.php?page=cic-jobs&tab={tab}`: `saved` or `prospects`

## `sjRow`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#sjRow`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-sjRow` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

A row of Saved whose first line has a name: an Organization's, or "Not an Organization yet".

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the Saved, feed line, markup and & tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `named`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#named`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-named` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

A student row renamed `MARKUP`.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the markup test, through swap
- Called by:
  - `tests/e2e/specs/48-saved-jobs.spec.js#swap`

## `swap`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#swap`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-swap` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

Renames every student of some postings `MARKUP`, in place.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the markup test, on the answers of GET rel/saved and GET rel/org/{id}
- Calls:
  - `tests/e2e/specs/48-saved-jobs.spec.js#named`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `small`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#small`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-small` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

Lists every visible button in the app's saved panel smaller than 24 by 24 pixels, as its text and size.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the phone test, once on Saved and once on New prospects
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#cic-rel-saved button`

## `rowOf`

- Id: `tests/e2e/specs/48-saved-jobs.spec.js#rowOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobsspec/#fn-rowOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/48-saved-jobs.spec.mdx`)

A row of New prospects, by the employer's name.

- Runs when:
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the test of an Add answered after another row's Add
- Called by: none recorded (only callers that have facts are listed; grep for the name)
