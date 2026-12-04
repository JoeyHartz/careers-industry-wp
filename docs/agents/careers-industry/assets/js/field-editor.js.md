# careers-industry/assets/js/field-editor.js

Builds form fields from the shape of a piece of wording. Text becomes a text box, a number a number box, true or false a checkbox, a list a list you can reorder, and a group of named parts one row per part. The block editor's side panel uses it.

Most wording on the site is a line of text. Some of it is more: a list of bullets, an example resume with jobs and dates, a design type's process steps. In the block editor's side panel, staff edit all of it with form fields, and this file builds those fields.

Page: `/codebase/careers-industry/assets/js/field-editor/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/field-editor.mdx`)

Documented: 12. With facts: 12.

## `el`

- Id: `careers-industry/assets/js/field-editor.js#el`
- Page: `/codebase/careers-industry/assets/js/field-editor/#fn-el` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/field-editor.mdx`)

Makes one HTML element with its attributes, its listeners and what goes inside it, in a single call.

- Called by:
  - `careers-industry/assets/js/field-editor.js#editor`
  - `careers-industry/assets/js/field-editor.js#row`
- Writes:
  - dom `a new element`: not yet in the page; the caller puts it there
- Assumes:
  - `text` is set as text, never as HTML; a key starting with `on` is a listener; `null`, `undefined` and `false` attributes are left out.

## `clone`

- Id: `careers-industry/assets/js/field-editor.js#clone`
- Page: `/codebase/careers-industry/assets/js/field-editor/#fn-clone` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/field-editor.mdx`)

Makes a full copy of a value, by writing it out as JSON text and reading it back.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. The value can be written as JSON. Exported as `CIFields.clone`, which no other file reads.

Known quirks:

- **dead-code, open** (`field-editor-exports-unused`, found batch 6 (theme JavaScript)): CIFields exports clone, same, lab, show and el, which no other file reads; editor.js uses only .editor and .labels.

  Evidence: careers-industry/assets/js/field-editor.js:116 `window.CIFields = { editor, el, labels: partsLabels, show, clone, same, lab }`; the only reads are editor.js:188, :190 and :866 (CIFields.labels and CIFields.editor).

## `same`

- Id: `careers-industry/assets/js/field-editor.js#same`
- Page: `/codebase/careers-industry/assets/js/field-editor/#fn-same` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/field-editor.mdx`)

Says whether two values are the same, by comparing them as JSON text.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. Compares JSON text, so key order matters. Exported as `CIFields.same`, which no other file reads.

## `grp`

- Id: `careers-industry/assets/js/field-editor.js#grp`
- Page: `/codebase/careers-industry/assets/js/field-editor/#fn-grp` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/field-editor.mdx`)

Takes the group part of a wording key: `Resume guide` from `Resume guide|Steps`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. Never called and not exported.

Known quirks:

- **dead-code, open** (`field-editor-grp-unused`, found batch 6 (theme JavaScript)): grp is defined but never called or exported.

  Evidence: careers-industry/assets/js/field-editor.js:39 defines it; it is not in window.CIFields (field-editor.js:116) and nothing in the file calls it.

## `lab`

- Id: `careers-industry/assets/js/field-editor.js#lab`
- Page: `/codebase/careers-industry/assets/js/field-editor/#fn-lab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/field-editor.mdx`)

Takes the label part of a wording key: `Steps` from `Resume guide|Steps`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. Exported as `CIFields.lab`, which no other file reads.

## `human`

- Id: `careers-industry/assets/js/field-editor.js#human`
- Page: `/codebase/careers-industry/assets/js/field-editor/#fn-human` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/field-editor.mdx`)

Gives a part of a value a label people can read: from `DICT` when it is there, otherwise from the key itself, like "Short Name" for `shortName`.

- Called by:
  - `careers-industry/assets/js/field-editor.js#editor`
- Reads:
  - global `DICT`: the file's labels for short keys
- Assumes:
  - PURE apart from reading `DICT`.

## `show`

- Id: `careers-industry/assets/js/field-editor.js#show`
- Page: `/codebase/careers-industry/assets/js/field-editor/#fn-show` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/field-editor.mdx`)

Gets text ready to show in a box: in a field that takes HTML, `&amp;` is shown as a plain `&`.

- Called by:
  - `careers-industry/assets/js/field-editor.js#editor`
