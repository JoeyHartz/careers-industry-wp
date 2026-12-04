# careers-industry/assets/js/editor.js

The second part of editor.js. How the hidden marks around each piece of wording become boxes staff can type in, how the typed text is read back, and when a section is drawn again.

Page: `/codebase/careers-industry/assets/js/editor/editable-text/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/editable-text.mdx`)

Documented: 112. With facts: 112.

## `strip`

- Id: `careers-industry/assets/js/editor.js#strip`
- Page: `/codebase/careers-industry/assets/js/editor/editable-text/#fn-strip` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/editable-text.mdx`)

Takes every hidden mark out of some text, leaving only the wording.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.progLabel`
  - `careers-industry/assets/js/editor.js#SectionEdit`
  - `careers-industry/assets/js/editor.js#StepEdit`
  - `careers-industry/assets/js/editor.js#layoutSummary`
  - `careers-industry/assets/js/editor.js#process`
- Assumes:
  - PURE. Removes the private-use markers U+E000 to U+E002 and the numbers after U+E000.

## `process`

- Id: `careers-industry/assets/js/editor.js#process`
- Page: `/codebase/careers-industry/assets/js/editor/editable-text/#fn-process` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/editable-text.mdx`)

Turns the marks in a drawn section into editable boxes, one per piece of wording, and decides which of them staff may type in.

- Calls:
  - `careers-industry/assets/js/editor.js#strip`
  - `careers-industry/assets/js/editor.js#valueAt`
  - `careers-industry/assets/js/editor.js#isHtml`
  - `careers-industry/assets/js/editor.js#norm`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#useLive`
- Reads:
  - dom `the drawn box`: text, attributes and the marker characters in them
- Writes:
  - dom `the drawn box`: markers removed; marked wording wrapped in `.ci-edit` boxes made editable, or `.ci-edit-off` with a tooltip when what shows differs from what is stored
- Assumes:
  - `log` is the KEYLOG of the copy of the site's code that drew the HTML; `CUR` holds the wording it was drawn with.

## `norm`

- Id: `careers-industry/assets/js/editor.js#norm`
- Page: `/codebase/careers-industry/assets/js/editor/editable-text/#fn-norm` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/editable-text.mdx`)

Makes two pieces of text comparable: `&amp;` as `&`, non-breaking spaces as spaces, every run of spaces as one, and no spaces at the ends.

- Called by:
  - `careers-industry/assets/js/editor.js#process`
- Assumes:
  - PURE. Only `&amp;`, `&nbsp;` and the non-breaking space character are changed, then spaces are squeezed and trimmed.

## `isHtml`

- Id: `careers-industry/assets/js/editor.js#isHtml`
- Page: `/codebase/careers-industry/assets/js/editor/editable-text/#fn-isHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/editable-text.mdx`)

Says whether a piece of wording takes HTML (bold, links, paragraphs) or is plain text.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.input`
  - `careers-industry/assets/js/editor.js#process`
  - `careers-industry/assets/js/editor.js#useLive.input`
  - `careers-industry/assets/js/editor.js#useLive.key`
- Reads:
  - global `FIELDS`
- Assumes:
  - `@step` is HTML and `@title` is not. For a key not in `FIELDS` it tests the key text itself for a tag, which a wording key never has, so it gives `false`.

Known quirks:

- **question, open** (`editor-is-html-key-tag-test`, found batch 6 (theme JavaScript)): For a key missing from FIELDS, isHtml tests the key text itself for a tag, which no wording key contains, so it always gives false.

  Evidence: careers-industry/assets/js/editor.js:87 `return f ? !!f.html : /<[a-z]/i.test(String(k));`; no key in careers-industry/inc/site-text.json contains a tag.

## `getIn`

- Id: `careers-industry/assets/js/editor.js#getIn`
- Page: `/codebase/careers-industry/assets/js/editor/editable-text/#fn-getIn` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/editable-text.mdx`)

Reads a value deep inside another, by a path of keys and positions, like `['jobs', 0, 'role']`.

- Called by:
  - `careers-industry/assets/js/editor.js#valueAt`
- Assumes:
  - PURE. A missing step on the path gives `undefined` or `null`.

## `setIn`

- Id: `careers-industry/assets/js/editor.js#setIn`
- Page: `/codebase/careers-industry/assets/js/editor/editable-text/#fn-setIn` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/editable-text.mdx`)

Makes a copy of a value with one thing deep inside it changed, by a path of keys and positions.

- Calls:
  - `careers-industry/assets/js/editor.js#clone`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.stepSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tSet`
  - `careers-industry/assets/js/editor.js#SectionEdit.onEdit`
  - `careers-industry/assets/js/editor.js#StepEdit.onEdit`
- Assumes:
  - PURE: copies `v` and changes the copy. An empty path hands back `x`. Every step but the last must exist.

## `valueAt`

- Id: `careers-industry/assets/js/editor.js#valueAt`
- Page: `/codebase/careers-industry/assets/js/editor/editable-text/#fn-valueAt` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/editable-text.mdx`)

Finds the stored value of the wording a box stands for: the block's own wording when it has some, otherwise the default.

- Calls:
  - `careers-industry/assets/js/editor.js#getIn`
- Called by:
  - `careers-industry/assets/js/editor.js#process`
- Reads:
  - global `CUR`: the wording, step and title the box was drawn with
- Assumes:
  - A key the block has no value for falls back to the entry's default `d`.

## `readBack`

- Id: `careers-industry/assets/js/editor.js#readBack`
- Page: `/codebase/careers-industry/assets/js/editor/editable-text/#fn-readBack` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/editable-text.mdx`)

Reads what staff typed in a box, as text or as tidy HTML.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.clean`
  - `careers-industry/assets/js/editor.js#useLive.input`
- Reads:
  - dom `the box's text or HTML`
- Assumes:
  - Plain text: non-breaking spaces become spaces. HTML: `&nbsp;`, a trailing `<br>` and inline styles go.

## `useKey`

- Id: `careers-industry/assets/js/editor.js#useKey`
- Page: `/codebase/careers-industry/assets/js/editor/editable-text/#fn-useKey` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/editable-text.mdx`)

Gives a number that goes up only when a box must be drawn again: when its drawing changed for a reason other than typing in it.

- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
  - `careers-industry/assets/js/editor.js#StepEdit`
- Writes:
  - other `React refs `last`, `n` and `typed``
- Assumes:
  - Must be called on every drawing, in the same order (a React hook).

## `useLive`

- Id: `careers-industry/assets/js/editor.js#useLive`
- Page: `/codebase/careers-industry/assets/js/editor/editable-text/#fn-useLive` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/editable-text.mdx`)

Fills a block's box with its drawing, makes the wording editable, and listens to clicks, keys and typing in it.

- Calls:
  - `careers-industry/assets/js/editor.js#process`
  - `careers-industry/assets/js/editor.js#useLive.stop`
  - `careers-industry/assets/js/editor.js#useLive.key`
  - `careers-industry/assets/js/editor.js#useLive.input`
  - `careers-industry/assets/js/editor.js#useLive.keyCap`
- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
  - `careers-industry/assets/js/editor.js#StepEdit`
- Writes:
  - global `CUR`
  - dom `the box's innerHTML`: only when `deps` change
- Assumes:
  - A React hook. With `ctx.only`, wording with any other key is made not editable.

## `useLive.stop`

- Id: `careers-industry/assets/js/editor.js#useLive.stop`
- Page: `/codebase/careers-industry/assets/js/editor/editable-text/#fn-useLive-stop` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/editable-text.mdx`)

Stops a click on a link, button, label or fold-out heading in a section from doing what it would on the site, so staff can click it to edit its text.

- Runs when:
  - js-event `click on the box (capture)`
- Called by:
  - `careers-industry/assets/js/editor.js#useLive`
- Assumes:
  - Cancels clicks on links, buttons, labels and summaries, so the editor doesn't follow them.

