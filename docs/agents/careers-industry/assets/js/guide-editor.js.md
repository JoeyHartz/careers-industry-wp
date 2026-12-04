# careers-industry/assets/js/guide-editor.js

The third part of guide-editor.js. How the layout editor draws the example into its canvas and its strip of small pages, finds each block on the drawn page, checks which blocks' text doesn't fit, and draws the boxes, handles and pins over the page.

Page: `/codebase/careers-industry/assets/js/guide-editor/drawing/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/drawing.mdx`)

Documented: 136. With facts: 136.

## `GuideLayoutEditor.drawHtml`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawHtml`
- Page: `/codebase/careers-industry/assets/js/guide-editor/drawing/#fn-GuideLayoutEditor-drawHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/drawing.mdx`)

Draws the whole example of the design type shown, in a format, as HTML, using the window's copy of the site's code and the latest draft.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.guideDoc`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.checks`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyPage`

Known quirks:

- **comment-mismatch, open** (`guide-editor-draw-html-comment-repeats-lib`, found batch 6 (theme JavaScript)): The comment above `drawHtml` repeats `lib`'s comment (one copy of the site's code, reused for every redraw) and doesn't describe `drawHtml`.

  Cosmetic.

  Evidence: careers-industry/assets/js/guide-editor.js:167 (`// one copy of the site's code, reused for every redraw (building it is the slow part); it reads the draft through cfg`) repeats :121-122, above `lib` at :123.

## `GuideLayoutEditor.head`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.head`
- Page: `/codebase/careers-industry/assets/js/guide-editor/drawing/#fn-GuideLayoutEditor-head` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/drawing.mdx`)

Writes the start of the document for each iframe: the page's settings and the site's CSS, so the example looks as it does on the site.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Reads:
  - global `window.CI_ED`: `css` (stylesheet addresses) and `fontCss`

## `GuideLayoutEditor.secSel`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.secSel`
- Page: `/codebase/careers-industry/assets/js/guide-editor/drawing/#fn-GuideLayoutEditor-secSel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/drawing.mdx`)

Writes the selector that finds one page of the example in the drawn HTML.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyFrom`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rolesHere`
- Facts: checked, nothing to record.

## `GuideLayoutEditor.thumbsNow`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.thumbsNow`
- Page: `/codebase/careers-industry/assets/js/guide-editor/drawing/#fn-GuideLayoutEditor-thumbsNow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/drawing.mdx`)

Draws the strip of small pages again from the latest HTML, marks the page shown and the pages the chosen step shows, and scrolls the page shown into view.

- Runs when:
  - timer `setTimeout 350 ms after a redraw`: or at once when the type, format or page changed
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgFit`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Reads:
  - other ``R.current.pending` and `R.current.stepIds``
- Writes:
  - dom `the thumbnail iframe's `#tv``: its HTML, and `ge-cur`, `ge-step` and `title` on each `.rd-sec`
  - other ``R.current.pending` (emptied) and `R.current.lastPid``

## `GuideLayoutEditor.rel`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rel`
- Page: `/codebase/careers-industry/assets/js/guide-editor/drawing/#fn-GuideLayoutEditor-rel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/drawing.mdx`)

Says where an element in the canvas sits, in pixels, measured from the top left of the canvas's content rather than of the window.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawOverlay`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.startEdit`
- Reads:
  - dom `the element's and `#wrap`'s rectangles`

## `GuideLayoutEditor.elOf`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.elOf`
- Page: `/codebase/careers-industry/assets/js/guide-editor/drawing/#fn-GuideLayoutEditor-elOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/drawing.mdx`)

Finds a frame's block on the page drawn in the canvas.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawOverlay`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.measure`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pinFrame`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.place`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.replaceArt`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.startEdit`
- Reads:
  - dom `the page shown (`R.current.sec`)`: by `[data-fid]`, or by the frame's `src` path

## `GuideLayoutEditor.measure`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.measure`
- Page: `/codebase/careers-industry/assets/js/guide-editor/drawing/#fn-GuideLayoutEditor-measure` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/drawing.mdx`)

Lists the blocks on a page whose text doesn't fit: text that runs past its box, or off the bottom of the page.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.elOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.defPage`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawOverlay`
- Reads:
  - dom `the page shown and its blocks' rectangles`

## `GuideLayoutEditor.drawOverlay`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawOverlay`
- Page: `/codebase/careers-industry/assets/js/guide-editor/drawing/#fn-GuideLayoutEditor-drawOverlay` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/drawing.mdx`)

Draws the layer over the canvas: a box over each block, the chosen step's numbered pins, and, for one selected block, its name tag and eight resize handles.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.measure`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.live`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.elOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rel`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.px`
  - `careers-industry/assets/js/guide-editor.js#frameName`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.up`
- Reads:
  - other ``selRef`, `editRef`, `pickRef`, `mdRef`, `R.current.pins``
  - dom `the page shown`
- Writes:
  - dom `the canvas's layer `#ly``: boxes `.ge-b`, pins `.ge-pt`/`.ge-pin`, tag `.ge-tag`, handles `.ge-h`; `picking` on `#wrap`
  - other ``R.current.scale`, `ox`, `oy`, `badKey`; the `over` state`

## `GuideLayoutEditor.startEdit`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.startEdit`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-startEdit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Starts editing a block's words on the page: makes it typeable, hides its box, and puts a small toolbar with Bold, Italic and Done above it.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.elOf`
  - `careers-industry/assets/js/guide-editor.js#snapshot`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rel`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stopEdit`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.dbl`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.down`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.key`
- Writes:
  - dom `the block being edited`: `contentEditable`, `ge-editing`; the toolbar `.ge-tb` in the layer
  - other `the `editing` state, `editRef`, `R.current.editHost`/`editEl`/`focusNext``

Known quirks:

- **bug, open** (`guide-editor-start-edit-hides-block-without-caption`, found batch 6 (theme JavaScript)): Double-clicking a Drawing or Image block that has no caption marks the block as being edited and hides its box, although nothing becomes editable.

  For art and image blocks, `startEdit` is reached by a double-click (`dbl`), a second quick press (`down`) or Enter (`key`). The side-panel buttons are not affected, because **Edit the caption** shows only when a caption exists. With no caption, the editing state stays set with no `editEl`. The block's box disappears and its handles and tag are not drawn until a press elsewhere, or Escape, calls `stopEdit`, which then only bumps. Moving the figcaption check before `es[1](i)` would avoid it.

  Evidence: careers-industry/assets/js/guide-editor.js:302 (`es[1](i); editRef.current = i;` runs first), :304 (then `host = e.querySelector('figcaption'); if (!host) return;`), :264 (`drawOverlay` adds ` edit` to the box while `editRef.current === i`), :179 (`.ge-b.edit{display:none}`), :280 (no tag or handles while editing).

## `GuideLayoutEditor.stopEdit`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stopEdit`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-stopEdit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Ends editing a block's words, reads what was typed back into the block's content, cleaned to bold and italic only, and saves the page if anything changed.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#clone`
  - `careers-industry/assets/js/guide-editor.js#cleanInline`
  - `careers-industry/assets/js/guide-editor.js#snapshot`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.bump`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.askClose`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.down`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.key`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.startEdit`
- Reads:
  - dom `the edited block's HTML`
- Writes:
  - other `the `editing` state and `editRef``
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update

## `GuideLayoutEditor.targets`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.targets`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-targets` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Lists the lines a dragged block can snap to: the page's edges, margins and middle, and the edges and middles of the other blocks.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.px`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.down`
- Reads:
  - dom `the page section's computed padding`

