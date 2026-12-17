# careers-industry-core/assets/relationships.js

The Relationships app's main script, drawn in Organizations' tabs. It loads every Organization and Contact once, then draws the lists, the segments with their counts, the filters and one search across both as staff type, and opens a record's panel through the page's address.

The Organizations list, and the other tabs of Partners, the Knowledge menu and Jobs › Saved and New prospects that the Relationships app draws, arrive from the server as an empty frame (see `page.php`). This file fills it in the browser. It asks the site once for every Organization and, with Manage relationships, every Contact, then does the rest itself, without asking again.

Page: `/codebase/careers-industry-core/assets/relationships-js/` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Documented: 33. With facts: 33.

## `relEsc`

- Id: `careers-industry-core/assets/relationships.js#relEsc`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-relEsc` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Makes text safe to put in HTML: `&`, `<`, `>`, `"` and `'` become their entities.

- Runs when:
  - test `dev/checks.php`: lifted with js_fn_src() and run with js_run() by the rel page checks
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#bar`
  - `careers-industry-core/assets/relationships-bulk.js#field`
  - `careers-industry-core/assets/relationships-bulk.js#notice`
  - `careers-industry-core/assets/relationships-knowledge.js#field`
  - `careers-industry-core/assets/relationships-knowledge.js#frame`
  - `careers-industry-core/assets/relationships-knowledge.js#links`
  - `careers-industry-core/assets/relationships-knowledge.js#load`
  - `careers-industry-core/assets/relationships-knowledge.js#more`
  - `careers-industry-core/assets/relationships-knowledge.js#openForm`
  - `careers-industry-core/assets/relationships-knowledge.js#opt`
  - `careers-industry-core/assets/relationships-knowledge.js#picker`
  - `careers-industry-core/assets/relationships-knowledge.js#relKpFormat`
  - `careers-industry-core/assets/relationships-knowledge.js#relKpFormat.inline`
  - `careers-industry-core/assets/relationships-knowledge.js#row`
  - `careers-industry-core/assets/relationships-knowledge.js#segs`
  - `careers-industry-core/assets/relationships-panel.js#events`
  - `careers-industry-core/assets/relationships-panel.js#knowledge`
  - `careers-industry-core/assets/relationships-panel.js#relTaskForm`
  - `careers-industry-core/assets/relationships-panel.js#relTaskForm.field`
  - `careers-industry-core/assets/relationships-panel.js#relTaskForm.input`
  - `careers-industry-core/assets/relationships-panel.js#saved~2`
  - `careers-industry-core/assets/relationships-panel.js#subs`
  - `careers-industry-core/assets/relationships-panel.js#taskRow`
  - `careers-industry-core/assets/relationships-people.js#choices`
  - `careers-industry-core/assets/relationships-people.js#compare`
  - `careers-industry-core/assets/relationships-people.js#draw`
  - `careers-industry-core/assets/relationships-people.js#pairs`
  - `careers-industry-core/assets/relationships-people.js#row`
  - `careers-industry-core/assets/relationships-people.js#show`
  - `careers-industry-core/assets/relationships-people.js#suggestion`
  - `careers-industry-core/assets/relationships-saved.js#empRow`
  - `careers-industry-core/assets/relationships-saved.js#load`
  - `careers-industry-core/assets/relationships-saved.js#more`
  - `careers-industry-core/assets/relationships-saved.js#noneRow`
  - `careers-industry-core/assets/relationships-saved.js#orgRow`
  - `careers-industry-core/assets/relationships-saved.js#relSjPostings`
  - `careers-industry-core/assets/relationships-saved.js#relSjStudent`
  - `careers-industry-core/assets/relationships-saved.js#show`
  - `careers-industry-core/assets/relationships.js#R.load`
  - `careers-industry-core/assets/relationships.js#contactRow`
  - `careers-industry-core/assets/relationships.js#drawBars`
  - `careers-industry-core/assets/relationships.js#drawBars.opt`
  - `careers-industry-core/assets/relationships.js#orgRow`
  - `careers-industry-core/assets/relationships.js#pickCell`
  - `careers-industry-core/assets/relationships.js#render`
  - `careers-industry-core/assets/relationships.js#rowActs`
  - `careers-industry-core/assets/relationships.js#rows`