## `useLive.key`

- Id: `careers-industry/assets/js/editor.js#useLive.key`
- Page: `/codebase/careers-industry/assets/js/editor/editable-text/#fn-useLive-key` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/editable-text.mdx`)

Makes three keys behave in a box: Ctrl+A selects only this box's text, Enter adds no line in plain text, and Space types a space inside a button's label.

- Calls:
  - `careers-industry/assets/js/editor.js#isHtml`
- Called by:
  - `careers-industry/assets/js/editor.js#useLive`
  - `careers-industry/assets/js/editor.js#useLive.keyCap`
- Writes:
  - dom `the selection`: Ctrl+A or Cmd+A selects this box's text only
- Assumes:
  - Enter is blocked in plain text and in span boxes; Space in a box inside a button is typed in, not a click.

## `useLive.input`

- Id: `careers-industry/assets/js/editor.js#useLive.input`
- Page: `/codebase/careers-industry/assets/js/editor/editable-text/#fn-useLive-input` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/editable-text.mdx`)

Sends what staff typed in a box to the block, and gives each box its own Undo step.

- Runs when:
  - js-event `input in the box`
- Calls:
  - `careers-industry/assets/js/editor.js#readBack`
  - `careers-industry/assets/js/editor.js#isHtml`
- Called by:
  - `careers-industry/assets/js/editor.js#useLive`
- Reads:
  - global `LAST_EDIT`
- Writes:
  - global `LAST_EDIT`
  - other `the block editor's undo history`: the last change is marked persistent when typing moves to another box, through `__unstableMarkLastChangeAsPersistent` when it exists
- Assumes:
  - Hands the change to the block's `onEdit`.

## `useLive.keyCap`

- Id: `careers-industry/assets/js/editor.js#useLive.keyCap`
- Page: `/codebase/careers-industry/assets/js/editor/editable-text/#fn-useLive-keyCap` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/editable-text.mdx`)

Passes a key press on to `key` only when it happened inside this block's box.

- Runs when:
  - js-event `keydown on the box's window (capture)`
- Calls:
  - `careers-industry/assets/js/editor.js#useLive.key`
- Called by:
  - `careers-industry/assets/js/editor.js#useLive`

## `StepEdit`

- Id: `careers-industry/assets/js/editor.js#StepEdit`
- Page: `/codebase/careers-industry/assets/js/editor/guide-steps/#fn-StepEdit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/guide-steps.mdx`)

Draws one Guide step block: a placeholder for the design type's process steps, a resume step with an Edit this step button, or a portfolio step editable in place and in its side panel.

- Runs when:
  - block `ci/guide-step`: its `edit`; React runs it again on every change
- Calls:
  - `careers-industry/assets/js/editor.js#lib`
  - `careers-industry/assets/js/editor.js#strip`
  - `careers-industry/assets/js/editor.js#clone`
  - `careers-industry/assets/js/editor.js#useKey`
  - `careers-industry/assets/js/editor.js#useLive`
  - `careers-industry/assets/js/editor.js#StepEdit.onEdit`
  - `careers-industry/assets/js/editor.js#StepEdit.pref`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.step`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.processSteps`
  - `careers-industry/assets/js/field-editor.js#editor`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `core/block-editor store`: the blocks beside this one, to number it
- Writes:
  - other `block attribute `step``: from the side panel's fields
  - dom `the step's box and its side-panel box`
- Sends:
  - event `ci-rg-open`: a CustomEvent on window from **Edit this step**, with the section block and the step's number
- Assumes:
  - Process-steps blocks count as the theme default Product Design process steps for every design type. The side panel is not rebuilt while the focus is in it (see the code notes).
  - It returns early for a process-steps block before calling the rest of its React hooks, which is safe only while a block's `process` flag never changes.

Known quirks:

- **bug, open** (`editor-step-edit-list-fields-go-stale`, found batch 6 (theme JavaScript)): A portfolio step's side-panel fields are not rebuilt after a list button is pressed, so the list on screen goes stale and later buttons act on the wrong item.

  field-editor.js calls `set` then `redraw` after Move up, Move down, Remove and + Add (field-editor.js:82-84, 94). The clicked button keeps the focus, so the effect skips the rebuild; `v` has been reordered in place while the rows on screen and their listeners still hold their old indexes.

  Evidence: careers-industry/assets/js/editor.js:864-866 - the effect returns early when `box.contains(box.ownerDocument.activeElement)`; the redraw callback passed to CIFields.editor is `function () { p.setAttributes({ step: clone(v) }); }`, which does not empty the box. Compare FieldsCards.redraw at editor.js:187, which empties the box first (`box.innerHTML = ''`).
- **question, open** (`editor-step-edit-counts-default-process-steps`, found batch 6 (theme JavaScript)): Step numbering counts a process-steps block as the theme default Product Design number of process steps, for every design type and whatever the block's own wording says.

  Evidence: careers-industry/assets/js/editor.js:845-846 `var proc = (META.processSteps('id') || []).length;` used for every step with `process`; META is drawn with no block wording (editor.js:24), and processSteps reads `G.PGP[prog] || G.PGP.id` (site.js:1728).

## `StepEdit.onEdit`

- Id: `careers-industry/assets/js/editor.js#StepEdit.onEdit`
- Page: `/codebase/careers-industry/assets/js/editor/guide-steps/#fn-StepEdit-onEdit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/guide-steps.mdx`)

Stores what staff typed in a portfolio step's wording into the block.

- Calls:
  - `careers-industry/assets/js/editor.js#setIn`
- Called by:
  - `careers-industry/assets/js/editor.js#StepEdit`
- Writes:
  - other `block attribute `step``
  - other `refs `stepNow` and `self``

## `StepEdit.pref`

- Id: `careers-industry/assets/js/editor.js#StepEdit.pref`
- Page: `/codebase/careers-industry/assets/js/editor/guide-steps/#fn-StepEdit-pref` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/guide-steps.mdx`)

Keeps the side panel's box for a portfolio step's fields, once WordPress has made it.

- Called by:
  - `careers-industry/assets/js/editor.js#StepEdit`
- Writes:
  - other `React state `pbox``

## `done`

- Id: `careers-industry/assets/js/editor.js#done`
- Page: `/codebase/careers-industry/assets/js/editor/panels-and-blocks/#fn-done` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/panels-and-blocks.mdx`)

Removes the hidden iframe that took a page's snapshot, and stops listening for its message.

- Runs when:
  - timer `setTimeout 30 s after the snapshot iframe is made`
- Called by:
  - `careers-industry/assets/js/editor.js#onMsg`
- Writes:
  - dom `the snapshot iframe`: removed
  - global `snapFrame`: cleared when it is this iframe
- Assumes:
  - Safe to run twice.

## `onMsg`

- Id: `careers-industry/assets/js/editor.js#onMsg`
- Page: `/codebase/careers-industry/assets/js/editor/panels-and-blocks/#fn-onMsg` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/panels-and-blocks.mdx`)

Listens for the snapshot's page saying it has finished.

- Runs when:
  - js-event `message on window`: while a snapshot is being taken
- Calls:
  - `careers-industry/assets/js/editor.js#done`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `the message`: its origin and `data.ciSnapshot`

## `isActive`

- Id: `careers-industry/assets/js/editor.js#isActive`
- Page: `/codebase/careers-industry/assets/js/editor/panels-and-blocks/#fn-isActive` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/panels-and-blocks.mdx`)

Tells the block editor which whole-section variation a section block is: the one for its section, when it isn't a feature.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. A whole section: same `s` and no `c`.

## `isActive~2`

- Id: `careers-industry/assets/js/editor.js#isActive~2`
- Page: `/codebase/careers-industry/assets/js/editor/panels-and-blocks/#fn-isActive~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/panels-and-blocks.mdx`)

Tells the block editor which feature variation a section block is: the one for its section, when it is a feature.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. A feature: same `s` and `c` set.