## `GuideLayoutEditor.snap`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.snap`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-snap` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Finds how far to shift a dragged block so that one of its edges or its middle lands on the nearest snapping line, or, if none is close, its edge on the 8-unit grid.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.move`
- Facts: checked, nothing to record.

## `GuideLayoutEditor.guides`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.guides`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-guides` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Draws the pink guide lines that show what a dragged block has snapped to, or clears them.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.move`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.up`
- Writes:
  - dom `guide lines `.ge-g` in the canvas's layer`

## `GuideLayoutEditor.editFrames`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editFrames`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-editFrames` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Runs a change on every selected block of the page shown, then saves the page.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.forward`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setC`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPx`
- Writes:
  - other `the draft `D` (the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update)`: through `setPage`
- Assumes:
  - `sel` from the draw that made it is still the selection.

## `GuideLayoutEditor.zMax`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.zMax`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-zMax` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Finds the highest stacking order (`z`) on a page, so a new or raised block can go on top of all the others.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.duplicate`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.forward`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.paste`
- Facts: checked, nothing to record.

## `GuideLayoutEditor.copyOf`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyOf`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-copyOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Makes a copy of one block that can be placed anywhere: a new frame with its own content and a new ID, no longer tied to the code's drawing.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#clone`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.elOf`
  - `careers-industry/assets/js/guide-editor.js#snapshot`
  - `careers-industry/assets/js/guide-editor.js#uid`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copy`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.duplicate`

## `GuideLayoutEditor.duplicate`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.duplicate`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-duplicate` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Makes a copy of each selected block, 12 pixels to the right and down, on top of the others, and selects the copies.

- Runs when:
  - js-event `click on **Duplicate**`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyOf`
  - `careers-industry/assets/js/guide-editor.js#r4`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.zMax`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.key`
- Writes:
  - other `the selection (`sel`)`: the new blocks
  - other `the draft `D` (the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update)`: through `setPage`
- Assumes:
  - `sel` from the draw that made it is still the selection.

## `GuideLayoutEditor.copy`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copy`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-copy` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Copies the selected blocks to the window's own clipboard, ready to paste on any page of any example.

- Runs when:
  - js-event `click on **Copy**`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyOf`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.key`
- Writes:
  - other ``CLIP``: the window's own clipboard
- Assumes:
  - `sel` from the draw that made it is still the selection.

Known quirks:

