# careers-industry-core/assets/relationships-import.js

Organizations › Import and export, a tab of the Relationships app. It previews and imports a CSV file of Organizations, Contacts, touchpoints, staff tasks or plan template steps, shows each kind's columns and a template, and downloads exports.

Under Organizations, the "Import and export" tab, the last before Settings, lets staff with Manage relationships bring Organizations, Contacts and touchpoints in from a CSV file, and take them out as one. This file draws that tab and talks to the three routes behind it. The tab, top to bottom:

Page: `/codebase/careers-industry-core/assets/relationships-import-js/` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Documented: 27. With facts: 27.

## `relImpCounts`

- Id: `careers-industry-core/assets/relationships-import.js#relImpCounts`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-relImpCounts` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Writes the counts line: "3 to add, 1 to update, 40 to skip, 2 with problems" for a preview, "3 added, 1 updated, 40 skipped, 2 with problems" once the import is done.

- Runs when:
  - test `dev/checks.php`: lifted and run by the rel import checks
- Called by:
  - `careers-industry-core/assets/relationships-import.js#drawOut`

## `relImpCounts.n`

- Id: `careers-industry-core/assets/relationships-import.js#relImpCounts.n`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-relImpCounts-n` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Reads one count as a whole number.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `relCsvHeader`

- Id: `careers-industry-core/assets/relationships-import.js#relCsvHeader`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-relCsvHeader` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Builds a template file's text: the column names in one line, after a byte-order mark.

- Runs when:
  - test `dev/checks.php`: lifted and run by the rel import checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `relImpDecode`

- Id: `careers-industry-core/assets/relationships-import.js#relImpDecode`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-relImpDecode` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Turns a file's bytes into text: as UTF-8 when they are, as Windows-1252 when they are not, and says which.

- Runs when:
  - test `dev/checks.php`: lifted and run on UTF-8, Windows-1252 and a byte-order mark
- Called by:
  - `careers-industry-core/assets/relationships-import.js#preview`
- Assumes:
  - TextDecoder knows windows-1252, as every current browser does.

## `relImpChange`

- Id: `careers-industry-core/assets/relationships-import.js#relImpChange`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-relImpChange` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Writes one change of a row as a line: "website: https://old.test → https://new.test".

- Runs when:
  - test `dev/checks.php`: lifted and run by the rel import checks
- Called by:
  - `careers-industry-core/assets/relationships-import.js#details`

## `relImpButton`

- Id: `careers-industry-core/assets/relationships-import.js#relImpButton`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-relImpButton` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Words the Import button: "Import 2 changes", "Import 1 change", "Import 0 changes".

- Runs when:
  - test `dev/checks.php`: lifted and run by the rel import checks
- Called by:
  - `careers-industry-core/assets/relationships-import.js#drawOut`

## `$`

- Id: `careers-industry-core/assets/relationships-import.js#$`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Finds the first element inside the tab that matches a selector.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `label`

- Id: `careers-industry-core/assets/relationships-import.js#label`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-label` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Gives a kind's words: "Organizations", "Contacts", "Touchpoints", "Staff tasks", "Plan template steps".

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `num`

- Id: `careers-industry-core/assets/relationships-import.js#num`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-num` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Reads a value as a whole number, 0 when it isn't one.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `table`

- Id: `careers-industry-core/assets/relationships-import.js#table`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-table` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Builds a table in a box that scrolls on its own, so a narrow screen never scrolls sideways.

- Called by:
  - `careers-industry-core/assets/relationships-import.js#drawColumns`
  - `careers-industry-core/assets/relationships-import.js#drawOut`
- Facts: checked, nothing to record.

## `draw`

- Id: `careers-industry-core/assets/relationships-import.js#draw`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-draw` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Draws the whole tab once: the Import form, empty places for the columns and the preview, and the Export buttons.

- Runs when:
  - js-event `the Import and export tab opening for the first time`: through show
- Calls:
  - `careers-industry-core/assets/relationships-import.js#drawColumns`