- Assumes:
  - PURE. Only `&amp;` is turned back into `&`, and only when `html` is true.

## `blank`

- Id: `careers-industry/assets/js/field-editor.js#blank`
- Page: `/codebase/careers-industry/assets/js/field-editor/#fn-blank` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/field-editor.mdx`)

Makes an empty copy of a value with the same shape, for the + Add button: empty text, 0, false, and empty lists.

- Called by:
  - `careers-industry/assets/js/field-editor.js#editor`
- Assumes:
  - PURE. A list of at most six plain values keeps its length (a fixed set of parts); `HIDE` keys keep their value.

## `partsLabels`

- Id: `careers-industry/assets/js/field-editor.js#partsLabels`
- Page: `/codebase/careers-industry/assets/js/field-editor/#fn-partsLabels` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/field-editor.mdx`)

Turns a field's hint into labels for its parts, when the hint is a list or an object of labels rather than a sentence.

- Called by:
  - `careers-industry/assets/js/editor.js#FieldsCards`
- Assumes:
  - PURE. A string hint (a sentence) gives `null`.

## `editor`

- Id: `careers-industry/assets/js/field-editor.js#editor`
- Page: `/codebase/careers-industry/assets/js/field-editor/#fn-editor` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/field-editor.mdx`)

Builds the form fields for one value, to match its shape, and inside each list item or part builds them again for that piece.

- Calls:
  - `careers-industry/assets/js/field-editor.js#el`
  - `careers-industry/assets/js/field-editor.js#show`
  - `careers-industry/assets/js/field-editor.js#row`
  - `careers-industry/assets/js/field-editor.js#itemTitle`
  - `careers-industry/assets/js/field-editor.js#blank`
  - `careers-industry/assets/js/field-editor.js#human`
  - `careers-industry/assets/js/field-editor.js#editor`
- Called by:
  - `careers-industry/assets/js/editor.js#FieldsCards`
  - `careers-industry/assets/js/editor.js#StepEdit.build`
  - `careers-industry/assets/js/field-editor.js#editor`
- Reads:
  - global `TUPLES`: and `HIDE`
  - global `OPEN`: and `SHUT`: which list items were opened or closed, by path
- Writes:
  - dom `the fields it builds`: handed back to the caller, which puts them in the side panel
  - global `OPEN`: and `SHUT`, when an item is opened, closed or added
  - other `the value `v``: changed in place, then passed to `set`
- Sends:
  - other `confirm("Remove this item?")`: from Remove, unless the list holds only plain values
- Assumes:
  - The caller passes a copy as `v`; every `set` hands back that same object, changed in place, so a caller that stores it without copying keeps a live reference. `redraw` must rebuild the fields after a list changes.
  - Remove asks `confirm('Remove this item?')` unless the list holds only plain values.
  - It adds listeners to the fields it builds (input on text and number boxes, change on checkboxes, click on Move up, Move down, Remove and + Add, toggle on list items); those listeners call `set` and `redraw`, not `editor` itself.

Known quirks:

- **dead-code, open** (`field-editor-group-help-unused`, found batch 6 (theme JavaScript)): GROUP_HELP, set as the file loads, is never read.

  Evidence: careers-industry/assets/js/field-editor.js:26-29 define GROUP_HELP; grep finds no other use in the repository.

## `itemTitle`

- Id: `careers-industry/assets/js/field-editor.js#itemTitle`
- Page: `/codebase/careers-industry/assets/js/field-editor/#fn-itemTitle` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/field-editor.mdx`)

Makes a list item's heading: its number and its first bit of text, so a long list is easy to scan.

- Called by:
  - `careers-industry/assets/js/field-editor.js#editor`
- Assumes:
  - PURE. Tags are removed and the text cut to 58 characters plus `…` when over 60.

## `row`

- Id: `careers-industry/assets/js/field-editor.js#row`
- Page: `/codebase/careers-industry/assets/js/field-editor/#fn-row` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/field-editor.mdx`)

Puts a label beside a field, as one row.

- Calls:
  - `careers-industry/assets/js/field-editor.js#el`
- Called by:
  - `careers-industry/assets/js/field-editor.js#editor`