- **bug, open** (`guide-editor-copy-no-redraw-for-paste`, found batch 6 (theme JavaScript)): Copying blocks doesn't redraw the window, so the Add menu's Paste item appears only after some later change.

  After Copy (button) or Ctrl+C, the Add menu shows no Paste item until something else redraws the window (a selection change, an edit). Ctrl+V works regardless.

  Evidence: careers-industry/assets/js/guide-editor.js:365 (`copy` only sets `CLIP.current`, a ref, with no state change or `bump`); :1109 (the Add menu's `controls`, including `Paste (n)`, are built from `CLIP.current` while the window draws).

## `GuideLayoutEditor.paste`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.paste`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-paste` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Puts the copied blocks on the page shown, each with a new ID and on top of the others, and selects them.

- Runs when:
  - js-event `click on **Paste** in the Add menu`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.adopt`
  - `careers-industry/assets/js/guide-editor.js#clone`
  - `careers-industry/assets/js/guide-editor.js#uid`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.zMax`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.key`
- Reads:
  - other ``CLIP``
- Writes:
  - other `the selection (`sel`)`: the new blocks
  - other `the draft `D` (the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update)`: through `setPage`

## `GuideLayoutEditor.remove`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.remove`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-remove` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Removes the selected blocks from the page. A block the code draws is marked as removed, so it can be brought back; a block of its own is deleted.

- Runs when:
  - js-event `click on **Remove** in the selection panel`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.key`
- Writes:
  - other `the selection (`sel`) and the `editing` state`: both cleared
  - other `the draft `D` (the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update)`: through `setPage`
- Assumes:
  - `sel` from the draw that made it is still the selection.

## `GuideLayoutEditor.align`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.align`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-align` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Lines up the selected blocks by their left edges, centers, right edges, tops, middles or bottoms, or spaces them evenly across or down.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.px`
  - `careers-industry/assets/js/guide-editor.js#r4`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Writes:
  - other `the draft `D` (the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update)`: through `setPage`

## `GuideLayoutEditor.adopt`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.adopt`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-adopt` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Gives a page the code draws with no layout yet a layout of its own, by measuring each of its blocks as drawn into a frame.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#r4`
  - `careers-industry/assets/js/guide-editor.js#uid`
  - `careers-industry/assets/js/guide-editor.js#snapshot`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.paste`
- Reads:
  - dom `the page shown, its padding and its children's rectangles`

## `GuideLayoutEditor.addFrame`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-addFrame` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Adds a new block of a chosen kind to the page shown, a little below and right of the last one added, and selects it.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.adopt`
  - `careers-industry/assets/js/guide-editor.js#text`
  - `careers-industry/assets/js/guide-editor.js#list`
  - `careers-industry/assets/js/guide-editor.js#quote`
  - `careers-industry/assets/js/guide-editor.js#stat`
  - `careers-industry/assets/js/guide-editor.js#color`
  - `careers-industry/assets/js/guide-editor.js#art`
  - `careers-industry/assets/js/guide-editor.js#journey`
  - `careers-industry/assets/js/guide-editor.js#prog`
  - `careers-industry/assets/js/guide-editor.js#tl`
  - `careers-industry/assets/js/guide-editor.js#qr`
  - `careers-industry/assets/js/guide-editor.js#image`
  - `careers-industry/assets/js/guide-editor.js#uid`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.zMax`
  - `careers-industry/assets/js/guide-editor.js#r4`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.onClick`
- Writes:
  - other `the selection (`sel`)`: the new blocks
  - other `the draft `D` (the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update)`: through `setPage`
- Assumes:
  - `k` is a key of `NEW`.

## `GuideLayoutEditor.setC`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setC`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-setC` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Runs a change on the content of every selected block that has content of its own, then saves the page.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editFrames`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.smartPanel`

## `GuideLayoutEditor.pickImage`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pickImage`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-pickImage` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Opens the WordPress Media Library to choose one image, and hands what it needs to know about the image to a callback.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.replaceArt`
- Reads:
  - global `wp.media`
- Sends:
  - other `opens the WordPress Media Library`: images only, one choice

## `GuideLayoutEditor.replaceArt`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.replaceArt`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-replaceArt` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Swaps one picture inside a block, a drawing or an image, for an image from the Media Library or for another drawing.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.elOf`
  - `careers-industry/assets/js/guide-editor.js#snapshot`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pickImage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.replaceArt.put`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`

## `GuideLayoutEditor.replaceArt.put`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.replaceArt.put`
- Page: `/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging/#fn-GuideLayoutEditor-replaceArt-put` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/editing-and-arranging.mdx`)

Puts the new picture in place of the old one, makes the result the block's content, and saves the page.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.replaceArt`
- Writes:
  - other `the draft `D` (the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update)`: through `setPage`

## `clone`

- Id: `careers-industry/assets/js/guide-editor.js#clone`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-clone` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

Makes a full copy of a value, so changing the copy can't change the original.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addType`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyFrom`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.migrate`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.paste`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restoreVer`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rowsNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.smartPanel`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stopEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.writeStep`
- Assumes:
  - The value can be written as JSON: no functions, dates or loops.

## `text`

- Id: `careers-industry/assets/js/guide-editor.js#text`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-text` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

The content of a new Text block: the words "New text" in the body style.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
- Facts: checked, nothing to record.

## `list`

- Id: `careers-industry/assets/js/guide-editor.js#list`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-list` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

The content of a new List block: two points, "First point" and "Second point".

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
- Facts: checked, nothing to record.

## `quote`

- Id: `careers-industry/assets/js/guide-editor.js#quote`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-quote` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

The content of a new Quote block: "A quote, in their words." in curly quotes.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
- Facts: checked, nothing to record.

## `stat`

- Id: `careers-industry/assets/js/guide-editor.js#stat`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-stat` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

The content of a new Stat block: the number "23 of 30" and a line saying what it means.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
- Facts: checked, nothing to record.

## `color`

- Id: `careers-industry/assets/js/guide-editor.js#color`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-color` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

The content of a new Color block: a box of the peach color, `tint`.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
- Facts: checked, nothing to record.

## `art`

- Id: `careers-industry/assets/js/guide-editor.js#art`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-art` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

The content of a new Drawing block: the drawing called `render`, in its first variation.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
- Facts: checked, nothing to record.

## `journey`

- Id: `careers-industry/assets/js/guide-editor.js#journey`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-journey` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

The content of a new Journey map: a drawing block showing the drawing `journey`.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
- Facts: checked, nothing to record.

## `prog`

- Id: `careers-industry/assets/js/guide-editor.js#prog`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-prog` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

The content of a new Sketch progression: a smart block of kind `prog`.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
- Facts: checked, nothing to record.

## `tl`

- Id: `careers-industry/assets/js/guide-editor.js#tl`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-tl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

The content of a new Timeline: a smart block of kind `tl`.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
- Facts: checked, nothing to record.

## `qr`

- Id: `careers-industry/assets/js/guide-editor.js#qr`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-qr` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

The content of a new QR code: a smart block of kind `qr`, a placeholder until it is given an address.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
- Facts: checked, nothing to record.

## `image`

- Id: `careers-industry/assets/js/guide-editor.js#image`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-image` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

The content of a new Image block, still without a picture: it fills its box, centered, at full size.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
- Facts: checked, nothing to record.

## `frameName`

- Id: `careers-industry/assets/js/guide-editor.js#frameName`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-frameName` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

Gives a block a name people can read, like "Timeline · 3" or "Hero image · 1".

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawOverlay`
- Facts: checked, nothing to record.

## `r4`

- Id: `careers-industry/assets/js/guide-editor.js#r4`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-r4` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

Rounds a number to four decimal places, like `33.33333` to `33.3333`.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.adopt`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.align`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.duplicate`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.nudge`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.place`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setHeight`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPx`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.up`
- Facts: checked, nothing to record.

## `uid`

- Id: `careers-industry/assets/js/guide-editor.js#uid`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-uid` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

Makes a short random ID, like `fk3x9q`, for a new frame, page, stage or part name.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addShared`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addStage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.adopt`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyFrom`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.newPageForStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.paste`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pinFrame`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stagePage`
- Assumes:
  - Five random base-36 characters are enough to keep IDs apart; nothing checks for a clash.

## `sig`

- Id: `careers-industry/assets/js/guide-editor.js#sig`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-sig` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

Makes a short signature of an element's text, so the window can tell whether a page's words have changed since its layout was measured.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Reads:
  - dom `the element given`: its `textContent`
- Assumes:
  - It matches `pgTextSig` in `guides.js` and what `tools/guide-capture.js` wrote into the default layouts' `tx`, for text drawn without editing marks.

## `snapshot`

- Id: `careers-industry/assets/js/guide-editor.js#snapshot`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-snapshot` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

Turns a block as it is drawn now into content of its own: its HTML, with drawings and images as small placeholders and the editor's marks taken off.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#snapshot.swap`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.adopt`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyFrom`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.migrate`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.replaceArt`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.startEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stopEdit`
- Reads:
  - dom `the drawn block and its parents up to the page section`

## `snapshot.swap`

- Id: `careers-industry/assets/js/guide-editor.js#snapshot.swap`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-snapshot-swap` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

Cleans everything inside an element: drawings and images become placeholders, and pins and editor marks are removed.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#snapshot`
- Writes:
  - dom `a detached copy of the block`: drawings become `<i data-art>`, images bare `<img data-ci>`; pins, `contenteditable` and layout marks removed

## `cleanInline`

- Id: `careers-industry/assets/js/guide-editor.js#cleanInline`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-cleanInline` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

Cleans text edited on the page so that only bold, italic and line breaks are left.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#cleanInline.walk`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stopEdit`

## `cleanInline.walk`

- Id: `careers-industry/assets/js/guide-editor.js#cleanInline.walk`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-cleanInline-walk` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

Goes through an element's children, deepest first, keeping `b`, `i` and `br` and unwrapping every other tag.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#cleanInline`
- Writes:
  - dom `a scratch `div``: keeps `b`, `i`, `br` (`strong` and `em` renamed), strips their attributes, unwraps every other element

## `ArtPicker`

- Id: `careers-industry/assets/js/guide-editor.js#ArtPicker`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-ArtPicker` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

A grid of small pictures, one per drawing in the library, to choose one.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.artKinds`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.art`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Reads:
  - global `window.CI_ED_API.META`

## `LazyText`

- Id: `careers-industry/assets/js/guide-editor.js#LazyText`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-LazyText` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

A text box that keeps what you type to itself and saves it only when you leave the box or press Enter.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#LazyText.save`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.smartPanel`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.smartPanel.items`

## `LazyText.save`

- Id: `careers-industry/assets/js/guide-editor.js#LazyText.save`
- Page: `/codebase/careers-industry/assets/js/guide-editor/helpers/#fn-LazyText-save` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/helpers.mdx`)

Hands the typed text to `onSave`, if it changed.

- Runs when:
  - js-event `blur on the text box`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#LazyText`

## `GuideLayoutEditor.place`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.place`
- Page: `/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard/#fn-GuideLayoutEditor-place` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard.mdx`)

Moves the dragged blocks and their boxes on the canvas while the mouse moves, without saving or drawing the page again.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.elOf`
  - `careers-industry/assets/js/guide-editor.js#r4`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.move`
- Writes:
  - dom `the dragged blocks' inline styles and their boxes`: handles and tag hidden

## `GuideLayoutEditor.down`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.down`
- Page: `/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard/#fn-GuideLayoutEditor-down` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard.mdx`)

Answers a press of the mouse button on the canvas: selects a block, adds or takes it out of the selection with Shift, starts editing on a second press, places a pin, or gets a move or resize ready.

- Runs when:
  - js-event `pointerdown on the canvas iframe's document`: capture; added again whenever `ver`, the type, format, page or zoom changes
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stopEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pinFrame`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.startEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.px`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.targets`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other ``selRef`, `editRef`, `pickRef`, `R.current.lastDown``
- Writes:
  - other `the selection (`sel` and `selRef`), `drag`, `R.current.lastDown``

## `GuideLayoutEditor.move`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.move`
- Page: `/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard/#fn-GuideLayoutEditor-move` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard.mdx`)

While the button is held, works out the dragged blocks' new place, or the resized block's new edges, snapped to nearby lines, and shows them.

- Runs when:
  - js-event `pointermove on the canvas iframe's document`: added again whenever `ver`, the type, format, page or zoom changes
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.snap`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.guides`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.place`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other ``drag``
  - global `PERF.moves and PERF.moveMs`

## `GuideLayoutEditor.up`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.up`
- Page: `/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard/#fn-GuideLayoutEditor-up` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard.mdx`)

When the button is let go, ends the drag and saves where the blocks ended up, or, if the mouse didn't move, draws the boxes again for the new selection.

- Runs when:
  - js-event `pointerup on the canvas iframe's document`: added again whenever `ver`, the type, format, page or zoom changes
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.guides`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawOverlay`
  - `careers-industry/assets/js/guide-editor.js#r4`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other ``drag``: cleared
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update

## `GuideLayoutEditor.dbl`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.dbl`
- Page: `/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard/#fn-GuideLayoutEditor-dbl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard.mdx`)

