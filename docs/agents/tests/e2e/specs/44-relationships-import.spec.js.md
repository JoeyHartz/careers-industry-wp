# tests/e2e/specs/44-relationships-import.spec.js

The end-to-end test of exporting and importing Organizations, Contacts, touchpoints, staff tasks and plan template steps as CSV files. The export and the import refuse everyone without Manage relationships; an export has the template's columns and re-imports with zero changes; an import adds, fills or overwrites, matches by id, domain, name or email, blocks only the rows with problems, keeps a connected Contact's values, reads an Excel file, never deletes, refuses a stale preview and is logged; a city keeps the street, a new Organization's past Organizations are shown and stay put, and a name stored with &amp; round-trips; a name two records share round-trips on the record's own row, a name or tag with < or a typed &amp; is the same on every import, and a student's email makes no Contact. The Import and export tab shows each kind's columns and a template, previews and imports from the screen, runs a stale preview again, shows markup as text, reads a Windows-1252 file with its note shown once, downloads exports, and fits a phone. Staff tasks export and re-import with zero changes, a tasks file adds tasks once and never makes a next task, a repeat with no due cell is judged against the task's due date, a task row's problems are shown, and a tasks file can't move a plan step to another Event. Plan template steps export and re-import with zero changes, a steps file makes a template once, a step row's problems are shown, a template keeps a step owner who left staff, the preview refuses a step past 100, and a step row's name keeps accented letters.