## `relMatch`

- Id: `careers-industry-core/assets/relationships.js#relMatch`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-relMatch` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Says whether a record matches a search: every word typed must be somewhere in the record's words.

- Runs when:
  - test `dev/checks.php`: lifted and run by the rel page checks
- Called by:
  - `careers-industry-core/assets/relationships.js#render`
- Assumes:
  - find is the index's lowercase line from cic_rel_find(); each word of the search is looked for on its own, in any order.

## `relDays`

- Id: `careers-industry-core/assets/relationships.js#relDays`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-relDays` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Counts the whole days from one date to another.

- Runs when:
  - test `dev/checks.php`: lifted and run across the March and November clock changes
- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#relTaskGroup`
  - `careers-industry-core/assets/relationships.js#relDueLine`
  - `careers-industry-core/assets/relationships.js#relQuiet`
  - `careers-industry-core/assets/relationships.js#relSince`
- Assumes:
  - Both dates are Y-m-d; counting in UTC makes every day 24 hours.

## `relSince`

- Id: `careers-industry-core/assets/relationships.js#relSince`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-relSince` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Writes a record's last touchpoint line: "No touchpoints yet", "Last touchpoint today", "Last touchpoint 1 day ago", or so many days, months or years ago.

- Runs when:
  - test `dev/checks.php`: lifted and run by the rel page checks
- Calls:
  - `careers-industry-core/assets/relationships.js#relDays`
- Called by:
  - `careers-industry-core/assets/relationships.js#contactRow`
  - `careers-industry-core/assets/relationships.js#orgRow`
- Assumes:
  - today is the site's date from window.cicRel, so the line counts from the site's day, not the browser's.

## `relDate`

- Id: `careers-industry-core/assets/relationships.js#relDate`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-relDate` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Writes a date the way the site's words do: "Dec. 4, 2026", "Sept. 9, 2026", "June 1, 2026", "March 3, 2026".

- Runs when:
  - test `dev/checks.php`: lifted and run by the rel page checks
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#choices`
  - `careers-industry-core/assets/relationships-knowledge.js#relKpUpdated`
  - `careers-industry-core/assets/relationships-panel.js#events`
  - `careers-industry-core/assets/relationships-panel.js#knowledge`
  - `careers-industry-core/assets/relationships-panel.js#relFoldSummary`
  - `careers-industry-core/assets/relationships-panel.js#relTaskForm`
  - `careers-industry-core/assets/relationships-panel.js#setTaskStatus`
  - `careers-industry-core/assets/relationships-people.js#draw`
  - `careers-industry-core/assets/relationships-people.js#labels`
  - `careers-industry-core/assets/relationships.js#relTaskDate`
- Assumes:
  - Not used by this file's lists: it is shared with the panel's script.

## `relTaskDate`

- Id: `careers-industry-core/assets/relationships.js#relTaskDate`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-relTaskDate` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

A date the way a task line writes it: "Dec. 20" this year, "Jan. 2, 2027" in another.

- Runs when:
  - test `dev/checks.php`: lifted and run with relDueLine
- Calls:
  - `careers-industry-core/assets/relationships.js#relDate`
- Called by:
  - `careers-industry-core/assets/relationships.js#relDueLine`

## `relDueLine`

- Id: `careers-industry-core/assets/relationships.js#relDueLine`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-relDueLine` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

A task's due line: "Due today", "Due tomorrow", "Due Dec. 20", "Overdue since Dec. 3", "No due date", or "Done Dec. 5".

- Runs when:
  - test `dev/checks.php`: compared with cic_task_due_line() on the same cases
- Calls:
  - `careers-industry-core/assets/relationships.js#relDays`
  - `careers-industry-core/assets/relationships.js#relTaskDate`
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#taskRow`
- Assumes:
  - `today` is the site's date (cicRel.today).

## `relQuiet`