On the browser's double-click on a block's box, selects the block and starts editing its words.

- Runs when:
  - js-event `dblclick on the canvas iframe's document`: added again whenever `ver`, the type, format, page or zoom changes
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.startEdit`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other `the selection (`sel`)`

## `GuideLayoutEditor.nudge`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.nudge`
- Page: `/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard/#fn-GuideLayoutEditor-nudge` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard.mdx`)

Moves the selected blocks that aren't locked by a few pixels, and saves the page.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#r4`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.key`
- Reads:
  - other ``selRef``
- Writes:
  - other `the draft `D` (the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update)`

## `GuideLayoutEditor.key`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.key`
- Page: `/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard/#fn-GuideLayoutEditor-key` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard.mdx`)

Answers the keys on the canvas: undo and redo, copy, paste, duplicate, remove, edit, Tab between blocks, Escape, and the arrows to nudge.

- Runs when:
  - js-event `keydown on the canvas iframe's document`: added again whenever `ver`, the type, format, page or zoom changes
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stopEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.undo`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.redo`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copy`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.paste`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.duplicate`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.remove`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.startEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.live`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.askClose`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.nudge`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other ``selRef`, `editRef`, `pickRef``
- Writes:
  - other `the selection (`sel`) and the `picking` state`: Tab and Escape

Known quirks:

- **bug, open** (`guide-editor-keys-act-on-stale-selection`, found batch 6 (theme JavaScript)): On the canvas, Delete/Backspace, Ctrl+C and Ctrl+D act on the selection from when the key listener was last added, not the selection on screen. So after a plain click, Delete removes nothing.

  Open the window (sel = []), click a block without dragging, then press Delete. `remove` runs with the `sel` captured when the listener was added ([]). It removes nothing, clears the selection and still calls `setPage`, which adds an empty undo step. Ctrl+C copies nothing (or an older selection) and Ctrl+D duplicates nothing. The keys work only when something since the click bumped `ver` (a drag, an edit). The side-panel buttons work because they are rebuilt on every draw. Using `selRef.current` in `remove`, `copy` and `duplicate` (as `nudge` does) would fix it.

  Evidence: careers-industry/assets/js/guide-editor.js:513-516 (`key` checks `cur` = `selRef.current` but calls `copy()`, `duplicate()`, `remove()`); :360-375 (those read the render-scoped `sel`); :526 (the effect that adds `key` re-runs only on `[ready, ver, type, fmt, pid, zoom]`, not `sel`); :461-462, :493 (a click sets `sel` and, without a drag, only calls `drawOverlay`, so `ver` does not change).

## `GuideLayoutEditor.k`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.k`
- Page: `/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard/#fn-GuideLayoutEditor-k` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard.mdx`)

Catches undo, redo and Escape anywhere in the window outside the canvas, so they work from the side panel too.

- Runs when:
  - js-event `keydown on the block editor's document`: capture; added while the window is open
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.undo`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.redo`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.askClose`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other `the `asking` and `picking` states`: Escape

## `GuideLayoutEditor.askClose`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.askClose`
- Page: `/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard/#fn-GuideLayoutEditor-askClose` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/mouse-and-keyboard.mdx`)

Closes the window if nothing has changed, or asks "Discard your changes?" first if something has.

- Runs when:
  - js-event `click on Close (the ✕) or **Cancel**`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stopEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.snapAll`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.k`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.key`
- Sends:
  - other ``onClose()``: only when the draft is unchanged; otherwise shows "Discard your changes?"

## `GuideLayoutEditor.setOrder`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setOrder`
- Page: `/codebase/careers-industry/assets/js/guide-editor/pages/#fn-GuideLayoutEditor-setOrder` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/pages.mdx`)

Saves a new order for the pages of the example and format shown.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.store`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.movePage`
- Writes:
  - other `the draft `D`: `[type][fmt].order``

## `GuideLayoutEditor.sameSec`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.sameSec`
- Page: `/codebase/careers-industry/assets/js/guide-editor/pages/#fn-GuideLayoutEditor-sameSec` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/pages.mdx`)

Says whether two pages belong to the same section of the example.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.secOf`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.movePage`

## `GuideLayoutEditor.movePage`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.movePage`
- Page: `/codebase/careers-industry/assets/js/guide-editor/pages/#fn-GuideLayoutEditor-movePage` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/pages.mdx`)

Moves the page shown one place earlier or later, among the pages of its own section.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.sameSec`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setOrder`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`

## `GuideLayoutEditor.copyPage`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyPage`
- Page: `/codebase/careers-industry/assets/js/guide-editor/pages/#fn-GuideLayoutEditor-copyPage` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/pages.mdx`)

Adds a new page right after the page shown, in the same section: blank, or with a copy of another page's blocks.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.secOf`
  - `careers-industry/assets/js/guide-editor.js#uid`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawHtml`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.secSel`
  - `careers-industry/assets/js/guide-editor.js#clone`
  - `careers-industry/assets/js/guide-editor.js#snapshot`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.store`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.order`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Writes:
  - dom `a hidden element in the canvas's body`: added and removed
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update
  - other `the `pid` state and the selection`: the new or next page is shown

## `GuideLayoutEditor.deletePage`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.deletePage`
- Page: `/codebase/careers-industry/assets/js/guide-editor/pages/#fn-GuideLayoutEditor-deletePage` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/pages.mdx`)

Deletes the page shown and shows the next one (or the one before, at the end).

- Runs when:
  - js-event `click on **Delete** after **Delete this page**`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.store`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update
  - other `the `pid` state and the selection`: the new or next page is shown

## `GuideLayoutEditor.setHeight`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setHeight`
- Page: `/codebase/careers-industry/assets/js/guide-editor/pages/#fn-GuideLayoutEditor-setHeight` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/pages.mdx`)

Changes a website page's height, keeping every block in the same place and size in pixels.

- Runs when:
  - js-event `change in **Page height**`: through `num`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#r4`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other `the draft `D` (the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update)`: through `setPage`

## `GuideLayoutEditor.migrate`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.migrate`
- Page: `/codebase/careers-industry/assets/js/guide-editor/pages/#fn-GuideLayoutEditor-migrate` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/pages.mdx`)

For each page whose wording was changed in the block editor's side panel before version 1.14.0, saves the page with its blocks as they show now, so its layout is used again and its words can be edited in the window.

- Runs when:
  - js-event `click on **Move the wording into the pages**`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.defsF`
  - `careers-industry/assets/js/editor.js#lib`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.guideDoc`
  - `careers-industry/assets/js/guide-editor.js#clone`
  - `careers-industry/assets/js/guide-editor.js#snapshot`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other ``stale``: `web:id` / `pdf:id` pages from the effect in `GuideLayoutEditor`
  - other `the wording `TT``: the Portfolio guide section block's `t`: the design types and each example's stages
- Writes:
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update

## `GuideLayoutEditor.num`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.num`
- Page: `/codebase/careers-industry/assets/js/guide-editor/side-panel/#fn-GuideLayoutEditor-num` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/side-panel.mdx`)

Makes a number box for the side panel: shown to one decimal place, changed in steps of 1, and passing on only real numbers.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.smartPanel`
- Facts: checked, nothing to record.

