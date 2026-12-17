# careers-industry-core/assets/relationships-bulk.js

Bulk actions on the Relationships app's Organizations and Contacts lists. The row checkboxes, Select all, the Bulk actions bar, a row's Move to Trash, and the notice with Undo, which post to the routes in bulk.php.

On the Organizations list, staff can select many Organizations and change them at once, and on the Contacts list many Contacts. This file is that part of the page, in the browser:

Page: `/codebase/careers-industry-core/assets/relationships-bulk/` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Documented: 31. With facts: 31.

## `relPlural`

- Id: `careers-industry-core/assets/relationships-bulk.js#relPlural`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-relPlural` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

A count and its word: "1 Organization", "3 Organizations".

- Runs when:
  - test `dev/checks.php`: cut out with js_fn_src() and run with node by the `rel bulk` checks
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#relBulkConfirm`
  - `careers-industry-core/assets/relationships-bulk.js#relBulkNotice`

## `relBulkKind`

- Id: `careers-industry-core/assets/relationships-bulk.js#relBulkKind`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-relBulkKind` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

A list's Bulk actions: the kind the routes take, its words for one and many, and its menu. `null` for a list without Bulk actions.

- Runs when:
  - test `dev/checks.php`: cut out with js_fn_src() and run with node by the `rel bulk` checks
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#bar`
  - `careers-industry-core/assets/relationships-bulk.js#drawKey`
  - `careers-industry-core/assets/relationships-bulk.js#entry`
  - `careers-industry-core/assets/relationships-bulk.js#relBulkConfirm`
  - `careers-industry-core/assets/relationships-bulk.js#relBulkNotice`
  - `careers-industry-core/assets/relationships-bulk.js#run`
  - `careers-industry-core/assets/relationships-bulk.js#sync`
  - `careers-industry-core/assets/relationships-bulk.js#trash`
  - `careers-industry-core/assets/relationships-bulk.js#undo`

## `relBulkOptions`

- Id: `careers-industry-core/assets/relationships-bulk.js#relBulkOptions`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-relBulkOptions` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

The options of the bar's second select for a menu item's field: the Tags for `tag`, No Organization and every Organization for `org`.

- Runs when:
  - test `dev/checks.php`: cut out with js_fn_src() and run with node by the `rel bulk (contacts)` checks
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#field`
  - `careers-industry-core/assets/relationships-panel.js#orgOptions`
- Reads:
  - global `window.cicRel.data`: its `tags` and `orgs`, passed in as `data`

## `relBulkNotice`

- Id: `careers-industry-core/assets/relationships-bulk.js#relBulkNotice`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-relBulkNotice` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

The notice's words for a route's answer, and whether it gets Undo.

- Runs when:
  - test `dev/checks.php`: cut out with js_fn_src() and run with node by the `rel bulk` checks
- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#relBulkKind`
  - `careers-industry-core/assets/relationships-bulk.js#relPlural`
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#run`
  - `careers-industry-core/assets/relationships-bulk.js#undo`

## `relBulkConfirm`

- Id: `careers-industry-core/assets/relationships-bulk.js#relBulkConfirm`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-relBulkConfirm` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

The question asked before moving to the Trash: one by its name, more by their count.

- Runs when:
  - test `dev/checks.php`: cut out with js_fn_src() and run with node by the `rel bulk` checks
- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#relBulkKind`
  - `careers-industry-core/assets/relationships-bulk.js#relPlural`
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#trash`

## `$`

- Id: `careers-industry-core/assets/relationships-bulk.js#$`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

The first element a selector finds, in the page or in `r`.

- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#apply`
  - `careers-industry-core/assets/relationships-bulk.js#back`
  - `careers-industry-core/assets/relationships-bulk.js#busy`
  - `careers-industry-core/assets/relationships-bulk.js#field`
  - `careers-industry-core/assets/relationships-bulk.js#sync`
  - `careers-industry-core/assets/relationships-bulk.js#undo`
  - `careers-industry-core/assets/relationships-bulk.js#update`