## `ResumeLayoutPanel`

- Id: `careers-industry/assets/js/editor.js#ResumeLayoutPanel`
- Page: `/codebase/careers-industry/assets/js/editor/resume-layout/#fn-ResumeLayoutPanel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-layout.mdx`)

The Layout tab: a list of the example's sections to drag or move with arrows, each with Show and Side column boxes, then Columns, Spacing and Type size, and a way back to the original layout.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.resumeLayout`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.resumeSections`
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel.save`
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel.move`
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel.toggle`
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel.row`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Writes:
  - other `layouts handed to `onChange``: **Back to the original layout** removes this example's entry

Known quirks:

- **text-mismatch, open** (`editor-resume-layout-notice-says-side`, found batch 6 (theme JavaScript)): The notice says to tick "Side" but the checkbox is labeled "Side column".

  Evidence: careers-industry/assets/js/editor.js:350 'Tick “Side” on the sections that go in the side column.' vs :343 label 'Side column'.

## `ResumeLayoutPanel.save`

- Id: `careers-industry/assets/js/editor.js#ResumeLayoutPanel.save`
- Page: `/codebase/careers-industry/assets/js/editor/resume-layout/#fn-ResumeLayoutPanel-save` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-layout.mdx`)

Stores a change to the example's layout: the whole layout with the change on top, put back among every example's layouts.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel`
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel.move`
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel.toggle`
- Writes:
  - other `layouts handed to `onChange``: this example's layout, without `header` in the order

## `ResumeLayoutPanel.move`

- Id: `careers-industry/assets/js/editor.js#ResumeLayoutPanel.move`
- Page: `/codebase/careers-industry/assets/js/editor/resume-layout/#fn-ResumeLayoutPanel-move` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-layout.mdx`)

Moves one section to a new place in the example's order.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel.save`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel`
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel.row`
- Assumes:
  - The new place is kept within the list.

## `ResumeLayoutPanel.toggle`

- Id: `careers-industry/assets/js/editor.js#ResumeLayoutPanel.toggle`
- Page: `/codebase/careers-industry/assets/js/editor/resume-layout/#fn-ResumeLayoutPanel-toggle` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-layout.mdx`)

Adds a section to, or takes it out of, the example's hidden or side-column list.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel.save`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel`
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel.row`

## `ResumeLayoutPanel.row`

- Id: `careers-industry/assets/js/editor.js#ResumeLayoutPanel.row`
- Page: `/codebase/careers-industry/assets/js/editor/resume-layout/#fn-ResumeLayoutPanel-row` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-layout.mdx`)

Draws one section's row in the Layout tab: a grip to drag it, its name, up and down arrows, Show, and Side column when there are two columns.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel.move`
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel.toggle`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel`
- Writes:
  - other `React state `over` and ref `drag``: from its drag listeners
- Assumes:
  - Its row listens for mouseenter, mouseleave, focus, dragstart, dragover, dragleave, drop and dragend, and its buttons and checkboxes for click and change.

Known quirks:

- **dead-code, open** (`editor-panel-css-unused-rl-classes`, found batch 7 (theme styles, data, templates and patterns)): `editor-panel.css` styles `.ci-rl-pin`, `.ci-rl-num`, `.ci-rl-ask` and `.ci-rl-co`, but no script draws these classes. `editor.js` and `guide-editor.js` use the other `ci-rl-*` classes.

  CSS files have no units, so this note sits on `ResumeLayoutPanel.row`, which draws the panel's only built `ci-rl` class.

  Evidence: editor-panel.css:40-43 (.ci-rl-pin, .ci-rl-num), 55-56 (.ci-rl-ask), 59-60 (.ci-rl-co). A whole-word grep over careers-industry and careers-industry-core *.js/*.php finds 0 hits for each. The only built ci-rl class is 'ci-rl-row' + ' off'/' over'/' sel' (editor.js:331).

## `glSummary`

- Id: `careers-industry/assets/js/editor.js#glSummary`
- Page: `/codebase/careers-industry/assets/js/editor/resume-layout/#fn-glSummary` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-layout.mdx`)

Says in one line how much of the portfolio guide's layout has changed: how many example pages, in how many design types.

- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Assumes:
  - PURE. Counts changed pages across both formats; one sentence.

## `layoutSummary`

- Id: `careers-industry/assets/js/editor.js#layoutSummary`
- Page: `/codebase/careers-industry/assets/js/editor/resume-layout/#fn-layoutSummary` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-layout.mdx`)

Says, for each example resume, what its layout changed from the original: reordered, some hidden, two columns, other spacing or type size.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.resumeLayout`
  - `careers-industry/assets/js/editor.js#strip`
- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Assumes:
  - PURE apart from drawing the layouts with the site's code.

## `ResumeGuideWindow.askClose`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.askClose`
- Page: `/codebase/careers-industry/assets/js/editor/resume-side-panel/#fn-ResumeGuideWindow-askClose` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-side-panel.mdx`)

Asks before closing the resume guide window: stops placing a callout, asks "Discard your changes" when the draft has changed, or else closes.

- Runs when:
  - js-event `click on the window's close button or **Cancel**`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.k`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.key`
- Writes:
  - other `React state `pick``
  - other `React state `asking``
- Assumes:
  - Compares the draft as text with `init`.

## `ResumeGuideWindow.k`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.k`
- Page: `/codebase/careers-industry/assets/js/editor/resume-side-panel/#fn-ResumeGuideWindow-k` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-side-panel.mdx`)

Escape anywhere in the editor's page: closes the "Discard your changes" question, or asks to close the window.

- Runs when:
  - js-event `keydown on the editor's document (capture)`: while the window is open
- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.askClose`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Writes:
  - other `React state `asking``

## `ResumeGuideWindow.setSteps`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.setSteps`
- Page: `/codebase/careers-industry/assets/js/editor/resume-side-panel/#fn-ResumeGuideWindow-setSteps` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-side-panel.mdx`)

Puts a new list of steps in the draft, picks a step if asked, and draws the window and preview again.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.bumpEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.redraw`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.moveStep`
- Writes:
  - other `the window's draft `D``: `steps`
  - other `React state `si``

## `ResumeGuideWindow.moveStep`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.moveStep`
- Page: `/codebase/careers-industry/assets/js/editor/resume-side-panel/#fn-ResumeGuideWindow-moveStep` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-side-panel.mdx`)

Moves one step to another place in the list, keeping the step on show the same.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.setSteps`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`

## `ResumeGuideWindow.setSecs`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.setSecs`
- Page: `/codebase/careers-industry/assets/js/editor/resume-side-panel/#fn-ResumeGuideWindow-setSecs` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-side-panel.mdx`)

Turns one section on or off in what the step on show lights up, keeping the sections in the resume's order.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.resumeSections`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.stepSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.bumpEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.redraw`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`

## `ResumeGuideWindow.soft`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.soft`
- Page: `/codebase/careers-industry/assets/js/editor/resume-side-panel/#fn-ResumeGuideWindow-soft` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-side-panel.mdx`)

Draws the preview again a quarter of a second after the last change, so typing in the side panel doesn't redraw on every letter.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.redraw`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tEdit`
- Writes:
  - other `ref `softT`, the waiting timer`
- Assumes:
  - Waits 250 ms.

## `ResumeGuideWindow.exEdit`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.exEdit`
- Page: `/codebase/careers-industry/assets/js/editor/resume-side-panel/#fn-ResumeGuideWindow-exEdit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-side-panel.mdx`)

Changes the example on show in the draft, then draws the preview again, at once or after a short wait.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exGet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.bumpEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.redraw`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.soft`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab.mv`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab.setF`

## `ResumeGuideWindow.tEdit`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.tEdit`
- Page: `/codebase/careers-industry/assets/js/editor/resume-side-panel/#fn-ResumeGuideWindow-tEdit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-side-panel.mdx`)

Changes one piece of shared wording in the draft, like a section's heading, then draws the preview again after a short wait.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.bumpEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.soft`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab`

## `ResumeGuideWindow.sectionTab`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab`
- Page: `/codebase/careers-industry/assets/js/editor/resume-side-panel/#fn-ResumeGuideWindow-sectionTab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-side-panel.mdx`)

Builds the Section tab: everything in one section of the example, as boxes, with buttons to move, remove and add entries and bullets.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exGet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tGet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab.lay`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab.getF`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab.setF`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab.mv`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.resumeLayout`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.resumeSections`
  - `careers-industry/assets/js/editor.js#clone`
  - `careers-industry/assets/js/editor.js#RichText`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`

## `ResumeGuideWindow.sectionTab.lay`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab.lay`
- Page: `/codebase/careers-industry/assets/js/editor/resume-side-panel/#fn-ResumeGuideWindow-sectionTab-lay` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-side-panel.mdx`)

Hides or shows the picked section, or puts it in or out of the side column, in the draft's layout for this example.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.bumpEdit`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab`
- Writes:
  - other `the window's draft `D``: `l`, this example's layout

## `ResumeGuideWindow.sectionTab.getF`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab.getF`
- Page: `/codebase/careers-industry/assets/js/editor/resume-side-panel/#fn-ResumeGuideWindow-sectionTab-getF` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-side-panel.mdx`)

Reads one part of an entry: the entry itself when the part is `null`.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab`
- Assumes:
  - PURE.

## `ResumeGuideWindow.sectionTab.setF`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab.setF`
- Page: `/codebase/careers-industry/assets/js/editor/resume-side-panel/#fn-ResumeGuideWindow-sectionTab-setF` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-side-panel.mdx`)

Changes one part of an entry in the draft's example.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exEdit`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab`

## `ResumeGuideWindow.sectionTab.mv`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab.mv`
- Page: `/codebase/careers-industry/assets/js/editor/resume-side-panel/#fn-ResumeGuideWindow-sectionTab-mv` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-side-panel.mdx`)

Moves one entry of the picked section's list to another place.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exEdit`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab`

## `ResumeGuideWindow.progLabel`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.progLabel`
- Page: `/codebase/careers-industry/assets/js/editor/resume-side-panel/#fn-ResumeGuideWindow-progLabel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-side-panel.mdx`)

Finds the name of one example, like "Industrial Design", for its button.

- Calls:
  - `careers-industry/assets/js/editor.js#strip`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`

## `EditableText`

- Id: `careers-industry/assets/js/editor.js#EditableText`
- Page: `/codebase/careers-industry/assets/js/editor/resume-text-boxes/#fn-EditableText` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-text-boxes.mdx`)

A one-line plain-text box that keeps the text cursor in place while staff type. Enter finishes editing.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Writes:
  - dom `the box's text`: only when it doesn't have the focus
- Assumes:
  - A React component. Its box listens for input, keydown and click; Enter blurs the box.

## `cleanHtml`

- Id: `careers-industry/assets/js/editor.js#cleanHtml`
- Page: `/codebase/careers-industry/assets/js/editor/resume-text-boxes/#fn-cleanHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-text-boxes.mdx`)

Tidies the HTML a formatted text box holds: no `&nbsp;`, no inline styles, no line break at the end, and no paragraph or `div` tags.

- Called by:
  - `careers-industry/assets/js/editor.js#RichText`
  - `careers-industry/assets/js/editor.js#RichText.cmd`
- Assumes:
  - PURE.

## `RichText`

- Id: `careers-industry/assets/js/editor.js#RichText`
- Page: `/codebase/careers-industry/assets/js/editor/resume-text-boxes/#fn-RichText` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-text-boxes.mdx`)

A one-line text box with formatting: while it has the focus, a small bar offers Bold, Italic, Underline, Link and Clear.

- Calls:
  - `careers-industry/assets/js/editor.js#cleanHtml`
  - `careers-industry/assets/js/editor.js#RichText.cmd`
  - `careers-industry/assets/js/editor.js#RichText.b`
  - `careers-industry/assets/js/editor.js#RichText.apply`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab`
- Writes:
  - dom `the box's HTML`: only when it doesn't have the focus
  - other `React state `foc` and `link`, ref `keep``
- Assumes:
  - A React component. The box listens for focus, blur, input and keydown.

## `RichText.cmd`

- Id: `careers-industry/assets/js/editor.js#RichText.cmd`
- Page: `/codebase/careers-industry/assets/js/editor/resume-text-boxes/#fn-RichText-cmd` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-text-boxes.mdx`)

Runs one formatting command on the selected text, then reports the box's new HTML.

- Runs when:
  - js-event `click on **B**, **I**, **U** or **Clear** in the bar`
- Calls:
  - `careers-industry/assets/js/editor.js#cleanHtml`
- Called by:
  - `careers-industry/assets/js/editor.js#RichText`
  - `careers-industry/assets/js/editor.js#RichText.apply`
- Writes:
  - dom `the box's HTML`: through `document.execCommand`

## `RichText.b`

- Id: `careers-industry/assets/js/editor.js#RichText.b`
- Page: `/codebase/careers-industry/assets/js/editor/resume-text-boxes/#fn-RichText-b` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-text-boxes.mdx`)

Makes one button for a formatted box's bar, one that doesn't take the focus away from the box.

- Called by:
  - `careers-industry/assets/js/editor.js#RichText`
- Writes:
  - dom `a new button`
- Assumes:
  - Cancels mousedown so the box keeps the focus.

## `RichText.apply`

- Id: `careers-industry/assets/js/editor.js#RichText.apply`
- Page: `/codebase/careers-industry/assets/js/editor/resume-text-boxes/#fn-RichText-apply` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-text-boxes.mdx`)

Sets, changes or takes off the link on the remembered words, then closes the link box.

- Runs when:
  - js-event `click on **Apply** in the link box`
  - js-event `keydown Enter in the link address`
- Calls:
  - `careers-industry/assets/js/editor.js#RichText.cmd`
- Called by:
  - `careers-industry/assets/js/editor.js#RichText`
- Writes:
  - dom `the selection`: the remembered words selected again
  - other `React state `link``
- Assumes:
  - Only `http://`, `https://`, `mailto:`, `tel:`, `#` and `/` addresses become links; others are dropped without a message.

## `deent`

- Id: `careers-industry/assets/js/editor.js#deent`
- Page: `/codebase/careers-industry/assets/js/editor/resume-text-boxes/#fn-deent` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-text-boxes.mdx`)

Turns HTML codes in text, like `&amp;`, into the characters they stand for.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Assumes:
  - PURE. A textarea decodes the codes without running anything.

## `ResumeGuideWindow.rel`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.rel`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-rel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Measures where an element is, relative to the preview's top-left corner, so a toolbar can be placed beside it.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showB`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showIt`
- Reads:
  - dom `element and preview positions`

## `ResumeGuideWindow.lit`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.lit`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-lit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Says whether a section is one the step on show lights up.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.dup`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.selInfo`
- Reads:
  - dom `the section's class `on``

## `ResumeGuideWindow.bar`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.bar`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-bar` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Makes one empty, hidden toolbar in the layer over the preview.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Writes:
  - dom `a hidden toolbar in the overlay layer`

## `ResumeGuideWindow.btn`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.btn`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-btn` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Adds one button to a toolbar, one that doesn't take the focus or the selection away.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.linkUi`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showB`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showIt`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showSel`
- Writes:
  - dom `a toolbar button`

## `ResumeGuideWindow.listOf`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.listOf`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-listOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Reads which list and which entry an element of the example stands for, from its `data-it`, like `jobs.1`.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showIt`
- Reads:
  - dom `data-it`
- Assumes:
  - PURE apart from that read.

## `ResumeGuideWindow.editList`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.editList`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-editList` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Changes one list of the example resume, then stores the example and draws the preview again.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exGet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.bumpEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.redraw`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showB`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showIt`
- Writes:
  - other `the window's draft `D``: the example on show

## `ResumeGuideWindow.showIt`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.showIt`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-showIt` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Shows the entry toolbar beside one entry of the example resume (move up, move down, add one below, remove), or hides it.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.listOf`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.btn`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.editList`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.rel`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exGet`
  - `careers-industry/assets/js/editor.js#clone`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.leave`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.move`
- Writes:
  - dom `the entry toolbar and the entry's outline`

## `ResumeGuideWindow.showB`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.showB`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-showB` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Shows the bullet toolbar above one bullet of an entry (+ Bullet and ×), or hides it.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.btn`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.editList`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.rel`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exGet`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.leave`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.move`
- Writes:
  - dom `the bullet toolbar`
- Assumes:
  - Sets the toolbar's left edge twice; the first value is overwritten.

Known quirks:

- **dead-code, open** (`editor-show-b-left-set-twice`, found batch 6 (theme JavaScript)): The bullet toolbar's left position is set twice; the first value is always overwritten.

  Evidence: careers-industry/assets/js/editor.js:599 `bBar.style.left = (pg.l + 4) + 'px'` then :600 `bBar.style.left = Math.max(pg.l + 4, q.l - 4) + 'px';`

## `ResumeGuideWindow.selInfo`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.selInfo`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-selInfo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Reads the words staff selected in a lit section of the example, as a callout's place.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.lit`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showSel`
- Reads:
  - dom `the preview's selection`
- Assumes:
  - Keeps at most 120 characters of the selected words.

## `ResumeGuideWindow.richHost`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.richHost`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-richHost` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Finds the box of formatted wording the selection is in, if any.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showSel`
- Reads:
  - dom `the preview's selection`

## `ResumeGuideWindow.fmt`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.fmt`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-fmt` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Runs one formatting command on the selection in the preview, then shows the selection bar again.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showSel`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showSel`
- Writes:
  - dom `the selected wording`: through `execCommand`; the input listener stores it

## `ResumeGuideWindow.linkUi`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.linkUi`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-linkUi` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Turns the selection bar into a box for a link's address, with Apply and Cancel.

- Runs when:
  - js-event `click on **Link** in the selection bar`
- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.btn`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.linkUi.apply`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showSel`
- Reads:
  - dom `the preview's selection`
- Writes:
  - dom `the selection bar`: the address box, Apply and Cancel

## `ResumeGuideWindow.linkUi.apply`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.linkUi.apply`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-linkUi-apply` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Sets, changes or takes off the link on the remembered words in the preview, then hides the bar.

- Runs when:
  - js-event `click on **Apply** in the selection bar`
  - js-event `keydown Enter in the link address`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.linkUi`
- Writes:
  - dom `the selected wording`: link set or removed through `execCommand`
  - dom `the selection bar`: hidden

## `ResumeGuideWindow.showSel`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.showSel`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-showSel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Shows the selection bar above the selected words: formatting buttons in formatted wording, and callout buttons in a lit section.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.selInfo`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.richHost`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.btn`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.fmt`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.linkUi`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.annGet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.annSet`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.fmt`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.up`
- Writes:
  - dom `the selection bar`

## `ResumeGuideWindow.move`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.move`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-move` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Follows the mouse over the preview, showing the entry and bullet toolbars for what it is over, and hiding them half a second after it leaves.

- Runs when:
  - js-event `mousemove in the preview's document`
- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showIt`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showB`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Assumes:
  - Hides a toolbar 500 ms after the mouse leaves its entry or bullet.

## `ResumeGuideWindow.leave`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.leave`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-leave` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Hides the toolbars half a second after the mouse leaves the preview altogether.

- Runs when:
  - js-event `mouseout in the preview's document`
- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showIt`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showB`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`

## `ResumeGuideWindow.click`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.click`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-click` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Handles clicks in the preview: a callout's × removes it, its number starts pointing it somewhere else, a strength chip switches the example bullet, and a section is picked.

- Runs when:
  - js-event `click in the preview's document`
- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.annGet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.annSet`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Writes:
  - other `React state `pick``
  - other `React state `exK``
  - other `React state `sel``

## `ResumeGuideWindow.up`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.up`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-up` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Shows the selection bar a moment after the mouse button or a key is let go.

- Runs when:
  - js-event `mouseup in the preview's document`
  - js-event `keyup in the preview's document`
- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showSel`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`

## `ResumeGuideWindow.down`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.down`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-down` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Starts dragging a callout's pin when the pointer is pressed on it.

- Runs when:
  - js-event `pointerdown in the preview's document (capture)`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Writes:
  - other `the drag in progress, `drag``

## `ResumeGuideWindow.dmove`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.dmove`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-dmove` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Moves a ghost of the pin with the pointer while it is dragged.

- Runs when:
  - js-event `pointermove in the preview's document`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Writes:
  - dom `the ghost pin in the overlay layer`
- Assumes:
  - The ghost appears after 4 pixels of movement.

## `ResumeGuideWindow.dup`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.dup`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-dup` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Drops a dragged pin: the callout now points at that spot of a lit section.

- Runs when:
  - js-event `pointerup in the preview's document`
- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.lit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.annGet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.annSet`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Writes:
  - dom `the ghost pin`: removed
- Assumes:
  - The spot is stored as percents of the section's size, one decimal.

## `ResumeGuideWindow.spot`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.spot`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-spot` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Works out what a click would point a callout at: the tagged part under the pointer, or, with Alt held or with no part, that exact spot.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.ck`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.mv`
- Reads:
  - dom `the section and tagged part under the pointer`
  - other ``partName`, from `META.resumeParts``

## `ResumeGuideWindow.mv`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.mv`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-mv` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

While placing a callout, shows a tag by the pointer saying what a click would point at.

- Runs when:
  - js-event `mousemove in the preview's document`: only while placing a callout
- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.spot`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Writes:
  - dom `the tag beside the pointer`

## `ResumeGuideWindow.dn`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.dn`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-dn` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

While placing a callout, stops a press on the example from selecting text.

- Runs when:
  - js-event `mousedown in the preview's document (capture)`: only while placing a callout
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`

## `ResumeGuideWindow.ck`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.ck`
- Page: `/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins/#fn-ResumeGuideWindow-ck` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-toolbars-and-pins.mdx`)

Places a callout with a click: moves the one being pointed elsewhere, or adds a new one in reading order.

- Runs when:
  - js-event `click in the preview's document (capture)`: only while placing a callout
- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.spot`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.annGet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.annSet`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Reads:
  - other ``R.current.marks`, what each callout marks`
- Writes:
  - other `React state `pick``

## `ResumeGuideWindow`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

The resume guide's editing window: a draft of the whole guide, a live preview staff edit in place, toolbars and pins over the preview, and a side panel with three tabs. Done hands the draft back.

- Runs when:
  - js-event `click on **Edit the resume guide**`: in the resume guide section's side panel or under it; `SectionEdit` draws the window
  - js-event `ci-rg-open on window`: through `SectionEdit.h`
- Calls:
  - `careers-industry/assets/js/editor.js#clone`
  - `careers-industry/assets/js/editor.js#setIn`
  - `careers-industry/assets/js/editor.js#process`
  - `careers-industry/assets/js/editor.js#strip`
  - `careers-industry/assets/js/editor.js#deent`
  - `careers-industry/assets/js/editor.js#lib`
  - `careers-industry/assets/js/editor.js#EditableText`
  - `careers-industry/assets/js/editor.js#ResumeLayoutPanel`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.bumpEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.redraw`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.fieldDefault`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tGet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exGet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.stepSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.annGet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.annSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.r.fit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.here`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.clean`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.input`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.key`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.rel`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.lit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.bar`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.btn`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.listOf`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.editList`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showIt`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showB`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.selInfo`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.richHost`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.fmt`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.linkUi`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showSel`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.move`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.leave`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.click`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.up`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.down`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.dmove`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.dup`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.spot`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.mv`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.dn`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.ck`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.askClose`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.k`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.setSteps`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.moveStep`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.setSecs`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.soft`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.progLabel`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.resumeSections`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.render`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.step`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.guideDoc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.exHtml`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.log`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins`
- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Reads:
  - global `window.CI_ED`: `css` and `fontCss`, for the preview
  - global `META.resumeParts`
- Writes:
  - dom `the preview iframe's document`: written whole once, then redrawn
  - other `the window's draft `D``: copies of the layouts, wording and steps
  - global `CUR`
- Sends:
  - http `GET the site's style files`: the preview iframe loads each address in `CI_ED.css`
- Assumes:
  - Nothing reaches the block until **Done**, which hands the draft to `onDone`.

## `ResumeGuideWindow.bumpEdit`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.bumpEdit`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow-bumpEdit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

Draws the window again after an edit, without drawing the preview again.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.annSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.editList`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.input`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab.lay`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.setSecs`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.setSteps`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tEdit`
- Writes:
  - other `React state `edits``

## `ResumeGuideWindow.redraw`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.redraw`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow-redraw` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

Draws the preview again from the draft.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.annSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.editList`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.setSecs`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.setSteps`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.soft`
- Writes:
  - other `React state `redraws``

## `ResumeGuideWindow.fieldDefault`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.fieldDefault`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow-fieldDefault` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

Gives a copy of a wording field's default value.

- Calls:
  - `careers-industry/assets/js/editor.js#clone`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tGet`
- Reads:
  - global `FIELDS`

## `ResumeGuideWindow.tGet`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.tGet`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow-tGet` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

Reads one wording key from the draft, or its default when the draft has none.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.fieldDefault`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exGet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tSet`
- Reads:
  - other `the window's draft `D``: `t`

## `ResumeGuideWindow.tSet`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.tSet`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow-tSet` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

Changes one wording key in the draft, or one part deep inside it.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tGet`
  - `careers-industry/assets/js/editor.js#setIn`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.input`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tEdit`
- Writes:
  - other `the window's draft `D``: `t`, as a new object

## `ResumeGuideWindow.exGet`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.exGet`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow-exGet` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

Reads the example resume on show from the draft, as a fresh copy in today's shape.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tGet`
  - `careers-industry/assets/js/editor.js#clone`
  - `careers-industry/assets/js/site.js#window.CI_SITE.rsNorm`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.editList`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.input`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showB`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showIt`
- Assumes:
  - Hands back a copy, put in the shape the site uses.

## `ResumeGuideWindow.exSet`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.exSet`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow-exSet` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

Puts a changed example resume back in the draft.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tSet`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.editList`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.input`

## `ResumeGuideWindow.stepSet`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.stepSet`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow-stepSet` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

Changes one part of the step on show, in the draft.

- Calls:
  - `careers-industry/assets/js/editor.js#setIn`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.annSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.input`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.setSecs`
- Writes:
  - other `the window's draft `D``: `steps`, the step on show replaced

## `ResumeGuideWindow.annGet`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.annGet`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow-annGet` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

Reads a copy of the step's callouts, straight from the draft.

- Calls:
  - `careers-industry/assets/js/editor.js#clone`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.ck`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.click`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.dup`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showSel`
- Reads:
  - other `the window's draft `D``: the step's `ann`

## `ResumeGuideWindow.annSet`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.annSet`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow-annSet` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

Stores the step's callouts, and draws the window and the preview again.

- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.stepSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.bumpEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.redraw`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.ck`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.click`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.dup`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showSel`
- Writes:
  - other `ref `focusAnn``

## `ResumeGuideWindow.r.fit`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.r.fit`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow-r-fit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

Scales the example resume to fit the space beside the step, between half size and 1.4 times.

- Runs when:
  - js-event `ResizeObserver on the preview iframe`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Reads:
  - dom `the width of the example's column`
- Writes:
  - dom `zoom on the example`: between 0.5 and 1.4

## `ResumeGuideWindow.here`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.here`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow-here` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

Says whether a section is on the example shown.

- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Reads:
  - dom `the example's sections`

## `ResumeGuideWindow.clean`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.clean`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow-clean` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

Reads a box's text from the preview without the window's extras: pins, phrase wrappers, `{label}` chips and callout marks.

- Calls:
  - `careers-industry/assets/js/editor.js#readBack`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.input`
- Reads:
  - dom `a copy of the box`: pins, text wrappers, word chips and marks removed

## `ResumeGuideWindow.input`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.input`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow-input` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

Puts what staff typed in the preview into the draft: into the example for a chip, into the step for a step's text, or into the wording.

- Runs when:
  - js-event `input in the preview's document`
- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exGet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.bumpEdit`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.stepSet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.clean`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.tSet`
  - `careers-industry/assets/js/editor.js#isHtml`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Writes:
  - other `the window's draft `D``
- Assumes:
  - The page title (`@title`) is not edited here.

## `ResumeGuideWindow.key`

- Id: `careers-industry/assets/js/editor.js#ResumeGuideWindow.key`
- Page: `/codebase/careers-industry/assets/js/editor/resume-window/#fn-ResumeGuideWindow-key` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/resume-window.mdx`)

Handles keys in the preview: Escape steps back (cancel placing a callout, leave a box, or ask to close), and Ctrl+A, Enter and Space behave in boxes.

- Runs when:
  - js-event `keydown in the preview's document (capture)`
- Calls:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.askClose`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
- Writes:
  - dom `the selection and focus`
  - other `React state `pick``

## `useEditorInfo`

- Id: `careers-industry/assets/js/editor.js#useEditorInfo`
- Page: `/codebase/careers-industry/assets/js/editor/section-block/#fn-useEditorInfo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/section-block.mdx`)

Reads three things a section block needs from the editor: its number among the page's numbered sections, the page's title, and which of the site's pages this is.

- Calls:
  - `careers-industry/assets/js/editor.js#isNumbered`
- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Reads:
  - other `core/block-editor store`: the blocks beside this one
  - other `core/editor store`: the post's id and edited title
  - global `window.CI_ED`: `views`, each page's view by post id
- Assumes:
  - A React hook (`useSelect`). The number counts only numbered `ci/section` blocks before this one.

## `SectionEdit`

- Id: `careers-industry/assets/js/editor.js#SectionEdit`
- Page: `/codebase/careers-industry/assets/js/editor/section-block/#fn-SectionEdit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/section-block.mdx`)

What a section block shows and does in the editor: the section drawn as on the site with its wording editable, its side panel, and for the two guides their steps, their example and their windows.

- Runs when:
  - block `ci/section`: its `edit`; React runs it again on every change
- Calls:
  - `careers-industry/assets/js/editor.js#useEditorInfo`
  - `careers-industry/assets/js/editor.js#lib`
  - `careers-industry/assets/js/editor.js#SectionEdit.bump`
  - `careers-industry/assets/js/editor.js#SectionEdit.j`
  - `careers-industry/assets/js/editor.js#SectionEdit.openGE`
  - `careers-industry/assets/js/editor.js#SectionEdit.set`
  - `careers-industry/assets/js/editor.js#SectionEdit.reset`
  - `careers-industry/assets/js/editor.js#SectionEdit.onEdit`
  - `careers-industry/assets/js/editor.js#SectionEdit.h`
  - `careers-industry/assets/js/editor.js#useKey`
  - `careers-industry/assets/js/editor.js#useLive`
  - `careers-industry/assets/js/editor.js#keysFor`
  - `careers-industry/assets/js/editor.js#secTitle`
  - `careers-industry/assets/js/editor.js#strip`
  - `careers-industry/assets/js/editor.js#same`
  - `careers-industry/assets/js/editor.js#layoutSummary`
  - `careers-industry/assets/js/editor.js#glSummary`
  - `careers-industry/assets/js/editor.js#FieldsPanel`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.render`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.progs`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgTypes`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.guideDoc`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `_ci_guide_layout`: portfolio guide only: the edited value and the saved one, to say whether changes are unpublished
  - other `core/block-editor store`: the section's Guide step blocks
  - global `window.CI_ED`: `base.pgLayout`, `featureFraming` and `fields`
- Writes:
  - other `block attributes`: `t`, `l` and `h`
  - post-meta `_ci_guide_layout`: through `editPost` when the layout editor is done; unsaved until the page is updated
  - other `the section's inner blocks`: replaced with new Guide step blocks when either window changed the steps
  - dom `the section's boxes`: through `useLive`
- Assumes:
  - Resume guide sections are read-only in place (`RO`); the portfolio's example document is drawn without markers too.

Known quirks:

- **dead-code, open** (`editor-section-edit-example-mark-always-false`, found batch 6 (theme JavaScript)): `mark: !RO && guide !== 'portfolio'` for the guide's example document is always false, so the example document is never editable in place.

  Evidence: careers-industry/assets/js/editor.js:258; `guide` is only 'resume' or 'portfolio' there (GUIDES at :208, and the memo returns early at :257 when there is no guide), and RO is true for 'resume'.

## `SectionEdit.bump`

- Id: `careers-industry/assets/js/editor.js#SectionEdit.bump`
- Page: `/codebase/careers-industry/assets/js/editor/section-block/#fn-SectionEdit-bump` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/section-block.mdx`)

Adds one to `tick`, so the block draws again and its Wording panel builds its cards again.

- Called by:
  - `careers-industry/assets/js/editor.js#FieldsCards.redraw`
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Writes:
  - other `React state `tick``

## `SectionEdit.j`

- Id: `careers-industry/assets/js/editor.js#SectionEdit.j`
- Page: `/codebase/careers-industry/assets/js/editor/section-block/#fn-SectionEdit-j` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/section-block.mdx`)

Writes a portfolio layout draft as text, or `{}` when there is none, so two drafts can be compared.

- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Assumes:
  - PURE. Anything but a plain object becomes `{}`.

## `SectionEdit.openGE`

- Id: `careers-industry/assets/js/editor.js#SectionEdit.openGE`
- Page: `/codebase/careers-industry/assets/js/editor/section-block/#fn-SectionEdit-openGE` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/section-block.mdx`)

Opens the portfolio layout editor, loading `guide-editor.js` first if it isn't loaded yet.

- Runs when:
  - js-event `click on **Edit layouts**`: in the side panel and under the portfolio guide section
- Calls:
  - `careers-industry/assets/js/editor.js#loadGuideEditor`
- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Writes:
  - other `React state `ge``
  - other `React state `geErr``

## `SectionEdit.set`

- Id: `careers-industry/assets/js/editor.js#SectionEdit.set`
- Page: `/codebase/careers-industry/assets/js/editor/section-block/#fn-SectionEdit-set` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/section-block.mdx`)

Changes one key of the block's wording, starting from the newest wording, and remembers when the change came from typing.

- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
  - `careers-industry/assets/js/editor.js#SectionEdit.onEdit`
- Writes:
  - other `block attribute `t``
  - other `refs `tNow` and `self``
- Assumes:
  - Builds on `tNow`, the newest wording, not the wording of the drawing it came from.

## `SectionEdit.reset`

- Id: `careers-industry/assets/js/editor.js#SectionEdit.reset`
- Page: `/codebase/careers-industry/assets/js/editor/section-block/#fn-SectionEdit-reset` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/section-block.mdx`)

Removes one key from the block's wording, so the section shows the theme's own wording again.

- Called by:
  - `careers-industry/assets/js/editor.js#FieldsCards.b.onclick`
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Writes:
  - other `block attribute `t``: the key removed
  - other `ref `tNow``

## `SectionEdit.onEdit`

- Id: `careers-industry/assets/js/editor.js#SectionEdit.onEdit`
- Page: `/codebase/careers-industry/assets/js/editor/section-block/#fn-SectionEdit-onEdit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/section-block.mdx`)

Takes what staff typed in a box on the section and puts it where it belongs: the page's title, or one key of the block's wording.

- Calls:
  - `careers-industry/assets/js/editor.js#SectionEdit.set`
  - `careers-industry/assets/js/editor.js#setIn`
- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Writes:
  - post `page`: its title, through `editPost`; unsaved until the page is updated
  - other `ref `selfTitle``
- Assumes:
  - Ignores `@step` wording, which belongs to Guide step blocks.

## `SectionEdit.h`

- Id: `careers-industry/assets/js/editor.js#SectionEdit.h`
- Page: `/codebase/careers-industry/assets/js/editor/section-block/#fn-SectionEdit-h` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/section-block.mdx`)

Opens the resume guide window on a given step, when a Guide step of this block asks.

- Runs when:
  - js-event `ci-rg-open on window`: sent by a resume Guide step's **Edit this step**
- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Writes:
  - other `React state `wst``
  - other `React state `ws``
- Assumes:
  - Only for the section block named in `detail.root`.

## `clone`

- Id: `careers-industry/assets/js/editor.js#clone`
- Page: `/codebase/careers-industry/assets/js/editor/setup/#fn-clone` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/setup.mdx`)

Makes a full copy of a value, so changing the copy can't change the original. `null` and `undefined` come back as they are.

- Called by:
  - `careers-industry/assets/js/editor.js#FieldsCards`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.annGet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.exGet`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.fieldDefault`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.sectionTab`
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow.showIt`
  - `careers-industry/assets/js/editor.js#StepEdit`
  - `careers-industry/assets/js/editor.js#setIn`
- Assumes:
  - PURE. The value can be written as JSON; `null` and `undefined` come back as they are.

## `same`

- Id: `careers-industry/assets/js/editor.js#same`
- Page: `/codebase/careers-industry/assets/js/editor/setup/#fn-same` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/setup.mdx`)

Says whether two values are the same, by comparing them as JSON text.

- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Assumes:
  - PURE. Compares JSON text, so key order matters.

## `lib`

- Id: `careers-industry/assets/js/editor.js#lib`
- Page: `/codebase/careers-industry/assets/js/editor/setup/#fn-lib` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/setup.mdx`)

Makes a fresh copy of the site's drawing code that uses the wording it is given, marks every piece of wording, and treats wording shared from another page as locked.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/editor.js#SectionEdit`
  - `careers-industry/assets/js/editor.js#StepEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.migrate`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restoreVer`
- Reads:
  - global `window.CI_ED`: `base`, plus `shared` and `sharedFrom` read once as the file loads
- Writes:
  - global `window.CI_EDITOR`: set to `true`
- Assumes:
  - Every call makes a new copy of the site's code with this wording; shared wording from other pages overrides the block's own and is locked.
  - Setting `window.CI_EDITOR` here changes nothing: `site.js` reads it only as it loads, after `sections.php` has set it. `editor: true` is what makes `window.CI_SITE` hand back its tools (see the code notes).

Known quirks:

- **dead-code, open** (`editor-lib-ci-editor-flag-no-effect`, found batch 6 (theme JavaScript)): `window.CI_EDITOR = true` in lib changes nothing: site.js reads it only once, as it loads, and sections.php has already set it before site.js loads.

  Evidence: careers-industry/assets/js/editor.js:21; careers-industry/assets/js/site.js:1740 `if (!window.CI_EDITOR) window.CI_SITE(window.CI);` is the only read; careers-industry/inc/sections.php:173 adds `window.CI_EDITOR = true;` before ci-site-lib. Inside CI_SITE it is `CI.editor` (site.js:55, 1733) that makes it hand back editorApi.

## `loadGuideEditor`

- Id: `careers-industry/assets/js/editor.js#loadGuideEditor`
- Page: `/codebase/careers-industry/assets/js/editor/setup/#fn-loadGuideEditor` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/setup.mdx`)

Loads the portfolio guide's layout editor, `guide-editor.js`, the first time staff ask for it, and says whether that worked.

- Calls:
  - `careers-industry/assets/js/editor.js#loadGuideEditor.sc.onload`
- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit.openGE`
- Reads:
  - global `window.CIGuideEditor`
  - global `window.CI_ED`: `guideEditor`, the address of `guide-editor.js`
- Writes:
  - dom `a <script> in <head>`: only when the layout editor isn't loaded yet
- Sends:
  - http `GET guide-editor.js`: the browser loads the script
- Assumes:
  - A failed load calls `fail`; a second click after a failure adds another script tag.

## `loadGuideEditor.sc.onload`

- Id: `careers-industry/assets/js/editor.js#loadGuideEditor.sc.onload`
- Page: `/codebase/careers-industry/assets/js/editor/setup/#fn-loadGuideEditor-sc-onload` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/setup.mdx`)

Checks that `guide-editor.js` set up `window.CIGuideEditor` once its script has loaded.

- Runs when:
  - js-event `load of the guide-editor.js script`
- Called by:
  - `careers-industry/assets/js/editor.js#loadGuideEditor`
- Reads:
  - global `window.CIGuideEditor`
- Assumes:
  - A script that loads without setting `CIGuideEditor` counts as a failure.

## `isNumbered`

- Id: `careers-industry/assets/js/editor.js#isNumbered`
- Page: `/codebase/careers-industry/assets/js/editor/setup/#fn-isNumbered` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/setup.mdx`)

Says whether a section shows a number in its small heading (its eyebrow), like "2.1", so the editor can number the page's sections the way the site does.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.render`
- Called by:
  - `careers-industry/assets/js/editor.js#useEditorInfo`
- Reads:
  - global `NUMBERED`: answers already worked out
  - global `SECS`
- Writes:
  - global `NUMBERED`
- Assumes:
  - Draws the section once with number 1 and looks for an eyebrow numbered `N.1` or `01 — `; a section that fails to draw counts as not numbered.

## `secTitle`

- Id: `careers-industry/assets/js/editor.js#secTitle`
- Page: `/codebase/careers-industry/assets/js/editor/setup/#fn-secTitle` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/setup.mdx`)

Gives a section's name with its page, like "Events › Event calendar", for the editor's labels.

- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Reads:
  - global `SECS`
  - global `PAGE_NAMES`: `CI_ED.pages`
- Assumes:
  - PURE apart from those reads. An unknown id comes back as it is.

## `keysFor`

- Id: `careers-industry/assets/js/editor.js#keysFor`
- Page: `/codebase/careers-industry/assets/js/editor/wording-panel/#fn-keysFor` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/wording-panel.mdx`)

Lists the wording fields a section uses, from the beginnings of keys `site.js` says it reads.

- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Reads:
  - global `META.keys`: from the site's code
  - global `FIELD_LIST`: `CI_ED.fields`
- Assumes:
  - A prefix ending in `=` matches that key exactly; `-` matches nothing.

## `fieldText`

- Id: `careers-industry/assets/js/editor.js#fieldText`
- Page: `/codebase/careers-industry/assets/js/editor/wording-panel/#fn-fieldText` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/wording-panel.mdx`)

Makes the text a field is found by: its label and its words, in lowercase, with tags and list punctuation taken out.

- Called by:
  - `careers-industry/assets/js/editor.js#FieldsCards`
- Assumes:
  - PURE. Lowercase; tags and JSON brackets and quotes become spaces.

## `FieldsPanel`

- Id: `careers-industry/assets/js/editor.js#FieldsPanel`
- Page: `/codebase/careers-industry/assets/js/editor/wording-panel/#fn-FieldsPanel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/wording-panel.mdx`)

The Wording panel's content: the cards, and, for a section with six fields or more, a filter box that hides the cards that don't match.

- Calls:
  - `careers-industry/assets/js/editor.js#FieldsCards`
- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Reads:
  - dom `data-q on each card`
- Writes:
  - other `React state: the filter text`
  - dom `hidden on each card`
- Assumes:
  - A section with fewer than six fields gets no filter box.

## `FieldsCards`

- Id: `careers-industry/assets/js/editor.js#FieldsCards`
- Page: `/codebase/careers-industry/assets/js/editor/wording-panel/#fn-FieldsCards` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/wording-panel.mdx`)

Builds one card per wording field: its label, an Original button when the block has changed it, its hint, where else it shows, and its form fields.

- Calls:
  - `careers-industry/assets/js/editor.js#fieldText`
  - `careers-industry/assets/js/editor.js#clone`
  - `careers-industry/assets/js/editor.js#FieldsCards.b.onclick`
  - `careers-industry/assets/js/editor.js#FieldsCards.redraw`
  - `careers-industry/assets/js/field-editor.js#editor`
  - `careers-industry/assets/js/field-editor.js#partsLabels`
- Called by:
  - `careers-industry/assets/js/editor.js#FieldsPanel`
- Reads:
  - global `SHARED_FROM`: `CI_ED.sharedFrom`
  - global `window.CI_ED`: `sharedTo`
  - global `PG_PAGE_KEYS`
  - dom `whether the focus is in the box`
- Writes:
  - dom `the Wording panel's cards`: rebuilt unless the focus is in the box
- Assumes:
  - The value handed to `CIFields.editor` is a copy, but each change is stored as that same object, which the fields go on changing in place (see the code notes).

Known quirks:

- **bug, open** (`editor-fields-cards-shares-live-object`, found batch 6 (theme JavaScript)): The Wording panel stores the same object the fields keep changing in place, so for list and object wording the block attribute and earlier undo states share one live object.

  Undo of a list or object change made in the Wording panel may not revert it, since the earlier attribute value is the same object that was later changed in place. Text-only fields are not affected (strings are new values).

  Evidence: careers-industry/assets/js/editor.js:186 `var v = clone(has ? t[f.k] : f.d);` and :190 `function (nv) { props.set(f.k, nv); }`; SectionEdit.set at :232 does `nt[k] = v` without copying. field-editor.js changes `v` in place and hands back that same object. StepEdit, by contrast, stores `clone(nv)` (editor.js:866).
- **dead-code, open** (`editor-pg-page-keys-tiles-twice`, found batch 6 (theme JavaScript)): PG_PAGE_KEYS, which FieldsCards reads, lists 'tiles' twice.

  Evidence: careers-industry/assets/js/editor.js:144 - 'tiles' is the first and the last entry.

## `FieldsCards.b.onclick`

- Id: `careers-industry/assets/js/editor.js#FieldsCards.b.onclick`
- Page: `/codebase/careers-industry/assets/js/editor/wording-panel/#fn-FieldsCards-b-onclick` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/wording-panel.mdx`)

Puts one field back to the theme's own wording, by removing the block's value for it.

- Runs when:
  - js-event `click on **Original** in a card's heading`
- Calls:
  - `careers-industry/assets/js/editor.js#SectionEdit.reset`
- Called by:
  - `careers-industry/assets/js/editor.js#FieldsCards`

## `FieldsCards.redraw`

- Id: `careers-industry/assets/js/editor.js#FieldsCards.redraw`
- Page: `/codebase/careers-industry/assets/js/editor/wording-panel/#fn-FieldsCards-redraw` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/editor/wording-panel.mdx`)

Builds the cards again after a list in one of them changed: it empties the list, then asks the block to draw again.

- Runs when:
  - js-event `click on Move up, Move down, Remove or + Add in a card's list`: the button's listener in `field-editor.js` calls it after `set`
- Calls:
  - `careers-industry/assets/js/editor.js#SectionEdit.bump`
- Called by:
  - `careers-industry/assets/js/editor.js#FieldsCards`
- Writes:
  - dom `the Wording panel's box`: emptied, so the next effect rebuilds it even while it has the focus