## `GuideLayoutEditor.setPx`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPx`
- Page: `/codebase/careers-industry/assets/js/guide-editor/side-panel/#fn-GuideLayoutEditor-setPx` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/side-panel.mdx`)

Sets the selected block's position or size from a number of pixels typed in the side panel.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editFrames`
  - `careers-industry/assets/js/guide-editor.js#r4`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`

## `GuideLayoutEditor.forward`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.forward`
- Page: `/codebase/careers-industry/assets/js/guide-editor/side-panel/#fn-GuideLayoutEditor-forward` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/side-panel.mdx`)

Brings the selected blocks in front of every other block on the page.

- Runs when:
  - js-event `click on **Bring forward**`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editFrames`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.zMax`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `GuideLayoutEditor.backward`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.backward`
- Page: `/codebase/careers-industry/assets/js/guide-editor/side-panel/#fn-GuideLayoutEditor-backward` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/side-panel.mdx`)

Sends the selected blocks behind every other block on the page.

- Runs when:
  - js-event `click on **Send back**`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other `the draft `D` (the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update)`: through `setPage`

## `GuideLayoutEditor.smartPanel`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.smartPanel`
- Page: `/codebase/careers-industry/assets/js/guide-editor/side-panel/#fn-GuideLayoutEditor-smartPanel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/side-panel.mdx`)

Builds a smart block's own settings at the foot of the Content panel: a sketch progression's counts and captions, a timeline's rows, a QR code's address, or a journey map's stages.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.smartPanel.items`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setC`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgSmartDef`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.num`
  - `careers-industry/assets/js/guide-editor.js#LazyText`
  - `careers-industry/assets/js/guide-editor.js#clone`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Reads:
  - global `window.CI_ED_API.META.pgSmartDef`: only whether it exists

## `GuideLayoutEditor.smartPanel.items`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.smartPanel.items`
- Page: `/codebase/careers-industry/assets/js/guide-editor/side-panel/#fn-GuideLayoutEditor-smartPanel-items` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/side-panel.mdx`)

Builds an editable list for a smart block: a row of boxes for each item, a remove button, and Add one.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#LazyText`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.smartPanel`

## `GuideLayoutEditor.probOf`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.probOf`
- Page: `/codebase/careers-industry/assets/js/guide-editor/side-panel/#fn-GuideLayoutEditor-probOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/side-panel.mdx`)

Counts the guide check's warnings for one step, for its line in the step list.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Facts: checked, nothing to record.

## `GuideLayoutEditor.groupOf`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.groupOf`
- Page: `/codebase/careers-industry/assets/js/guide-editor/side-panel/#fn-GuideLayoutEditor-groupOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/side-panel.mdx`)

Says which group of the step list a step belongs to: the opening steps, this example's steps, or the closing steps.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Reads:
  - other `the guide's steps `SH``

## `GuideLayoutEditor.roleOpts`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.roleOpts`
- Page: `/codebase/careers-industry/assets/js/guide-editor/side-panel/#fn-GuideLayoutEditor-roleOpts` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/side-panel.mdx`)

Makes the choices for a pin's Points to list: the part names on the step's pages, plus the pin's own if it isn't there.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Facts: checked, nothing to record.

## `GuideLayoutEditor.onClick`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.onClick`
- Page: `/codebase/careers-industry/assets/js/guide-editor/side-panel/#fn-GuideLayoutEditor-onClick` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/side-panel.mdx`)

The handler of each item of the Add menu: adds a new block of that kind.

- Runs when:
  - js-event `click on an item of the **Add** menu`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `GuideLayoutEditor.plain`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.plain`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-plain` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Turns a bit of HTML into plain text: takes out the tags, and turns `&amp;` and `&nbsp;` back into characters.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addStage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.checks`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.newPageForStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stagePage`
- Facts: checked, nothing to record.

## `GuideLayoutEditor.stepList`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stepList`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-stepList` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Lists the guide's steps in order for the design type shown: the shared opening steps, this example's stages, then the shared closing steps.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stagesNow`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addShared`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addStage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.checks`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.goStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.goTo`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.moveStep`
- Reads:
  - other `the guide's steps `SH``

## `GuideLayoutEditor.shownIn`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.shownIn`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-shownIn` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Works out which pages a step shows in a format: the IDs, in page order, or `['all']` when it shows the whole example.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.checks`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.goStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.goTo`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.newPageForStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setShown`
- Facts: checked, nothing to record.

## `GuideLayoutEditor.pairsOf`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pairsOf`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-pairsOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Lists a format's pages in order, each with the section it belongs to.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.order`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.secOf`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.goStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.goTo`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.newPageForStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setShown`

## `GuideLayoutEditor.writeStep`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.writeStep`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-writeStep` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Changes one step where it lives: a stage in the example's wording, or a shared step in the guide's steps.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.exOf`
  - `careers-industry/assets/js/guide-editor.js#clone`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.newPageForStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pinFrame`
- Writes:
  - other `the wording `TT``: the Portfolio guide section block's `t`: the design types and each example's stages
  - other `the guide's steps `SH``
  - other ``LIB``: emptied for a stage
- Assumes:
  - It runs inside a `commit`.

## `GuideLayoutEditor.editStep`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editStep`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-editStep` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Changes one step as one step of undo.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.writeStep`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setShown`

## `GuideLayoutEditor.setShown`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setShown`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-setShown` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Sets the pages the chosen step shows in the format shown, and in the other format too when the two are kept the same.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.shownIn`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pairsOf`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.togglePage`

## `GuideLayoutEditor.togglePage`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.togglePage`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-togglePage` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Adds a page to the pages the chosen step shows, or takes it out, keeping them in page order.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setShown`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`

## `GuideLayoutEditor.goStep`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.goStep`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-goStep` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Chooses a step, and shows the first page it shows.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stepList`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.shownIn`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pairsOf`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Writes:
  - other `the `stp`, `picking`, `editing`, `rmAsk` and `pid` states, and the selection`

## `GuideLayoutEditor.pinFrame`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pinFrame`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-pinFrame` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Adds a pin to the chosen step on a block, using the block's part name, and giving it a new one if it has none.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.elOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#uid`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.store`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.writeStep`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.down`
- Writes:
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update
  - other `the wording `TT``: the Portfolio guide section block's `t`: the design types and each example's stages
  - other `the guide's steps `SH``

## `GuideLayoutEditor.rolesHere`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rolesHere`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-rolesHere` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Lists the part names found on the pages the chosen step shows in the format shown: the parts its pins can point to.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.secSel`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Reads:
  - dom ``[data-k]` on the step's pages in the canvas`

## `GuideLayoutEditor.stagePage`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stagePage`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-stagePage` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Makes the first page of a new stage: a small label with the stage's name, a line of text to replace, and a sketch drawing.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stdPage`
  - `careers-industry/assets/js/guide-editor.js#uid`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.plain`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addStage`