- Id: `careers-industry-core/assets/relationships.js#relQuiet`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-relQuiet` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Says whether an Organization is quiet: a Partner or Engaged with no touchpoint in the last 90 days, or none at all.

- Runs when:
  - test `dev/checks.php`: lifted and run by the rel page checks
- Calls:
  - `careers-industry-core/assets/relationships.js#relDays`
- Called by:
  - `careers-industry-core/assets/relationships.js#inSeg`
  - `careers-industry-core/assets/relationships.js#orgRow`

## `relOrgCounts`

- Id: `careers-industry-core/assets/relationships.js#relOrgCounts`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-relOrgCounts` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Writes an Organization row's counts: "2 Contacts · 3 Members · 1 job · 2 proposals", leaving out any that are 0, and the Contacts unless the person has Manage relationships.

- Runs when:
  - test `dev/checks.php`: the `relOrgCounts` check, run in node
- Calls:
  - `careers-industry-core/assets/relationships.js#relOrgCounts.one`
- Called by:
  - `careers-industry-core/assets/relationships.js#orgRow`

## `relOrgCounts.one`

- Id: `careers-industry-core/assets/relationships.js#relOrgCounts.one`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-relOrgCounts-one` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Writes one count with its word, "1 job" or "3 jobs", or nothing for 0.

- Called by:
  - `careers-industry-core/assets/relationships.js#relOrgCounts`
- Facts: checked, nothing to record.

## `relClassLine`

- Id: `careers-industry-core/assets/relationships.js#relClassLine`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-relClassLine` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Writes a Contact's class line: "GD ’19" or "ID ’05" with a degree, "Class of 2019" without one, and nothing without a class year.

- Runs when:
  - test `dev/checks.php`: lifted and run by the rel page checks
- Called by:
  - `careers-industry-core/assets/relationships.js#contactRow`
- Assumes:
  - Only gd and id have a short form; any other degree, Other included, reads "Class of {year}".

## `R.api`

- Id: `careers-industry-core/assets/relationships.js#R.api`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-R-api` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Asks one of the site's `ci/v1/` routes, signed in as the staff member, and hands back its answer, or fails with the route's message, status and data.

- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#run`
  - `careers-industry-core/assets/relationships-bulk.js#undo`
  - `careers-industry-core/assets/relationships-knowledge.js#load`
  - `careers-industry-core/assets/relationships-knowledge.js#remove`
  - `careers-industry-core/assets/relationships-knowledge.js#save`
  - `careers-industry-core/assets/relationships-panel.js#open`
  - `careers-industry-core/assets/relationships-panel.js#reload`
  - `careers-industry-core/assets/relationships-panel.js#send`
  - `careers-industry-core/assets/relationships-saved.js#add`
  - `careers-industry-core/assets/relationships-saved.js#exportCsv`
  - `careers-industry-core/assets/relationships-saved.js#load`
  - `careers-industry-core/assets/relationships.js#R.load`
- Reads:
  - global `window.cicRel.rest and window.cicRel.nonce`
- Sends:
  - http `/wp-json/ci/v1/{path}`: with X-WP-Nonce, credentials same-origin, cache no-store

## `$`

- Id: `careers-industry-core/assets/relationships.js#$`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Finds the first element that matches a selector.

- Called by:
  - `careers-industry-core/assets/relationships.js#syncBars`
- Facts: checked, nothing to record.

## `$$`

- Id: `careers-industry-core/assets/relationships.js#$$`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-$$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Finds every element that matches a selector, as a plain list.

- Called by:
  - `careers-industry-core/assets/relationships.js#syncBars`
- Facts: checked, nothing to record.

## `own`

- Id: `careers-industry-core/assets/relationships.js#own`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-own` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Says whether a tab has a panel of its own, drawn by another script, instead of the lists: Tasks, Import and export, Plan templates, Saved jobs and Knowledge.

- Called by:
  - `careers-industry-core/assets/relationships.js#drawBars`
  - `careers-industry-core/assets/relationships.js#render`
  - `careers-industry-core/assets/relationships.js#showTab`
