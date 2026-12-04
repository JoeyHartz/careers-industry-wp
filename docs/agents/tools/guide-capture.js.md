# tools/guide-capture.js

The tool that opens the Portfolio guide in a real browser, measures where each block of each example page sits, and writes the layout files, or checks that they are current or well formed.

The Portfolio guide shows example portfolio pages for each design type (Product Design, Branding and the others), as a website and as a PDF. The theme's code draws those pages. They can also be drawn from layout data: a list of frames, each with a position and size, that staff can move in the editor. The starting layout for each design type is in `careers-industry/assets/data/pg-layout-<type>.json`.

Page: `/codebase/checking-and-shipping/tools/guide-capture/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/guide-capture.mdx`)

Documented: 8. With facts: 8.

## `num`

- Id: `tools/guide-capture.js#num`
- Page: `/codebase/checking-and-shipping/tools/guide-capture/#fn-num` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/guide-capture.mdx`)

Says whether a value is a real number: a number that isn't infinite or "not a number".

- Runs when:
  - call `tools/guide-capture.js`: the top-level `--validate` block, for each page's `h` and each frame's `x`, `y`, `w` and `h`
  - cli `node tools/guide-capture.js --validate`: run by the Checks workflow's `site` job and the Release workflow
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. Only `typeof v === 'number'` and finite; numeric text is rejected.

## `measure`

- Id: `tools/guide-capture.js#measure`
- Page: `/codebase/checking-and-shipping/tools/guide-capture/#fn-measure` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/guide-capture.mdx`)

Runs inside the guide's page and measures every page of the example as drawn: each block's position and size as a percentage of its page, what kind of block it is, and which way it grows.

- Runs when:
  - call `tools/guide-capture.js`: the main `async` function runs it in the page with Playwright's `page.evaluate(measure)`, once per design type and format
  - cli `node tools/guide-capture.js [site address] [--check]`: needs Playwright and a running copy of the site; no workflow runs it
- Calls:
  - `tools/guide-capture.js#measure.sig`
  - `tools/guide-capture.js#measure.r2`
  - `tools/guide-capture.js#measure.walk`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#pd-page .rd-sec`: each example page: its box, `data-sec` and text
- Writes:
  - dom `#pd-page .pin`: removed
  - dom `#pd-page .mk, #pd-page .hl`: the `mk` and `hl` classes are removed
- Assumes:
  - Runs inside the browser page, so it can't use anything from the Node.js side of the file.
  - The page shows one design type and format, with animations and `#pd-page`'s transform turned off by the caller.

## `measure.r4`

- Id: `tools/guide-capture.js#measure.r4`
- Page: `/codebase/checking-and-shipping/tools/guide-capture/#fn-measure-r4` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/guide-capture.mdx`)

Rounds a number to 4 decimal places.

- Called by:
  - `tools/guide-capture.js#measure.walk`
- Assumes:
  - PURE. Rounds to 4 decimal places.

## `measure.r2`

- Id: `tools/guide-capture.js#measure.r2`
- Page: `/codebase/checking-and-shipping/tools/guide-capture/#fn-measure-r2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/guide-capture.mdx`)

Rounds a number to 2 decimal places.

- Called by:
  - `tools/guide-capture.js#measure`
- Assumes:
  - PURE. Rounds to 2 decimal places.

## `measure.sig`

- Id: `tools/guide-capture.js#measure.sig`
- Page: `/codebase/checking-and-shipping/tools/guide-capture/#fn-measure-sig` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/guide-capture.mdx`)

Makes a short code from a page's text, without its numbers, so the site can tell later whether the page's wording has changed since it was measured.

- Called by:
  - `tools/guide-capture.js#measure`
- Reads:
  - dom `textContent`: of the page element it is given
- Assumes:
  - Must give the same result as `pgTextSig` in `careers-industry/assets/js/guides.js`: it strips the editor markers U+E000 digits U+E001 and U+E002, collapses white space, then a 33-times hash from 5381, in base 36.

## `measure.plainBox`

- Id: `tools/guide-capture.js#measure.plainBox`
- Page: `/codebase/checking-and-shipping/tools/guide-capture/#fn-measure-plainBox` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/guide-capture.mdx`)

Says whether an element draws nothing of its own: no background, no shadow, no border, and nothing hidden by its edges.

- Called by:
  - `tools/guide-capture.js#measure.walk`
- Reads:
  - dom `getComputedStyle`: background color and image, box shadow, the four border widths, overflow

## `measure.kind`

- Id: `tools/guide-capture.js#measure.kind`
- Page: `/codebase/checking-and-shipping/tools/guide-capture/#fn-measure-kind` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/guide-capture.mdx`)

Names what kind of block an element is: `smart`, `image`, `drawing`, `quote`, `list`, `table`, `stat`, `text` or `group`.

- Called by:
  - `tools/guide-capture.js#measure.walk`
- Reads:
  - dom `tag name and class`: and whether it holds `:scope > .pd-qrc` or an `img`
- Assumes:
  - An SVG element's `className` is not a string, so its classes are ignored and the tag decides (`smart`).

## `measure.walk`

- Id: `tools/guide-capture.js#measure.walk`
- Page: `/codebase/checking-and-shipping/tools/guide-capture/#fn-measure-walk` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/guide-capture.mdx`)

Goes through a page's blocks and adds a frame for each, looking inside plain layout containers instead of making them frames.

- Calls:
  - `tools/guide-capture.js#measure.walk`
  - `tools/guide-capture.js#measure.plainBox`
  - `tools/guide-capture.js#measure.kind`
  - `tools/guide-capture.js#measure.r4`
- Called by:
  - `tools/guide-capture.js#measure`
  - `tools/guide-capture.js#measure.walk`
- Reads:
  - dom `children`: their boxes, computed styles and `data-k`
- Writes:
  - dom `each frame's element`: appends a 30px test `div` and removes it; sets `height`, `align-self` and `flex` with `!important`, then puts the `style` attribute back
- Assumes:
  - A child with `display: none` belongs to the other format and gets no frame, but still counts in `kids`.
  - Frame ids are numbered per page and per format run, so the same id can appear in `web` and `pdf`.