## `GuideLayoutEditor.addStage`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addStage`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-addStage` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Adds a new stage after the chosen one, to this example or to every design type's example, each with a page of its own in both formats, and chooses it.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.plain`
  - `careers-industry/assets/js/guide-editor.js#uid`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stagesNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.typesNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgEx`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.store`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stagePage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stepList`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Writes:
  - other `the wording `TT``: the Portfolio guide section block's `t`: the design types and each example's stages
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update

## `GuideLayoutEditor.regroup`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.regroup`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-regroup` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

In a format's saved page order, swaps the runs of pages of two stages, so the pages follow when the stages swap places.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.peek`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.order`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.secOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.store`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.moveStep`
- Writes:
  - other `the draft `D`: `[type][F].order``

## `GuideLayoutEditor.moveStep`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.moveStep`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-moveStep` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Moves the chosen step one place earlier or later in its own list, and keeps it chosen.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stagesNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.regroup`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.exOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stepList`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Writes:
  - other `the wording `TT``: the Portfolio guide section block's `t`: the design types and each example's stages
  - other `the guide's steps `SH``
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update

## `GuideLayoutEditor.canMove`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.canMove`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-canMove` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Says whether the chosen step can move one place earlier or later, to gray out the Earlier and Later buttons.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stagesNow`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`

## `GuideLayoutEditor.removeStep`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.removeStep`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-removeStep` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Removes the chosen step. A stage goes from this example with its pages; a shared step goes from every design type.

- Runs when:
  - js-event `click on **Remove** after **Remove this step**`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.exOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.store`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.defPage`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other `the wording `TT``: the Portfolio guide section block's `t`: the design types and each example's stages
  - other `the guide's steps `SH``
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update

## `GuideLayoutEditor.addShared`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addShared`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-addShared` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Adds a new shared step, shown by every design type, after the chosen shared step, and chooses it.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#uid`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stepList`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Writes:
  - other `the guide's steps `SH``

## `GuideLayoutEditor.newPageForStep`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.newPageForStep`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-newPageForStep` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Adds a blank page after the last page the chosen step shows, and makes the step show it.

- Runs when:
  - js-event `click on **New page for this step**`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.secOf`
  - `careers-industry/assets/js/guide-editor.js#uid`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stdPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.order`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.shownIn`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pairsOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.store`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.plain`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.writeStep`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update
  - other `the wording `TT``: the Portfolio guide section block's `t`: the design types and each example's stages
  - other `the guide's steps `SH``
  - other `the `pid` state and the selection`: the new or next page is shown

## `GuideLayoutEditor.checks`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.checks`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-checks` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

The guide check: lists what would show oddly on the site, in both formats. A step that shows no pages, a pin with nothing to point to, pins on a step that shows the whole example, and pages no step shows.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stepList`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawHtml`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.shownIn`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.plain`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Reads:
  - dom `the example drawn into a `<template>``
- Writes:
  - other ``CHK``: the list, kept per `ver` and type

## `GuideLayoutEditor.goTo`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.goTo`
- Page: `/codebase/careers-industry/assets/js/guide-editor/steps/#fn-GuideLayoutEditor-goTo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/steps.mdx`)

Takes staff to where a problem from the guide check is: its format, its step and its page.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stepList`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.shownIn`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pairsOf`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Writes:
  - other `the `fmt`, `stp` and `pid` states, the selection and `picking``

## `GuideLayoutEditor`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

The layout editor's whole window: its draft and settings, the canvas and the strip of small pages, everything that answers the mouse and keys, and the side panel, with Done and Cancel.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#clone`
  - `careers-industry/assets/js/guide-editor.js#frameName`
  - `careers-industry/assets/js/guide-editor.js#uid`
  - `careers-industry/assets/js/guide-editor.js#sig`
  - `careers-industry/assets/js/guide-editor.js#ArtPicker`
  - `careers-industry/assets/js/guide-editor.js#LazyText`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.snapAll`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.defsF`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.typesNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pickType`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.store`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.isSaved`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.order`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.secOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.px`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.live`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawHtml`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.head`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.secSel`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.thumbsNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.elOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawOverlay`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.startEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stopEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editFrames`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.align`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.adopt`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setC`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pickImage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.replaceArt`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.sameSec`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.movePage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.plain`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stepList`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.shownIn`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pairsOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setShown`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.togglePage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.goStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pinFrame`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rolesHere`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addStage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.moveStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.canMove`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addShared`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.checks`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.goTo`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rowsNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editRow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.deleteType`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.matchIn`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyFrom`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.masterNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setMaster`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.usesMaster`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.loadHist`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restoreVer`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.num`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPx`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.smartPanel`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.probOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.groupOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.roleOpts`
  - `careers-industry/assets/js/editor.js#lib`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.guideDoc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgPages`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgFit`
- Called by:
  - `careers-industry/assets/js/editor.js#SectionEdit`
- Reads:
  - other `props`: `saved`, `t`, `steps`, `defaults`, `fmt`, `onClose`, `onDone` from `editor.js`; `fields` and `types` are passed but never read
  - global `window.CI_ED_API`: `lib` and `META`, from `editor.js`
  - global `window.CI_ED`: `css` and `fontCss`, from `inc/sections.php`
  - dom `the canvas iframe's document`
- Writes:
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update
  - other `the wording `TT``: the Portfolio guide section block's `t`: the design types and each example's stages
  - other `the guide's steps `SH``
  - dom `the canvas and thumbnail iframes`: their documents, `#pv` and `#tv`
  - global `PERF.draw`: exposed as `window.CIGuideEditor.perf`
- Sends:
  - other ``onDone(D, { t, steps })``: on Done (or Close with no changes), a moment later; `t` and `steps` are `null` when unchanged
  - other ``onClose()``: from Discard, or from `askClose` when nothing changed
  - output `a full-screen `Modal` titled "Portfolio guide layouts"`
- Assumes:
  - `window.wp` holds `element` and `components`, and `editor.js` has set `window.CI_ED_API` before the window is drawn.

Known quirks:

- **comment-mismatch, open** (`guide-editor-perf-comment-names-tests`, found batch 6 (theme JavaScript)): The comment on `PERF` says the tests read it, but no test in the repository reads `PERF` or `window.CIGuideEditor.perf`.

  `PERF.draw` is written by the redraw effect in `GuideLayoutEditor`, and `PERF.moves`/`moveMs` by `move`. No end-to-end spec opens the layout editor.

  Evidence: careers-industry/assets/js/guide-editor.js:89 (`var PERF = { draw: 0, moves: 0, moveMs: 0 }; // ... (read by the tests)`), :1144 (exposed as `window.CIGuideEditor.perf`); `grep -rnE "CIGuideEditor|\.perf\b|PERF" tests dev tools .github` finds nothing.
- **dead-code, open** (`guide-editor-types-now-and-props-unused`, found batch 6 (theme JavaScript)): `TYPES_NOW` is set to null at the top of the file and never read. `editor.js` also passes the props `fields` and `types`, which the window never reads.

  Harmless. The comment on `TYPES_NOW` suggests it once limited which design types could be edited.

  Evidence: careers-industry/assets/js/guide-editor.js:13 (`var TYPES_NOW = null; // every design type is editable since 1.15.0`; no other use in the file); careers-industry/assets/js/editor.js:300 (passes `fields: FIELD_LIST` and `types: progs`); guide-editor.js reads only `p.saved`, `p.t`, `p.steps`, `p.defaults`, `p.fmt`, `p.onClose` and `p.onDone`.

## `GuideLayoutEditor.snapAll`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.snapAll`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-snapAll` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Writes the whole draft, the layout data, the wording and the steps, out as one piece of JSON text.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.askClose`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.redo`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.undo`
- Reads:
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update
  - other `the wording `TT``: the Portfolio guide section block's `t`: the design types and each example's stages
  - other `the guide's steps `SH``

## `GuideLayoutEditor.bump`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.bump`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-bump` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Adds one to the window's change counter, `ver`, so that everything drawn from the draft is drawn again.

- Runs when:
  - timer `setTimeout 50 ms after the canvas's fonts load`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.redo`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stopEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.undo`