- Called by:
  - `careers-industry-core/assets/relationships-import.js#show`
- Reads:
  - global `window.cicRel.io.kinds`
- Sends:
  - output `an Export button for each kind`: "Export Organizations", "Export Contacts", "Export touchpoints", "Export staff tasks"
  - output `the tab's form and buttons`: into #cic-rel-io
  - output `the counts line #cic-io-count`: role="status", empty until drawOut fills it

## `drawColumns`

- Id: `careers-industry-core/assets/relationships-import.js#drawColumns`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-drawColumns` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Draws the chosen kind's columns: the template link and a table of each column, what it holds and what it allows.

- Calls:
  - `careers-industry-core/assets/relationships-import.js#table`
- Called by:
  - `careers-industry-core/assets/relationships-import.js#draw`
- Reads:
  - global `window.cicRel.io.columns`
- Sends:
  - output `the column guide and template link`: into #cic-io-cols

## `fieldErrors`

- Id: `careers-industry-core/assets/relationships-import.js#fieldErrors`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-fieldErrors` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Shows or clears the messages beside the select and the file input.

- Calls:
  - `careers-industry-core/assets/relationships-import.js#fieldErrors.set`
- Called by:
  - `careers-industry-core/assets/relationships-import.js#clear`
  - `careers-industry-core/assets/relationships-import.js#preview`
  - `careers-industry-core/assets/relationships-import.js#refused`

## `fieldErrors.set`

- Id: `careers-industry-core/assets/relationships-import.js#fieldErrors.set`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-fieldErrors-set` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Writes or clears one message and its input's `aria-invalid` and `aria-describedby`.

- Called by:
  - `careers-industry-core/assets/relationships-import.js#fieldErrors`
- Facts: checked, nothing to record.

## `clear`

- Id: `careers-industry-core/assets/relationships-import.js#clear`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-clear` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Empties the preview or the result, and any messages.

- Runs when:
  - js-event `change on the kind, file or Overwrite, and click on Cancel`
- Calls:
  - `careers-industry-core/assets/relationships-import.js#fieldErrors`
  - `careers-industry-core/assets/relationships-import.js#drawOut`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `details`

- Id: `careers-industry-core/assets/relationships-import.js#details`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-details` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Builds one row's Details cell: each change, what was kept, then each problem, one to a line.

- Calls:
  - `careers-industry-core/assets/relationships-import.js#relImpChange`
- Called by:
  - `careers-industry-core/assets/relationships-import.js#line`

## `line`

- Id: `careers-industry-core/assets/relationships-import.js#line`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-line` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Builds one row of the preview or result table: row number, result, record and details.

- Calls:
  - `careers-industry-core/assets/relationships-import.js#details`
- Called by:
  - `careers-industry-core/assets/relationships-import.js#drawOut`

## `drawOut`

- Id: `careers-industry-core/assets/relationships-import.js#drawOut`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-drawOut` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Draws the preview, the result or a message: the file's notes, the counts line, the rows that matter and the buttons.

- Calls:
  - `careers-industry-core/assets/relationships-import.js#relImpCounts`
  - `careers-industry-core/assets/relationships-import.js#relImpButton`
  - `careers-industry-core/assets/relationships-import.js#line`
  - `careers-industry-core/assets/relationships-import.js#table`
- Called by:
  - `careers-industry-core/assets/relationships-import.js#clear`
  - `careers-industry-core/assets/relationships-import.js#preview`
  - `careers-industry-core/assets/relationships-import.js#refused`
  - `careers-industry-core/assets/relationships-import.js#run`
- Sends:
  - output `the preview or result`: into #cic-io-top and #cic-io-rows
  - output `the counts line`: into #cic-io-count, after the rest, only when its words change

## `bytes`

- Id: `careers-industry-core/assets/relationships-import.js#bytes`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-bytes` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Reads a file's bytes.

- Called by:
  - `careers-industry-core/assets/relationships-import.js#preview`
- Reads:
  - dom `the chosen file`

## `bytes.r.onload`

