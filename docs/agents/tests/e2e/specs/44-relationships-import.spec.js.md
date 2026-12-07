# tests/e2e/specs/44-relationships-import.spec.js

The end-to-end test of exporting Organizations, Contacts and touchpoints as CSV files. The export refuses everyone without Manage relationships and a kind it doesn't know, each kind's file has the template's columns and one row per record with each value as an import reads it, every export is logged, and a formula or markup in a name comes out as plain text.

This file holds the end-to-end test of importing and exporting Organizations, Contacts and touchpoints as CSV files. So far it tests the export: who may ask for one, what each kind's file holds, the activity log line, and that a name a spreadsheet could run as a formula, or a browser as markup, comes out as plain text. Its first comment says so. The file is serial, with a clean-up before and after.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Documented: 5. With facts: 5.

## `givePermission`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#givePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-givePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Gives the signed-in `admin` Manage relationships through Settings › Permissions, as spec 43 does.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: each test, after admin signs in
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-settings&tab=perms`: the Manage relationships form on Settings › Permissions

## `seed`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#seed`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-seed` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Makes Organizations, Contacts and touchpoints through spec 43's helper route `relp-seed`, and hands back their IDs.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: at the start of each test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/relp-seed`

## `rel`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#rel`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-rel` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Calls one of the staff routes as whoever `page` is signed in as, with the nonce the Relationships page would send.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the refusals test
- Called by:
  - `tests/e2e/specs/44-relationships-import.spec.js#exportKind`
- Sends:
  - http `a ci/v1/rel/ route`: with X-WP-Nonce, as the signed-in page

## `exportKind`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#exportKind`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-exportKind` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Exports one kind as the signed-in `admin` and hands back the answer, after checking it succeeded and isn't cached.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the column and formula tests
- Calls:
  - `tests/e2e/specs/44-relationships-import.spec.js#rel`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/rel/export?kind=`

## `parseCsv`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#parseCsv`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-parseCsv` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Reads a CSV file's text into rows of cells, the way a spreadsheet would.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the column test, for each kind's file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