## `GuideLayoutEditor.exKey`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.exKey`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-exKey` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Gives the key in the wording under which an added design type's example is kept, like `Portfolio guide|Example: motion`.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addType`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.deleteType`
- Facts: checked, nothing to record.

## `GuideLayoutEditor.baseOf`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.baseOf`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-baseOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Says which built-in design type's default layouts a type uses: its own, or, for a type added in the window, the type it was copied from.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.defsF`
- Reads:
  - other ``Portfolio guide|Design types` in the wording `TT``: the row's fifth item

## `GuideLayoutEditor.defsF`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.defsF`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-defsF` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Hands back a design type's default pages in one format, from the layouts the theme ships.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.baseOf`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.defPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.migrate`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.order`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stdPage`
- Reads:
  - other `props.defaults`: each design type's default layouts

## `GuideLayoutEditor.lib`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-lib` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Hands back the window's one copy of the site's code, making it the first time, and points it at the latest draft.

- Calls:
  - `careers-industry/assets/js/editor.js#lib`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addStage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addType`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyFrom`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawHtml`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.exOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.masterNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.smartPanel`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stagesNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.thumbsNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.typesNow`
- Reads:
  - other `the wording `TT``: the Portfolio guide section block's `t`: the design types and each example's stages
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update
  - other `props.defaults`: the default layouts, put in `cfg.ex`
- Writes:
  - other ``LIB``: the window's one copy of the site's code, and its `cfg.saved`

## `GuideLayoutEditor.exOf`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.exOf`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-exOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Hands back a copy of a design type's example, the stages and their wording, with the key it is saved under.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgEx`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.moveStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.removeStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.writeStep`

## `GuideLayoutEditor.stagesNow`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stagesNow`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-stagesNow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Hands back a design type's stages, the example's own steps, keeping them until the copy of the site's code is made again.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgEx`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addStage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.canMove`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.codeIds`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.matchIn`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.moveStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stepList`
- Writes:
  - other ``LIB.current.stg``: stages kept per type until the copy is rebuilt

## `GuideLayoutEditor.codeIds`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.codeIds`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-codeIds` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Lists the pages the site's code draws for an example, in order: the opening page, contents and cover, each stage, then outcome, about and the closing page.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stagesNow`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.order`

## `GuideLayoutEditor.typesNow`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.typesNow`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-typesNow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Lists the design types as the wording has them now, each with its code, names, whether it is hidden and whether it was added.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgTypes`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addStage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addType`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.deleteType`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restoreVer`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rowsNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.slugOf`

## `GuideLayoutEditor.pickType`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pickType`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-pickType` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Shows another design type's example, starting at its first page.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.order`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addType`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.deleteType`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restoreVer`
- Writes:
  - other `the `type`, `pid`, `editing` and `cpFrom` states, and the selection`: `editing` is cleared without `stopEdit`, so text being typed is dropped

Known quirks:

- **bug, open** (`guide-editor-switching-drops-typed-text`, found batch 6 (theme JavaScript)): Switching the example, the format, the page or the step, or clicking a small page or another block in the side panel, while a block's text is being edited drops the typed words without saving them.

  The typed text stays on screen until the next redraw, but the draft never receives it, so the next redraw shows the block's old words. No undo step is made, so the words can't be brought back.

  Evidence: careers-industry/assets/js/guide-editor.js:132 (`pickType`: `es[1](-1)`), :1104 (Format list), :1105 (Page list), :193 (a click on a small page), :627 (`goStep`), :940 and :932 (the block list's buttons, Done with this selection): each sets `editing` to -1 directly instead of calling `stopEdit` (:316-330), which is what reads the typed text into the block. The canvas's own `down` (:449) and Done (:1133) do call `stopEdit`.

## `GuideLayoutEditor.store`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.store`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-store` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Hands back the draft's place for one design type and format, making it first if it isn't there, so a page can be saved into it.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addStage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.deletePage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.newPageForStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pinFrame`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.regroup`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.removeStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setOrder`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Writes:
  - other `the draft `D``: creates empty `D[type][fmt].pages` where missing

## `GuideLayoutEditor.peek`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.peek`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-peek` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Looks at the draft's place for one design type and format without making it.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.isSaved`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.order`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.regroup`
- Reads:
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update

## `GuideLayoutEditor.defPage`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.defPage`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-defPage` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Finds one page among a design type's default pages.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.defsF`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.measure`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.removeStep`

## `GuideLayoutEditor.stdPage`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stdPage`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-stdPage` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Works out the size a stage's page has in a format, for a new or code-drawn page.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.defsF`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.newPageForStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stagePage`

## `GuideLayoutEditor.getPage`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-getPage` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Hands back a copy of one page, with its frames: the draft's if it was saved, the default otherwise, or an empty page for one the code draws with no layout.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.peek`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.defPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.codeIds`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stdPage`
  - `careers-industry/assets/js/guide-editor.js#clone`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.align`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.backward`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copy`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyFrom`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.deletePage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.down`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawOverlay`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.duplicate`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editFrames`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.key`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.nudge`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.paste`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pinFrame`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.remove`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.replaceArt`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.secOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setHeight`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.startEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stopEdit`

## `GuideLayoutEditor.isSaved`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.isSaved`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-isSaved` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Says whether the draft holds its own copy of a page in the type and format shown.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.peek`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`

## `GuideLayoutEditor.order`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.order`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-order` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Lists an example's pages in the order the site draws them, the way `guides.js` works it out: the saved order, then any page it misses, with deleted pages left out.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.peek`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.defsF`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.codeIds`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.matchIn`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.newPageForStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pairsOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pickType`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.regroup`

## `GuideLayoutEditor.secOf`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.secOf`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-secOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Says which section, or step, a page belongs to: an added page's own `sec`, or for any other page, its own ID.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.matchIn`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.newPageForStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pairsOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.regroup`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.sameSec`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.usesMaster`

## `GuideLayoutEditor.commit`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-commit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Makes one change to the draft as one step of undo: keeps a copy of the draft as it was, runs the change, and draws again.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.snapAll`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.bump`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addShared`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addStage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addType`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.deletePage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.deleteType`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editRow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.migrate`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.moveStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.newPageForStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pinFrame`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.removeStep`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restoreVer`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setMaster`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setOrder`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Writes:
  - other `undo history `H``: at most 100 past drafts; the future is cleared
  - other ``LIB``: emptied when the wording changed

## `GuideLayoutEditor.restore`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restore`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-restore` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Puts back a draft kept by undo or redo.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.redo`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.undo`
- Writes:
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update
  - other `the wording `TT``: the Portfolio guide section block's `t`: the design types and each example's stages
  - other `the guide's steps `SH``
  - other ``LIB``: emptied when the wording changed

## `GuideLayoutEditor.setPage`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-setPage` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Saves one changed page into the draft, for the type and format shown, as one step of undo.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.store`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addFrame`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.align`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.backward`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyFrom`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.duplicate`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editFrames`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.nudge`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.paste`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.remove`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.replaceArt.put`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setHeight`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.startEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stopEdit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.up`
- Writes:
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update

## `GuideLayoutEditor.undo`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.undo`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-undo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Takes the draft back one step.

- Runs when:
  - js-event `click on the Undo button`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.snapAll`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restore`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.bump`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.k`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.key`
- Writes:
  - other `undo history `H``

## `GuideLayoutEditor.redo`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.redo`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-redo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Does again a step that was undone.

- Runs when:
  - js-event `click on the Redo button`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.snapAll`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restore`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.bump`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.k`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.key`
- Writes:
  - other `undo history `H``

## `GuideLayoutEditor.px`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.px`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-px` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Turns a frame's position and size from percentages of the page into pixels.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.align`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.down`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawOverlay`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.targets`
- Facts: checked, nothing to record.

## `GuideLayoutEditor.live`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.live`
- Page: `/codebase/careers-industry/assets/js/guide-editor/the-draft/#fn-GuideLayoutEditor-live` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/the-draft.mdx`)

Says whether a frame is still on the page, rather than removed.

- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.drawOverlay`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.key`
- Facts: checked, nothing to record.

## `GuideLayoutEditor.rowsNow`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rowsNow`
- Page: `/codebase/careers-industry/assets/js/guide-editor/types-master-and-history/#fn-GuideLayoutEditor-rowsNow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/types-master-and-history.mdx`)