- Facts: checked, nothing to record.

## `inSeg`

- Id: `careers-industry-core/assets/relationships.js#inSeg`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-inSeg` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Says whether a record is in a segment, such as "Active" or "Alumni".

- Calls:
  - `careers-industry-core/assets/relationships.js#relQuiet`
- Called by:
  - `careers-industry-core/assets/relationships.js#render`
  - `careers-industry-core/assets/relationships.js#syncBars`

## `filtered`

- Id: `careers-industry-core/assets/relationships.js#filtered`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-filtered` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Gives a list's records that pass its filters: the type for Organizations, the tag and class year for Contacts.

- Called by:
  - `careers-industry-core/assets/relationships.js#render`
  - `careers-industry-core/assets/relationships.js#syncBars`
- Facts: checked, nothing to record.

## `orgRow`

- Id: `careers-industry-core/assets/relationships.js#orgRow`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-orgRow` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Builds one Organization's row: its name as a button, its type and location, its Relationship, Partnership level and "90+ days quiet" (with Manage relationships), how it shows on the site, and on the right its counts and last touchpoint. On the Organizations tab it also has a checkbox for Bulk actions and the row actions "Open | Move to Trash".

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
  - `careers-industry-core/assets/relationships.js#relQuiet`
  - `careers-industry-core/assets/relationships.js#relOrgCounts`
  - `careers-industry-core/assets/relationships.js#relSince`
  - `careers-industry-core/assets/relationships.js#pickCell`
  - `careers-industry-core/assets/relationships.js#rowActs`
- Called by:
  - `careers-industry-core/assets/relationships.js#rows`

## `bulkOn`

- Id: `careers-industry-core/assets/relationships.js#bulkOn`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-bulkOn` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Says whether a list's rows get a checkbox and row actions for Bulk actions: its tab is open and it is one of the lists with Bulk actions.

- Called by:
  - `careers-industry-core/assets/relationships.js#pickCell`
  - `careers-industry-core/assets/relationships.js#rowActs`
- Reads:
  - global `window.cicRel.bulk`: set by relationships-bulk.js

## `pickCell`

- Id: `careers-industry-core/assets/relationships.js#pickCell`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-pickCell` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

The checkbox before a row, for Bulk actions, with a label only screen readers read: "Select" and the record's name.

- Runs when:
  - test `dev/checks.php`: the `rel bulk` checks of the row markup
- Calls:
  - `careers-industry-core/assets/relationships.js#bulkOn`
  - `careers-industry-core/assets/relationships.js#relEsc`
  - `careers-industry-core/assets/relationships-bulk.js#isPicked`
- Called by:
  - `careers-industry-core/assets/relationships.js#contactRow`
  - `careers-industry-core/assets/relationships.js#orgRow`

## `rowActs`

- Id: `careers-industry-core/assets/relationships.js#rowActs`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-rowActs` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

The row actions under a row's name: "Open | Move to Trash", each with the record's name for screen readers.

- Runs when:
  - test `dev/checks.php`: the `rel bulk` checks of the row markup
- Calls:
  - `careers-industry-core/assets/relationships.js#bulkOn`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships.js#contactRow`
  - `careers-industry-core/assets/relationships.js#orgRow`

## `contactRow`

- Id: `careers-industry-core/assets/relationships.js#contactRow`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-contactRow` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Builds one Contact's row: the name as a button with the class line, "\{Job title\} at \{Organization\}" with the Organization as a button, the email, the tags, "Account" when connected or "Account to confirm" when an account may be theirs, and the last touchpoint. On the Contacts tab it also has a checkbox for Bulk actions and the row actions "Open | Move to Trash".

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
  - `careers-industry-core/assets/relationships.js#relClassLine`
  - `careers-industry-core/assets/relationships.js#relSince`
  - `careers-industry-core/assets/relationships.js#pickCell`
  - `careers-industry-core/assets/relationships.js#rowActs`
- Called by:
  - `careers-industry-core/assets/relationships.js#rows`

## `rows`