- Id: `careers-industry-core/assets/relationships-import.js#bytes.r.onload`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-bytes-r-onload` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Passes the `FileReader`'s result on when it has finished.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `busy`

- Id: `careers-industry-core/assets/relationships-import.js#busy`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-busy` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Turns every button in the tab off while a request is out, and on again after.

- Called by:
  - `careers-industry-core/assets/relationships-import.js#exportKind`
  - `careers-industry-core/assets/relationships-import.js#preview`
  - `careers-industry-core/assets/relationships-import.js#run`
- Facts: checked, nothing to record.

## `refused`

- Id: `careers-industry-core/assets/relationships-import.js#refused`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-refused` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Shows what a route refused with: its field messages beside the inputs, or else its message above where the preview goes.

- Calls:
  - `careers-industry-core/assets/relationships-import.js#fieldErrors`
  - `careers-industry-core/assets/relationships-import.js#drawOut`
- Called by:
  - `careers-industry-core/assets/relationships-import.js#preview`
  - `careers-industry-core/assets/relationships-import.js#run`

## `preview`

- Id: `careers-industry-core/assets/relationships-import.js#preview`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-preview` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Reads the chosen file and asks the site for its preview.

- Runs when:
  - js-event `click on Preview`: and again after a 409 from the import
- Calls:
  - `careers-industry-core/assets/relationships-import.js#bytes`
  - `careers-industry-core/assets/relationships-import.js#relImpDecode`
  - `careers-industry-core/assets/relationships-import.js#busy`
  - `careers-industry-core/assets/relationships-import.js#drawOut`
  - `careers-industry-core/assets/relationships-import.js#refused`
  - `careers-industry-core/assets/relationships-import.js#fieldErrors`
- Called by:
  - `careers-industry-core/assets/relationships-import.js#run`
- Reads:
  - dom `the chosen file, kind and Overwrite`
- Sends:
  - http `POST /wp-json/ci/v1/rel/import/preview`: kind, csv, overwrite
  - output `focus on the counts line`: after the new preview is drawn
- Assumes:
  - The file is under the site's limit; the route refuses a bigger one and the message is shown.

## `run`

- Id: `careers-industry-core/assets/relationships-import.js#run`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-run` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Imports the file the preview showed.

- Runs when:
  - js-event `click on Import N changes`
- Calls:
  - `careers-industry-core/assets/relationships-import.js#busy`
  - `careers-industry-core/assets/relationships-import.js#drawOut`
  - `careers-industry-core/assets/relationships-import.js#preview`
  - `careers-industry-core/assets/relationships-import.js#refused`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/rel/import`: kind, csv, overwrite, token and name: the preview's, unchanged
  - output `focus on the counts line`: after the result is drawn

## `download`

- Id: `careers-industry-core/assets/relationships-import.js#download`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-download` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Saves text as a file by clicking a link to a Blob.

- Called by:
  - `careers-industry-core/assets/relationships-import.js#exportKind`
- Sends:
  - other `a file download`: through a link to a Blob

## `exportKind`

- Id: `careers-industry-core/assets/relationships-import.js#exportKind`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-exportKind` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Downloads an export of one kind.

- Runs when:
  - js-event `click on an Export button`
- Calls:
  - `careers-industry-core/assets/relationships-import.js#download`
  - `careers-industry-core/assets/relationships-import.js#busy`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/rel/export`: the site logs rel_export

## `show`

- Id: `careers-industry-core/assets/relationships-import.js#show`
- Page: `/codebase/careers-industry-core/assets/relationships-import-js/#fn-show` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-import-js.mdx`)

Draws the tab the first time it is shown.

- Runs when:
  - call `careers-industry-core/assets/relationships.js`: showTab calls cicRel.io.show() as a page opened on this tab starts
  - page-load `Organizations › Import and export (admin.php?page=cic-orgs&tab=io)`
- Calls:
  - `careers-industry-core/assets/relationships-import.js#draw`
- Called by:
  - `careers-industry-core/assets/relationships.js#showTab`