This file holds the end-to-end test of importing and exporting Organizations, Contacts, touchpoints, Staff tasks and the steps of Plan templates as CSV files. It tests the export (who may ask for one, what each kind's file holds, the activity log line, and that a name a spreadsheet could run as a formula, or a browser as markup, comes out as plain text) and the import through its two routes, the preview and the import itself: who may use them, a file it can't use, a round trip of an export, adding, filling and overwriting, matching, problems, a connected Contact, a file from Excel, that nothing is ever deleted, a stale preview, the log line, a filled-in address part, the past Organizations after a move, a name WordPress stored with `&amp;`, a name two records share, a name or tag with `<` or a typed `&amp;`, and a student account's email. It also tests Organizations › Import and export, through the screen: the column guide and the template download, a preview and an import (with focus on the counts line), a refusal beside the input, a stale preview, markup as text, a Windows-1252 file, the exports, and phone width. Its first comment says what it cleans up. The file is serial, with a clean-up before and after.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Documented: 23. With facts: 23.

## `givePermission`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#givePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-givePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Gives the signed-in `admin` Manage relationships through Settings › Team and access, as spec 43 does.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: each test, after admin signs in
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-settings&tab=team`: the Manage relationships form on Settings › Team and access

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

Calls one of the staff routes as whoever `page` is signed in as, with the nonce the Relationships app would send.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the refusals test
- Called by:
  - `tests/e2e/specs/44-relationships-import.spec.js#exportKind`
  - `tests/e2e/specs/44-relationships-import.spec.js#importFile`
  - `tests/e2e/specs/44-relationships-import.spec.js#panel`
  - `tests/e2e/specs/44-relationships-import.spec.js#preview`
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
- Called by:
  - `tests/e2e/specs/44-relationships-import.spec.js#exportOurs`
  - `tests/e2e/specs/44-relationships-import.spec.js#exportSteps`
  - `tests/e2e/specs/44-relationships-import.spec.js#exportTasks`
- Sends:
  - http `GET /wp-json/ci/v1/rel/export?kind=`

## `parseCsv`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#parseCsv`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-parseCsv` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Reads a CSV file's text into rows of cells, the way a spreadsheet would.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the column test, for each kind's file
- Called by:
  - `tests/e2e/specs/44-relationships-import.spec.js#exportOurs`
  - `tests/e2e/specs/44-relationships-import.spec.js#exportSteps`
  - `tests/e2e/specs/44-relationships-import.spec.js#exportTasks`

## `toCsv`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#toCsv`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-toCsv` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Writes rows back as a CSV file's text: every cell quoted, CRLF line endings.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the import tests, for every file they build
- Called by:
  - `tests/e2e/specs/44-relationships-import.spec.js#exportOurs`
  - `tests/e2e/specs/44-relationships-import.spec.js#exportSteps`
  - `tests/e2e/specs/44-relationships-import.spec.js#exportTasks`

## `count`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#count`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-count` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

How many Organizations, Contacts and touchpoints there are, the Trash included.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: before and after each import
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/imp-count`

## `preview`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#preview`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-preview` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Previews a file as the signed-in `admin` and hands back the plan, after checking it succeeded and isn't cached.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the import tests
- Calls:
  - `tests/e2e/specs/44-relationships-import.spec.js#rel`
- Called by:
  - `tests/e2e/specs/44-relationships-import.spec.js#importFile`
- Sends:
  - http `POST /wp-json/ci/v1/rel/import/preview`

## `importFile`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#importFile`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-importFile` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Previews a file and then imports it with the preview's token, as the Import tab does, and hands back both answers.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the import tests that write records
- Calls:
  - `tests/e2e/specs/44-relationships-import.spec.js#preview`
  - `tests/e2e/specs/44-relationships-import.spec.js#rel`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/rel/import`: with the preview's token

## `rowAt`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#rowAt`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-rowAt` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Finds a plan's row by its spreadsheet row number.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the matching and problems tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `panel`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#panel`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-panel` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Reads a record's panel as the signed-in `admin`, to see what an import wrote.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the import tests, after an import
- Calls:
  - `tests/e2e/specs/44-relationships-import.spec.js#rel`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/rel/org/{id} or contact/{id}`

## `exportOurs`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#exportOurs`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-exportOurs` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Exports a kind and keeps only the header and this spec's rows.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the round-trip test, for each kind
- Calls:
  - `tests/e2e/specs/44-relationships-import.spec.js#exportKind`
  - `tests/e2e/specs/44-relationships-import.spec.js#parseCsv`
  - `tests/e2e/specs/44-relationships-import.spec.js#toCsv`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `formBody`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#formBody`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-formBody` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Builds a form body (`application/x-www-form-urlencoded`) with each value's bytes as they are, so a Windows-1252 file arrives unchanged.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the Excel test, through relForm
- Calls:
  - `tests/e2e/specs/44-relationships-import.spec.js#formBody.pct`
- Called by:
  - `tests/e2e/specs/44-relationships-import.spec.js#relForm`

## `formBody.pct`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#formBody.pct`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-formBody-pct` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Escapes each byte of a value for a form body, leaving letters, digits and `_.~-` as they are.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: inside formBody, for each value
- Called by:
  - `tests/e2e/specs/44-relationships-import.spec.js#formBody`

## `relForm`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#relForm`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-relForm` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Posts to one of the import's routes as a form, with the bytes of a file as they are.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the Excel test
- Calls:
  - `tests/e2e/specs/44-relationships-import.spec.js#formBody`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/rel/import/preview or import`: a form body with the file's bytes as they are

## `openIo`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#openIo`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-openIo` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Opens Organizations › Import and export as the signed-in admin and waits for it to be drawn.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: each screen test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `the Import and export tab`: and the tab row's `.nav-tab-active`

## `chooseFile`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#chooseFile`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-chooseFile` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Chooses a kind and a file on the Import and export tab.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the screen tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `the kind select and the file input`

## `makeTask`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#makeTask`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-makeTask` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Makes a staff task through spec 45's helper route and hands back its ID.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the staff task round-trip test, once per task, and the repeat test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/task-make`: spec 45's helper route; makes the task through cic_task_add

## `getTask`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#getTask`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-getTask` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Reads a staff task's stored meta and its row, through spec 45's helper route.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the staff task tests, after an import
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/task-get`: spec 45's helper route; the task's meta and row

## `exportTasks`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#exportTasks`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-exportTasks` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Exports staff tasks, checks the file's name and header, and hands back this spec's tasks as a file and as rows.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the three staff task tests
- Calls:
  - `tests/e2e/specs/44-relationships-import.spec.js#exportKind`
  - `tests/e2e/specs/44-relationships-import.spec.js#parseCsv`
  - `tests/e2e/specs/44-relationships-import.spec.js#toCsv`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `makeTemplate`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#makeTemplate`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-makeTemplate` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Makes a Plan template named "E2E Plan …" through spec 46's helper route, and hands back its ID.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the plan template step tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/plan-tpl`: spec 46's helper route; makes the template "E2E Plan {title}" through cic_plan_save

## `getTemplate`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#getTemplate`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-getTemplate` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Reads a Plan template as the site stores it, through spec 46's helper route.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the plan template step tests, before and after each import
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/plan-tpl`: spec 46's helper route; cic_plan_template( id )

## `exportSteps`

- Id: `tests/e2e/specs/44-relationships-import.spec.js#exportSteps`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-importspec/#fn-exportSteps` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/44-relationships-import.spec.mdx`)

Exports plan template steps, checks the file's name, header and row lengths, and hands back the rows of the named templates as a file, with every row.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: the plan template step tests
- Calls:
  - `tests/e2e/specs/44-relationships-import.spec.js#exportKind`
  - `tests/e2e/specs/44-relationships-import.spec.js#parseCsv`
  - `tests/e2e/specs/44-relationships-import.spec.js#toCsv`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