- Id: `careers-industry-core/assets/relationships.js#rows`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-rows` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Builds a list of rows, the first ones up to the number showing, and a "Show \{n\} more" button when there are more.

- Calls:
  - `careers-industry-core/assets/relationships.js#orgRow`
  - `careers-industry-core/assets/relationships.js#contactRow`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships.js#render`

## `drawBars`

- Id: `careers-industry-core/assets/relationships.js#drawBars`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-drawBars` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Draws the open tab's segment buttons and filters: the type buttons for Organizations, or the tag and class year selects for Contacts.

- Runs when:
  - page-load `the Relationships app's screens (Partners' tabs, the Knowledge menu, Jobs › Saved and New prospects, Events › Plan templates)`: through showTab, then again when the index loads
- Calls:
  - `careers-industry-core/assets/relationships.js#own`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships.js#R.load`
  - `careers-industry-core/assets/relationships.js#showTab`
- Writes:
  - dom `#cic-rel-bars`

## `drawBars.opt`

- Id: `careers-industry-core/assets/relationships.js#drawBars.opt`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-drawBars-opt` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Builds one option of a select.

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `syncBars`

- Id: `careers-industry-core/assets/relationships.js#syncBars`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-syncBars` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Updates the segment and type buttons: each segment's count, which one is pressed, whether the Contacts filters show, and the greyed look while there is a search.

- Calls:
  - `careers-industry-core/assets/relationships.js#filtered`
  - `careers-industry-core/assets/relationships.js#inSeg`
  - `careers-industry-core/assets/relationships.js#$`
  - `careers-industry-core/assets/relationships.js#$$`
- Called by:
  - `careers-industry-core/assets/relationships.js#render`
- Writes:
  - dom `[data-seg] and [data-type] aria-pressed, button-primary and counts; #cic-rel-bars.is-idle`

## `ids`

- Id: `careers-industry-core/assets/relationships.js#ids`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-ids` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

The IDs of a list of records, in the same order.

- Called by:
  - `careers-industry-core/assets/relationships.js#render`
- Facts: checked, nothing to record.

## `render`

- Id: `careers-industry-core/assets/relationships.js#render`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-render` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Draws the count line and the list from the state: the matches of a search across both lists, or the open tab's segment after its filters. The Contacts tab's "To link" segment it hands to `cicRel.people.show()`. Then it tells the Bulk actions script which rows it drew and which match.

- Runs when:
  - timer `150 ms after the last key in #cic-rel-q`
  - js-event `click on a segment, a type or Show … more; change of the tag or class year select`
  - call `careers-industry-core/assets/relationships-bulk.js`: `cicRel.render()` when the index loaded before the Bulk actions script ran
- Calls:
  - `careers-industry-core/assets/relationships.js#own`
  - `careers-industry-core/assets/relationships.js#syncBars`
  - `careers-industry-core/assets/relationships.js#relMatch`
  - `careers-industry-core/assets/relationships.js#filtered`
  - `careers-industry-core/assets/relationships.js#inSeg`
  - `careers-industry-core/assets/relationships.js#rows`
  - `careers-industry-core/assets/relationships.js#relEsc`
  - `careers-industry-core/assets/relationships.js#ids`
  - `careers-industry-core/assets/relationships-bulk.js#sync`
- Called by:
  - `careers-industry-core/assets/relationships.js#R.load`
  - `careers-industry-core/assets/relationships.js#showTab`
- Writes:
  - dom `#cic-rel-count text (role=status, announced; set only when the words change) and #cic-rel-list (not announced)`

## `showTab`

- Id: `careers-industry-core/assets/relationships.js#showTab`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-showTab` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Shows the part of the app the address's tab names, once, as the page starts: Tasks, the Organizations list, the Contacts list, Import and export, Plan templates, Saved jobs or Knowledge.

- Runs when:
  - page-load `the Relationships app's screens (Partners' tabs, the Knowledge menu, Jobs › Saved and New prospects, Events › Plan templates)`: once, with the address's tab
- Calls:
  - `careers-industry-core/assets/relationships.js#own`
  - `careers-industry-core/assets/relationships.js#drawBars`
  - `careers-industry-core/assets/relationships.js#render`
  - `careers-industry-core/assets/relationships-import.js#show`
  - `careers-industry-core/assets/relationships-tasks.js#show`
  - `careers-industry-core/assets/relationships-plans.js#show`
  - `careers-industry-core/assets/relationships-saved.js#show`
  - `careers-industry-core/assets/relationships-knowledge.js#show`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `window.cicRel.full`: through `TABS`: without Manage relationships only `orgs`