Hands back a copy of the design types' rows, ready to change: the saved list from the wording, or, if there isn't one, a list made from the types the site's code knows.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#clone`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.typesNow`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addType`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.deleteType`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editRow`
- Reads:
  - other ``Portfolio guide|Design types` in the wording `TT``

## `GuideLayoutEditor.slugOf`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.slugOf`
- Page: `/codebase/careers-industry/assets/js/guide-editor/types-master-and-history/#fn-GuideLayoutEditor-slugOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/types-master-and-history.mdx`)

Makes a short code for a new design type from its name, one no other type uses.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.typesNow`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addType`
- Reads:
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update

## `GuideLayoutEditor.addType`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.addType`
- Page: `/codebase/careers-industry/assets/js/guide-editor/types-master-and-history/#fn-GuideLayoutEditor-addType` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/types-master-and-history.mdx`)

Adds a design type as a copy of another: a new row in the list, a copy of that type's example (its wording and stages), and a copy of its layouts in both formats. Then it opens the new type.

- Runs when:
  - js-event `click on **Add design type**`
- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.typesNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.slugOf`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgEx`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rowsNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.exKey`
  - `careers-industry/assets/js/guide-editor.js#clone`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pickType`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other `the wording `TT``: the Portfolio guide section block's `t`: the design types and each example's stages
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update

Known quirks:

- **dead-code, open** (`guide-editor-add-type-master-delete-no-op`, found batch 6 (theme JavaScript)): `delete d[code]._master` never deletes anything, because the master is kept at the top of the draft (`D._master`), not under a design type.

  Harmless.

  Evidence: careers-industry/assets/js/guide-editor.js:769 (`if (d[src.k]) { d[code] = clone(d[src.k]); delete d[code]._master; }`); :803 (`setMaster` writes `d._master[fmt]` at the top level); careers-industry/inc/guide-layout.php:299-313 (`ci_gl_clean_saved` keeps only `web`/`pdf` under a type, so no saved type ever holds `_master`).

## `GuideLayoutEditor.editRow`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.editRow`
- Page: `/codebase/careers-industry/assets/js/guide-editor/types-master-and-history/#fn-GuideLayoutEditor-editRow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/types-master-and-history.mdx`)

Changes one design type's row in the list, as one step of undo.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rowsNow`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Writes:
  - other `the wording `TT``: the Portfolio guide section block's `t`: the design types and each example's stages

## `GuideLayoutEditor.deleteType`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.deleteType`
- Page: `/codebase/careers-industry/assets/js/guide-editor/types-master-and-history/#fn-GuideLayoutEditor-deleteType` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/types-master-and-history.mdx`)

Deletes an added design type: its row, its example and its layouts. If it was open, the first type opens.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.rowsNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.exKey`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.typesNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pickType`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Writes:
  - other `the wording `TT``: the Portfolio guide section block's `t`: the design types and each example's stages
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update

## `GuideLayoutEditor.matchIn`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.matchIn`
- Page: `/codebase/careers-industry/assets/js/guide-editor/types-master-and-history/#fn-GuideLayoutEditor-matchIn` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/types-master-and-history.mdx`)

Finds the page in another design type's example that matches the page shown: the page with the same ID, or else the stage in the same place.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.order`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.stagesNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.secOf`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyFrom`

## `GuideLayoutEditor.copyFrom`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.copyFrom`
- Page: `/codebase/careers-industry/assets/js/guide-editor/types-master-and-history/#fn-GuideLayoutEditor-copyFrom` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/types-master-and-history.mdx`)

Replaces the blocks of the page shown with copies of the blocks on the matching page of another design type's example.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.matchIn`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.getPage`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.guideDoc`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.secSel`
  - `careers-industry/assets/js/guide-editor.js#clone`
  - `careers-industry/assets/js/guide-editor.js#snapshot`
  - `careers-industry/assets/js/guide-editor.js#uid`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setPage`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Writes:
  - dom `a hidden element in the canvas's body`: added and removed
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update

## `GuideLayoutEditor.masterNow`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.masterNow`
- Page: `/codebase/careers-industry/assets/js/guide-editor/types-master-and-history/#fn-GuideLayoutEditor-masterNow` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/types-master-and-history.mdx`)

Hands back the master's settings for the format shown, as the site would draw them: the saved settings over the defaults.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.lib`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgMaster`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`

## `GuideLayoutEditor.setMaster`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.setMaster`
- Page: `/codebase/careers-industry/assets/js/guide-editor/types-master-and-history/#fn-GuideLayoutEditor-setMaster` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/types-master-and-history.mdx`)

Changes the master's saved settings for the format shown, as one step of undo.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Writes:
  - other `the draft `D`: `_master[fmt]``

## `GuideLayoutEditor.usesMaster`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.usesMaster`
- Page: `/codebase/careers-industry/assets/js/guide-editor/types-master-and-history/#fn-GuideLayoutEditor-usesMaster` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/types-master-and-history.mdx`)

Says whether the page shown carries the master's footer line.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.secOf`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`

## `GuideLayoutEditor.loadHist`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.loadHist`
- Page: `/codebase/careers-industry/assets/js/guide-editor/types-master-and-history/#fn-GuideLayoutEditor-loadHist` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/types-master-and-history.mdx`)

Asks the server for the guide's published versions and keeps the answer for the History panel.

- Runs when:
  - js-event `click on **Try again** in the History panel`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Reads:
  - other ``core/editor` data store`: `getCurrentPostId()`
- Writes:
  - other `the `hist` state`: `loading`, the list, or `error`
- Sends:
  - http `GET /ci/v1/guide-history/<page ID>`: through `wp.apiFetch`; answered by `ci_gl_history` in `inc/guide-layout.php`

## `GuideLayoutEditor.restoreVer`

- Id: `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.restoreVer`
- Page: `/codebase/careers-industry/assets/js/guide-editor/types-master-and-history/#fn-GuideLayoutEditor-restoreVer` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guide-editor/types-master-and-history.mdx`)

Brings an earlier published version of the guide back into the window: its layouts, the examples' wording and the steps, as one step of undo.

- Calls:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.commit`
  - `careers-industry/assets/js/guide-editor.js#clone`
  - `careers-industry/assets/js/editor.js#lib`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.typesNow`
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor.pickType`
- Called by:
  - `careers-industry/assets/js/guide-editor.js#GuideLayoutEditor`
- Reads:
  - other `a History version`: `layout`, `t`, `steps`, `date`
- Writes:
  - other `the draft `D``: the `_ci_guide_layout` value being edited; `editor.js` saves it into the page on Done and Update
  - other `the wording `TT``: the Portfolio guide section block's `t`: the design types and each example's stages
  - other `the guide's steps `SH``
  - other `the `histNote` state`