- Facts: checked, nothing to record.

## `$$`

- Id: `careers-industry-core/assets/relationships-bulk.js#$$`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-$$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Every element a selector finds, in the page or in `r`, as a plain list.

- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#sync`
  - `careers-industry-core/assets/relationships-bulk.js#update`
- Facts: checked, nothing to record.

## `num`

- Id: `careers-industry-core/assets/relationships-bulk.js#num`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-num` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Makes an ID a whole number, or 0.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `picked`

- Id: `careers-industry-core/assets/relationships-bulk.js#picked`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-picked` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

The IDs selected in a list, as numbers.

- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#apply`
  - `careers-industry-core/assets/relationships-bulk.js#sync`
  - `careers-industry-core/assets/relationships-bulk.js#update`
- Reads:
  - global `B.sel`

## `isPicked`

- Id: `careers-industry-core/assets/relationships-bulk.js#isPicked`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-isPicked` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Whether a record is selected.

- Runs when:
  - call `careers-industry-core/assets/relationships.js`: as `cicRel.bulk.isPicked`, from `pickCell`
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#update`
  - `careers-industry-core/assets/relationships.js#pickCell`
- Reads:
  - global `B.sel`

## `pick`

- Id: `careers-industry-core/assets/relationships-bulk.js#pick`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-pick` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Adds IDs to a list's selection, or takes them out.

- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#run`
  - `careers-industry-core/assets/relationships-bulk.js#sync`
- Writes:
  - global `B.sel`

## `nameOf`

- Id: `careers-industry-core/assets/relationships-bulk.js#nameOf`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-nameOf` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

A record's name, from the index `relationships.js` loaded.

- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#apply`
- Reads:
  - global `window.cicRel.data`

## `panelOpen`

- Id: `careers-industry-core/assets/relationships-bulk.js#panelOpen`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-panelOpen` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Whether the side panel is open.

- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#notice`
  - `careers-industry-core/assets/relationships-bulk.js#run`
  - `careers-industry-core/assets/relationships-bulk.js#undo`
- Reads:
  - dom `#cic-rel-panel`

## `hasTags`

- Id: `careers-industry-core/assets/relationships-bulk.js#hasTags`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-hasTags` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Whether the index has any Tags to offer.

- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#bar`
  - `careers-industry-core/assets/relationships-bulk.js#drawKey`
- Reads:
  - global `window.cicRel.data.tags`

## `drawKey`

- Id: `careers-industry-core/assets/relationships-bulk.js#drawKey`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-drawKey` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

What the bar is drawn for: the list, and, for a menu with Tag actions, whether there are Tags to offer.

- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#relBulkKind`
  - `careers-industry-core/assets/relationships-bulk.js#hasTags`
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#sync`

## `entry`

- Id: `careers-industry-core/assets/relationships-bulk.js#entry`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-entry` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

The open list's menu item for a value of the Bulk actions select.

- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#relBulkKind`
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#apply`
  - `careers-industry-core/assets/relationships-bulk.js#field`

## `bar`

- Id: `careers-industry-core/assets/relationships-bulk.js#bar`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-bar` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Builds the Bulk actions bar for a list.

- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#relBulkKind`
  - `careers-industry-core/assets/relationships-bulk.js#hasTags`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#sync`
- Reads:
  - global `window.cicRel.full`

## `field`

- Id: `careers-industry-core/assets/relationships-bulk.js#field`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-field` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Shows the second select for the chosen action's field, labelled and filled, or hides it.

- Runs when:
  - js-event `change on #cic-rel-bulk-action`
- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#$`
  - `careers-industry-core/assets/relationships-bulk.js#entry`
  - `careers-industry-core/assets/relationships-bulk.js#relBulkOptions`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#sync`
- Reads:
  - dom `#cic-rel-bulk-action, #cic-rel-bulk-value`
  - global `window.cicRel.data`