- Writes:
  - dom `the hidden state of #cic-rel-body, #cic-rel-io, #cic-rel-tasks, #cic-rel-plans, #cic-rel-saved and #cic-rel-knowledge`

## `fromHash`

- Id: `careers-industry-core/assets/relationships.js#fromHash`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-fromHash` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Opens the panel the page's address names, such as `#org-12` or `#contact-34`, once the panel's script is there.

- Runs when:
  - js-event `hashchange`
  - js-event `DOMContentLoaded`: once, after the panel's script has run
- Called by:
  - `careers-industry-core/assets/relationships.js#R.open`
- Reads:
  - global `location.hash, window.cicRel.panel and window.cicRel.opener`

## `R.load`

- Id: `careers-industry-core/assets/relationships.js#R.load`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-R-load` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Asks the site for every Organization and Contact, keeps them (also as `cicRel.data`, for the panel), draws the page, and has an open panel drawn again when the Organizations changed.

- Runs when:
  - page-load `the Relationships app's screens (Partners' tabs, the Knowledge menu, Jobs › Saved and New prospects, Events › Plan templates)`
- Calls:
  - `careers-industry-core/assets/relationships.js#R.api`
  - `careers-industry-core/assets/relationships.js#drawBars`
  - `careers-industry-core/assets/relationships.js#render`
  - `careers-industry-core/assets/relationships.js#relEsc`
  - `careers-industry-core/assets/relationships-panel.js#redraw`
  - `careers-industry-core/assets/relationships-bulk.js#sync`
- Called by:
  - `careers-industry-core/assets/relationships.js#R.refresh`
- Writes:
  - global `window.cicRel.data`: the lists, for the panel's Organization select
  - dom `#cic-rel-list and the count line "Something went wrong. Reload the page and try again."`: when the request fails
- Sends:
  - http `GET /wp-json/ci/v1/rel/index`

## `R.refresh`

- Id: `careers-industry-core/assets/relationships.js#R.refresh`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-R-refresh` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Loads the lists again and redraws them, keeping the search, segment, filters, rows showing and where the page was scrolled to.

- Calls:
  - `careers-industry-core/assets/relationships.js#R.load`
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#run`
  - `careers-industry-core/assets/relationships-bulk.js#undo`
  - `careers-industry-core/assets/relationships-panel.js#contact`
  - `careers-industry-core/assets/relationships-panel.js#details~2`
  - `careers-industry-core/assets/relationships-panel.js#log~2`
  - `careers-industry-core/assets/relationships-panel.js#remove`
  - `careers-industry-core/assets/relationships-panel.js#removeTask`
  - `careers-industry-core/assets/relationships-panel.js#send`
  - `careers-industry-core/assets/relationships-panel.js#setTaskStatus`
  - `careers-industry-core/assets/relationships-panel.js#task`
  - `careers-industry-core/assets/relationships-panel.js#task-edit`
  - `careers-industry-core/assets/relationships-saved.js#add`
- Assumes:
  - The search, segment, filters and rows shown live in the state, which a load doesn't reset.

## `R.open`

- Id: `careers-industry-core/assets/relationships.js#R.open`
- Page: `/codebase/careers-industry-core/assets/relationships-js/#fn-R-open` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-js.mdx`)

Opens a record's panel by setting the page's address to `#org-{id}` or `#contact-{id}`.

- Runs when:
  - js-event `click on [data-open] in the lists`
- Calls:
  - `careers-industry-core/assets/relationships.js#fromHash`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other `location.hash #org-{id} or #contact-{id}`
  - global `window.cicRel.opener`
