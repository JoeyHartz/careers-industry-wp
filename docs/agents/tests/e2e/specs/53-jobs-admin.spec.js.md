# tests/e2e/specs/53-jobs-admin.spec.js

The end-to-end tests of the jobs stored in WordPress and of Jobs › Active and Closed. The board shows the stored feed jobs as the feed gave them; a job that leaves the feed closes and one that comes back is Active again; search, program filter, Hide from the board, the last import on Jobs › Settings; and only Administrators reach any of it.

This file holds the end-to-end tests of the jobs stored in WordPress, added on 15 December 2026 in step 4 of the admin's new menus. Each posting in the job feed is kept as a stored job, the job board reads the Active ones, and Jobs › Active and Jobs › Closed list them. Its first comment says so, and names the three helper routes it uses. It has six tests.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/53-jobs-adminspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/53-jobs-admin.spec.mdx`)

Documented: 5. With facts: 5.

## `board`

- Id: `tests/e2e/specs/53-jobs-admin.spec.js#board`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/53-jobs-adminspec/#fn-board` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/53-jobs-admin.spec.mdx`)

Reads the job board's list and keeps the feed's jobs, leaving out partner jobs that other specs approved.

- Runs when:
  - test `tests/e2e/specs/53-jobs-admin.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/jobs`

## `list`

- Id: `tests/e2e/specs/53-jobs-admin.spec.js#list`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/53-jobs-adminspec/#fn-list` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/53-jobs-admin.spec.mdx`)

Asks the helper route `jobs-list` for every stored job.

- Runs when:
  - test `tests/e2e/specs/53-jobs-admin.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/jobs-list`

## `titles`

- Id: `tests/e2e/specs/53-jobs-admin.spec.js#titles`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/53-jobs-adminspec/#fn-titles` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/53-jobs-admin.spec.mdx`)

Reads the job titles in the table, in order, without the words only screen readers hear.

- Runs when:
  - test `tests/e2e/specs/53-jobs-admin.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.cic-jobs-table tbody td:first-child b`

## `today`

- Id: `tests/e2e/specs/53-jobs-admin.spec.js#today`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/53-jobs-adminspec/#fn-today` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/53-jobs-admin.spec.mdx`)

Today's date as the site writes it, `YYYY-MM-DD`, in the site's time zone.

- Runs when:
  - test `tests/e2e/specs/53-jobs-admin.spec.js`: the Closed test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The test site's time zone is `America/Chicago` (set by `setup.sh`).

## `imported`

- Id: `tests/e2e/specs/53-jobs-admin.spec.js#imported`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/53-jobs-adminspec/#fn-imported` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/53-jobs-admin.spec.mdx`)

Imports a list of postings through the helper route `jobs-import`, and hands back the import's note.

- Runs when:
  - test `tests/e2e/specs/53-jobs-admin.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/jobs-import`
- Assumes:
  - Fails the test when the route doesn't answer with a success.