- Writes:
  - dom `.cic-rel__bulk-val`: shown or hidden, its label and `#cic-rel-bulk-value`'s options, value (the one kept, else none chosen: `selectedIndex` -1) and `data-field`

## `say`

- Id: `careers-industry-core/assets/relationships-bulk.js#say`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-say` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Says why Apply did nothing, in the bar's alert line.

- Runs when:
  - timer `50 ms after emptying the message line`
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#apply`
  - `careers-industry-core/assets/relationships-bulk.js#clear`
- Writes:
  - dom `#cic-rel-bulk-msg (role=alert)`

## `update`

- Id: `careers-industry-core/assets/relationships-bulk.js#update`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-update` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Draws the bar from the state: shown or hidden, Select all's tick, the count, "Select all \{N\} matching", and the rows' ticks.

- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#$`
  - `careers-industry-core/assets/relationships-bulk.js#$$`
  - `careers-industry-core/assets/relationships-bulk.js#picked`
  - `careers-industry-core/assets/relationships-bulk.js#isPicked`
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#clear`
  - `careers-industry-core/assets/relationships-bulk.js#run`
  - `careers-industry-core/assets/relationships-bulk.js#sync`
- Writes:
  - dom `#cic-rel-bulk (hidden), #cic-rel-pick-all, #cic-rel-bulk-n and its live region, #cic-rel-bulk-every, the rows' .cic-rel__pick`

## `clear`

- Id: `careers-industry-core/assets/relationships-bulk.js#clear`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-clear` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Empties the selection of every list and the bar's message.

- Runs when:
  - call `careers-industry-core/assets/relationships.js`: as `cicRel.bulk.clear()`, when the search, a segment, the type or a filter changes
- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#say`
  - `careers-industry-core/assets/relationships-bulk.js#update`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `B.sel`

## `sync`

- Id: `careers-industry-core/assets/relationships-bulk.js#sync`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-sync` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Takes what `relationships.js` drew: the open list's kind, the rows drawn and the records that match.

- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#relBulkKind`
  - `careers-industry-core/assets/relationships-bulk.js#pick`
  - `careers-industry-core/assets/relationships-bulk.js#picked`
  - `careers-industry-core/assets/relationships-bulk.js#$`
  - `careers-industry-core/assets/relationships-bulk.js#$$`
  - `careers-industry-core/assets/relationships-bulk.js#drawKey`
  - `careers-industry-core/assets/relationships-bulk.js#bar`
  - `careers-industry-core/assets/relationships-bulk.js#field`
  - `careers-industry-core/assets/relationships-bulk.js#update`
- Called by:
  - `careers-industry-core/assets/relationships.js#R.load`
  - `careers-industry-core/assets/relationships.js#render`
- Reads:
  - dom `#cic-rel-bulk-action, #cic-rel-bulk-value`: the action and value chosen, before a redraw
- Writes:
  - dom `#cic-rel-bulk`: the bar, drawn again when `drawKey` changes

## `notice`

- Id: `careers-industry-core/assets/relationships-bulk.js#notice`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-notice` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Shows the notice above the list, with Undo when given the IDs to bring back.

- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#panelOpen`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#run`
  - `careers-industry-core/assets/relationships-bulk.js#undo`
- Writes:
  - dom `#cic-rel-notice (aria-live=polite), its Undo button and the focus`

## `back`

- Id: `careers-industry-core/assets/relationships-bulk.js#back`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-back` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

After a failure, puts the focus back where the person was.

- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#$`
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#run`
  - `careers-industry-core/assets/relationships-bulk.js#undo`
- Writes:
  - dom `the focus`

## `busy`

- Id: `careers-industry-core/assets/relationships-bulk.js#busy`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-busy` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Shows that a route call is under way: a spinner after the button pressed, which, with Apply, is marked `aria-disabled`, and its area `aria-busy`.

- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#$`
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#run`
  - `careers-industry-core/assets/relationships-bulk.js#undo`
- Writes:
  - dom `a .spinner after the button pressed; aria-disabled on it and Apply; aria-busy on its area`

## `settle`

- Id: `careers-industry-core/assets/relationships-bulk.js#settle`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-settle` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Brings the focused notice back into view once the list has loaded again.

- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#run`
  - `careers-industry-core/assets/relationships-bulk.js#undo`
- Reads:
  - dom `document.activeElement`

## `run`

- Id: `careers-industry-core/assets/relationships-bulk.js#run`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-run` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Posts a Bulk action to `rel/bulk`, then shows what happened and reloads the list.

- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#relBulkKind`
  - `careers-industry-core/assets/relationships-bulk.js#busy`
  - `careers-industry-core/assets/relationships-bulk.js#relBulkNotice`
  - `careers-industry-core/assets/relationships-bulk.js#pick`
  - `careers-industry-core/assets/relationships-bulk.js#update`
  - `careers-industry-core/assets/relationships-bulk.js#notice`
  - `careers-industry-core/assets/relationships-bulk.js#back`
  - `careers-industry-core/assets/relationships-bulk.js#settle`
  - `careers-industry-core/assets/relationships-bulk.js#panelOpen`
  - `careers-industry-core/assets/relationships.js#R.api`
  - `careers-industry-core/assets/relationships.js#R.refresh`
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#apply`
  - `careers-industry-core/assets/relationships-bulk.js#trash`
- Sends:
  - http `POST /wp-json/ci/v1/rel/bulk`

## `run.mine`

- Id: `careers-industry-core/assets/relationships-bulk.js#run.mine`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-run-mine` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Whether the side panel that asked says what happened itself.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `trash`

- Id: `careers-industry-core/assets/relationships-bulk.js#trash`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-trash` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Moves records to the Trash after asking first.

- Runs when:
  - js-event `click on a row's [data-trash]`
  - call `careers-industry-core/assets/relationships-panel.js`: as `cicRel.bulk.trash()`, from the panel's Move to Trash
- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#relBulkKind`
  - `careers-industry-core/assets/relationships-bulk.js#relBulkConfirm`
  - `careers-industry-core/assets/relationships-bulk.js#run`
- Called by:
  - `careers-industry-core/assets/relationships-bulk.js#apply`

## `apply`

- Id: `careers-industry-core/assets/relationships-bulk.js#apply`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-apply` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Apply: the chosen Bulk action on the selected records, or why not.

- Runs when:
  - js-event `click on #cic-rel-bulk-apply`
  - test `dev/checks.php`: run with a stand-in page by the `rel bulk (fix wave)` checks
- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#$`
  - `careers-industry-core/assets/relationships-bulk.js#picked`
  - `careers-industry-core/assets/relationships-bulk.js#entry`
  - `careers-industry-core/assets/relationships-bulk.js#say`
  - `careers-industry-core/assets/relationships-bulk.js#nameOf`
  - `careers-industry-core/assets/relationships-bulk.js#trash`
  - `careers-industry-core/assets/relationships-bulk.js#run`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#cic-rel-bulk-action, #cic-rel-bulk-value`

## `undo`

- Id: `careers-industry-core/assets/relationships-bulk.js#undo`
- Page: `/codebase/careers-industry-core/assets/relationships-bulk/#fn-undo` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-bulk.mdx`)

Undo: brings back from the Trash what the last Move to Trash moved.

- Runs when:
  - js-event `click on the notice's [data-undo]`
- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#relBulkKind`
  - `careers-industry-core/assets/relationships-bulk.js#busy`
  - `careers-industry-core/assets/relationships-bulk.js#notice`
  - `careers-industry-core/assets/relationships-bulk.js#relBulkNotice`
  - `careers-industry-core/assets/relationships-bulk.js#settle`
  - `careers-industry-core/assets/relationships-bulk.js#back`
  - `careers-industry-core/assets/relationships-bulk.js#panelOpen`
  - `careers-industry-core/assets/relationships-bulk.js#$`
  - `careers-industry-core/assets/relationships.js#R.api`
  - `careers-industry-core/assets/relationships.js#R.refresh`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/rel/untrash`
