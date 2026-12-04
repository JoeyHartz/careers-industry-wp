# careers-industry/assets/js/guides.js

The resume guide and the portfolio guide. The example resume and example portfolios, the steps beside them, the camera that follows the reader down the page, the drawings that stand in for real work, and the saved layouts of the example pages.

The Resume page and the Portfolio page each hold a guide. On the left, the reader scrolls through steps: Introduce yourself, Education, Experience, and so on. On the right, an example stays on screen: a made-up student's resume, or a made-up student's portfolio. As each step reaches the reading line, the example lights up the part the step talks about, zooms in on it, and puts numbered pins on it. The reader can switch the example's program (Industrial Design or Graphic Design for the resume) or its design type and format (Product Design, Branding, UI/UX and the others, as a website or a PDF).

Page: `/codebase/careers-industry/assets/js/guides/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/index.mdx`)

Documented: 131. With facts: 131.

## `window.CI_GUIDES.pgKeyOf`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgKeyOf`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pgKeyOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

Finds which design type an example portfolio belongs to.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmart`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgBlockOf`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.pgTextSig`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgTextSig`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pgTextSig` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

A short code made from a page's words, which changes when the words change.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL`
- Assumes:
  - Must give the same answer as `sig` in `tools/guide-capture.js`.

## `window.CI_GUIDES.pgLayData`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgLayData`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pgLayData` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

The layout for one design type and format: its pages by ID (the defaults, with saved changes and added pages on top) and their order.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgLayLoad`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL`
- Reads:
  - global `PGL_DATA`: the default layouts fetched so far, or that came with the page (`CI.pgLayout.ex`)
  - global `CI.pgLayout.saved`: the layouts saved in the layout editor

## `window.CI_GUIDES.pgLayLoad`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgLayLoad`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pgLayLoad` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

Fetches a design type's default layouts from the theme's files, then redraws the example if that type is showing.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgK`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRedraw`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgLayData`
- Reads:
  - global `CI.pgLayout`: `url` and `v`
- Writes:
  - global `PGL_DATA`: the type's defaults, when they arrive
  - global `PGL_WAIT`: marks the type as asked for, so it is fetched once
- Sends:
  - http `GET careers-industry/assets/data/pg-layout-<type>.json`: `fetch`, from `CI.pgLayout.url`, with `?ver=` the theme version

## `window.CI_GUIDES.pfImg`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfImg`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pfImg` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

Draws an image from the Media Library in a frame: its sizes for different screens, its crop, its focal point and its zoom.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.safeUrl`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfHtml`
- Assumes:
  - Only addresses `safeUrl` allows are used.

## `window.CI_GUIDES.pfSmart`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmart`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pfSmart` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

A smart block as the code draws it for this design type: the sketch progression, the timeline or the QR code, copied out of the type's example.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgKeyOf`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmartC`
- Reads:
  - global `PF_CUR`: the type being drawn
- Writes:
  - global `PF_SMART`: each smart block's HTML, by kind, type and format

## `window.CI_GUIDES.pgBlockOf`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgBlockOf`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pgBlockOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

Finds the first block of a given type in the examples, looking in the current design type first.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgKeyOf`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmartC`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmartDef`
- Reads:
  - global `PF_CUR`

## `window.CI_GUIDES.pfSmartDef`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmartDef`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pfSmartDef` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

The settings a smart block shows before staff change them, for the layout editor.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgBlockOf`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgSmartDef`

## `window.CI_GUIDES.pfSmartC`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmartC`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pfSmartC` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

Draws a smart block frame: with its own settings when it has them, or as the code draws it.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmartC.tag`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgBlockOf`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgProg`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgTl`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgQr`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmart`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfHtml`

## `window.CI_GUIDES.pfSmartC.tag`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmartC.tag`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pfSmartC-tag` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

Marks a smart block's HTML with its kind and takes off its pin code.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmartC`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.pfArt`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfArt`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pfArt` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

Turns the drawing placeholders in a copied block back into drawings.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfHtml`

## `window.CI_GUIDES.pfHtml`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfHtml`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pfHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

Draws a frame that has content of its own: text, a list, a quote, a number, a color, a smart block, a drawing, an image or a copied block.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDonut`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmartC`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgJourney`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfImg`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfArt`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL`
- Assumes:
  - The content was cleaned by `wp_kses` in `careers-industry/inc/guide-layout.php` before it reached the page; this function puts its HTML in as it is.

## `window.CI_GUIDES.pgDocL`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pgDocL` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

Draws an example portfolio and lays out each page from its frames: the code's drawing first, then every block moved, resized, hidden, removed or added as the layout says, and the footer line on each page.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgLayData`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgKeyOf`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL.at`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL.n4`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL.make`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgTextSig`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfHtml`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgMaster`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRedraw`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSection`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.guideDoc`
- Reads:
  - global `PGL_ON`: off with `?pglayout=classic` or the classic setting
- Writes:
  - global `PF_CUR`: the example and format being drawn
- Assumes:
  - A page whose wording or blocks no longer match what was measured is drawn by the code alone.

Known quirks:

- **dead-code, open** (`guides-pg-doc-l-repeated-check`, found batch 6 (theme JavaScript)): pgDocL repeats a check whose return can never run.

  Evidence: careers-industry/assets/js/guides.js:805 `if (!L.pages[id]) { ...; return; }` is followed by :806 `var pg = L.pages[id]; if (!pg) return;`, which can never return.
- **question, intended** (`pg-layouts-staleness-unchecked`, found batch 7 (theme styles, data, templates and patterns)): Nothing in CI notices a stale default layout: only `guide-capture.js --validate` runs, and it checks shape only. A wording change makes the matching pages quietly fall back to code drawing (the tx and kids checks), and a CSS-only change that moves blocks keeps the old positions.

  `guide-layout.md` ('Changing the code') describes this as the design, so the note is marked intended.

  Evidence: careers-industry/assets/js/guides.js:816 (tx check), :817-819 (kids check); tools/guide-capture.js:21-36 (--validate checks id, h, frames, src and x/y/w/h only); .github/workflows/ci.yml:74-75 and release.yml:124-126 run only --validate; --check needs a running site and no workflow runs it.

## `window.CI_GUIDES.pgDocL.at`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL.at`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pgDocL-at` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

Follows a path of child positions, like `"1.0"`, from a page to one of its blocks.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.pgDocL.n4`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL.n4`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pgDocL-n4` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

Writes a number with at most four decimals and no trailing zeros.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.pgDocL.make`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL.make`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pgDocL-make` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

Builds one element from a piece of HTML.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.pgMaster`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgMaster`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pgMaster` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

The footer line settings for a format, called the master: the defaults, with whatever staff saved on top.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.TR`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgMaster`
- Reads:
  - global `CI.pgLayout.saved._master`: the footer settings saved for each format

## `window.CI_GUIDES.pgRedraw`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRedraw`
- Page: `/codebase/careers-industry/assets/js/guides/layout-data/#fn-window-CI_GUIDES-pgRedraw` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/layout-data.mdx`)

Draws the example portfolio again in place, once its type's layout has arrived.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgP`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgF`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgLayLoad`
- Writes:
  - dom `#pd-page`: its pages, drawn again

## `window.CI_GUIDES.pgArt0`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt0`
- Page: `/codebase/careers-industry/assets/js/guides/placeholder-art/#fn-window-CI_GUIDES-pgArt0` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/placeholder-art.mdx`)

Draws one placeholder picture of a given kind, as SVG text, varied by a number.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt0.bg`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt0.spat`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.kettleG`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt`
- Assumes:
  - Hands back an SVG drawing in a 300 x 200 view box, tagged with `data-art="kind:n"`.
  - `artKinds` reads this function's own text for its `case` labels, so every kind must be a `case 'kind'` line.

## `window.CI_GUIDES.pgArt0.bg`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt0.bg`
- Page: `/codebase/careers-industry/assets/js/guides/placeholder-art/#fn-window-CI_GUIDES-pgArt0-bg` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/placeholder-art.mdx`)

A background: one rectangle the size of the whole drawing, in the color it is given.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt0`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.pgArt0.spat`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt0.spat`
- Page: `/codebase/careers-industry/assets/js/guides/placeholder-art/#fn-window-CI_GUIDES-pgArt0-spat` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/placeholder-art.mdx`)

Draws Dash, the desk caddy of the Product Design example, moved and scaled as asked, in the colors asked.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt0`
- Assumes:
  - Every `rotate(...)` in the transform it is given is removed, so the caddy is never tilted.

Known quirks:

- **question, open** (`guides-spat-strips-rotate`, found batch 6 (theme JavaScript)): spat strips every rotate() from the transform its callers pass, so the callers' tilts never apply.

  Evidence: careers-industry/assets/js/guides.js:15 `String(t).replace(/rotate\([^)]*\)/g, '')`; callers pass rotate(-10), rotate(-14), rotate(-16) and a rotation varied by n (:124, :126, :134, :136), so `render` versions differ only in color.

## `window.CI_GUIDES.pgArt`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt`
- Page: `/codebase/careers-industry/assets/js/guides/placeholder-art/#fn-window-CI_GUIDES-pgArt` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/placeholder-art.mdx`)

Draws a placeholder picture, with its full-width bands (backgrounds, floors, desks, skies) stretched far past its edges, so the picture still reads as one when its box is wider or taller than the drawing.

- Runs when:
  - test `tests/e2e/specs/17-scripts.spec.js`: `the student portfolio grid loads the guides and draws its covers, on its page and placed elsewhere`
  - test `dev/checks.php`: `the placeholder art is in guides.js, not site.js` (checks `pgArt: pgArt,` is handed back)
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt0`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfArt`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfHtml`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.blocks`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.fig`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.opSplit`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgProg`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.art`
  - `careers-industry/assets/js/site.js#window.CI_SITE.renderSP`
- Assumes:
  - A full-width background rect is stretched far past the 300 x 200 box, so a drawing cropped to a wider or taller frame has no bare edges.

## `window.CI_GUIDES.kettleG`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.kettleG`
- Page: `/codebase/careers-industry/assets/js/guides/placeholder-art/#fn-window-CI_GUIDES-kettleG` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/placeholder-art.mdx`)

Draws the electric kettle of the color, material and finish example, in the colors it is given.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt0`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.blocks`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.pgFit`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgFit`
- Page: `/codebase/careers-industry/assets/js/guides/placeholder-art/#fn-window-CI_GUIDES-pgFit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/placeholder-art.mdx`)

Looks at each drawing on the page and decides whether it fills its box, cropped, or is shown whole.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgFit`
- Reads:
  - dom `svg.pd-art:not(.pd-sketch)`: each drawing's size on the page
- Writes:
  - dom `svg.pd-art[preserveAspectRatio]`: `meet` when filling would crop more than a quarter, or the drawing has labels; `slice` otherwise

Known quirks:

- **dead-code, open** (`guides-pg-fit-before-never-labeled`, found batch 6 (theme JavaScript)): pgFit's list of labeled drawings includes `before`, which has no text, so it never counts as labeled.

  Evidence: careers-industry/assets/js/guides.js:229 `lab = /^(ortho|mfg|posmap|lockup|type|before):/.test(...) && s.querySelector('text')`; the `before` case in pgArt0 (:120-121) draws only rects, paths and circles, so `lab` is always false for it.

## `window.CI_GUIDES.artKinds`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.artKinds`
- Page: `/codebase/careers-industry/assets/js/guides/placeholder-art/#fn-window-CI_GUIDES-artKinds` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/placeholder-art.mdx`)

Lists every kind of drawing `pgArt0` can make, for the layout editor's picker.

- Runs when:
  - test `tests/e2e/specs/17-scripts.spec.js`: the editor's `META.artKinds()` equals the list of art kinds the picker offered before the art moved
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.artKinds`
- Assumes:
  - PURE. Reads `pgArt0`'s source text with `toString()`.

## `window.CI_GUIDES.pgOk`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgOk`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgOk` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

Says whether a design type can be shown: it has an example and isn't hidden.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgK`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetProg`
- Reads:
  - global `PGT_HIDE`

## `window.CI_GUIDES.pgK`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgK`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgK` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

The design type to show: the one the reader picked, or the program they picked in the resume guide, or the first type shown.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgOk`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgLayLoad`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgP`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSection`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetProg`
- Reads:
  - global `S.pgType`
  - global `S.rgProg`
  - global `PG_SHOW`: the first type shown, when neither choice can be shown

## `window.CI_GUIDES.pgP`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgP`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgP` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

The example portfolio for the design type shown.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgK`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRedraw`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSection`

## `window.CI_GUIDES.pgF`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgF`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgF` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

The format to show: `pdf` when the reader picked PDF, `web` otherwise.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgAll`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRedraw`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSection`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetFmt`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgShows`
- Reads:
  - global `S.pgFmt`

Known quirks:

- **comment-mismatch, open** (`guides-pg-f-comment-describes-kettle`, found batch 6 (theme JavaScript)): The comment above pgF describes kettleG, not pgF.

  Evidence: careers-industry/assets/js/guides.js:589 "// a kettle drawn in the 300 x 200 art space: body, lid, handle, spout and base" sits above `function pgF()` at :590; the kettle is drawn by kettleG at :222.

## `window.CI_GUIDES.pgDonut`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDonut`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgDonut` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

Draws a small ring chart showing a percentage.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfHtml`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.blocks`
- Facts: checked, nothing to record.

Known quirks:

- **comment-mismatch, open** (`guides-pg-donut-comments-describe-art`, found batch 6 (theme JavaScript)): The comments above pgDonut describe the placeholder art and pgFit, which live elsewhere in the file.

  Evidence: careers-industry/assets/js/guides.js:592-595 (image placeholders from brand shapes; drawings fit their frames, 1.17.1) sit above `function pgDonut` at :596; that work is pgArt0, pgArt and pgFit at :10-233.

## `window.CI_GUIDES.pgProg`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgProg`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgProg` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

Draws a sketch progression: a grid of rough thumbnails, a few developed concepts, and the refined sketch, each group with a caption.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgProg.wn`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmartC`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.blocks`

## `window.CI_GUIDES.pgProg.wn`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgProg.wn`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgProg-wn` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

Gives a wireframe drawing a number of 100 or more, which `pgArt0` draws as a sketch.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgProg`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.pgTl`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgTl`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgTl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

Draws a timeline: a row of items, each with a colored mark, a small label, a bold title and a line of text.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmartC`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.blocks`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.pgJourney`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgJourney`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgJourney` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

Draws a journey map with its own stage names written under the line.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.plainName`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfHtml`

Known quirks:

- **bug, open** (`guides-pg-journey-cuts-escaped-text`, found batch 6 (theme JavaScript)): pgJourney cuts escaped text to 40 characters, which can split an HTML entity.

  Evidence: careers-industry/assets/js/guides.js:612 `esc(plainName(items[k] || '')).slice(0, 40)`: a stage name whose 40th character falls inside `&amp;`, `&lt;` or `&quot;` leaves a broken entity, shown as literal text like `&am` in the journey map.

## `window.CI_GUIDES.pgQr`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgQr`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgQr` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

Draws a real QR code for an address, when the QR script is on the page.

- Calls:
  - `careers-industry/assets/js/qr.js#window.CIQR`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmartC`
- Reads:
  - global `window.CIQR`: only when the QR script is on the page

## `window.CI_GUIDES.pgDoc`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgDoc` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

Draws an example portfolio as HTML, page by page, as a website or a PDF.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.sec`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.qr`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.fig`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.stages`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.opSplit`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmart`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL`
- Reads:
  - global `P`: the example portfolio it is given
- Sends:
  - output `the example portfolio's HTML`

Known quirks:

- **dead-code, open** (`guide-css-unused-classes`, found batch 7 (theme styles, data, templates and patterns)): `guide.css` styles classes that no JS, PHP, JSON or HTML in the theme or plugin writes: `.xyz-f`, `.xyz-try`, `.dd`, `.pd-hero`, `.pd-crumb`, `.pd-frames` (`.n1`/`.n2`/`.n3`), `.pd-about`, `.pd-face`, `.pin.blk`, the older sketch progression (`.pd-prog`, `.pd-pc`, `.pd-rough`, `.pd-mid`, `.pd-fin`), `.pd-cols` and the older callouts (`.cl-art`, `.cl-lines`, `.cl-l`).

  CSS files have no units, so this note sits on `pgDoc`, which draws the Portfolio guide's `.pd-*` pages. The check covered class names built from pieces too, such as `'g' + b.items.length`, `'mt mt-' + p[0]` and rsClass's `'rl-sp-'`/`'rl-ty-'`. `guides.js` now draws callouts as one SVG inside `.pd-call`.

  Evidence: guide.css:117-118, 120-124 (.xyz-f, .xyz-try); 125-127 (.dd); 179 (.pd-hero); 182, 247 (.pd-crumb); 190, 223-227 (.pd-frames); 195-196 (.pd-about, .pd-face); 199 (.pin.blk); 266-274, 280, 300-301, 305, 312, 326-327, 330-336 (.pd-prog family); 276 (.pd-cols); 398-406 (.cl-*). A whole-word grep over careers-industry and careers-industry-core (*.js, *.php, *.json, *.html, excluding .min) finds none of these names. guides.js:657 draws the callout SVG.
- **question, open** (`guide-css-rules-overridden-later`, found batch 7 (theme styles, data, templates and patterns)): `guide.css` overrides its own rules later in the file. `.pd-ov` gets background `rgba(255,255,255,.94)`, then `#fff`. `.pd-ov.pd-open` gets `rgba(14,23,40,.9)`, then `.92`. `.pd-prog`'s `grid-template-columns` is set three times, twice with `!important`, and `.pd-prog` is itself unused. Only the last value of each takes effect.

  CSS files have no units, so this note sits on `pgDoc`, which draws `.pd-ov` and `.pd-open`.

  Evidence: guide.css:241 then 446 (.pd-ov background); 380 then 447 (.pd-ov.pd-open background); 266, 280 (!important) and 326 (!important) (.pd-prog grid-template-columns); guides.js:638, 697, 699 draw .pd-ov.

## `window.CI_GUIDES.pgDoc.sec`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.sec`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgDoc-sec` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

Wraps one page of the example portfolio, numbers it, and gives it its footer line.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.stages`

## `window.CI_GUIDES.pgDoc.qr`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.qr`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgDoc-qr` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

Draws a made-up QR code: real-looking corner squares and a fixed pattern of dots, pointing nowhere.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc`
- Facts: checked, nothing to record.

Known quirks:

- **dead-code, open** (`guides-pg-doc-qr-overwritten-vars`, found batch 6 (theme JavaScript)): pgDoc's qr helper assigns lx and ly and then overwrites them at once; k is declared and never used.

  Evidence: careers-industry/assets/js/guides.js:628 `var lx = x % 14, ly = y % 14; lx = x > 13 ? x - 14 : x; ly = y > 13 ? y - 14 : y;`; `var q = '', k, x, y` never uses k.

## `window.CI_GUIDES.pgDoc.ul`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.ul`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgDoc-ul` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

Draws a list, tagged so a step can pin it.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.blocks`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.pgDoc.fig`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.fig`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgDoc-fig` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

Draws a figure: a drawing with an optional caption.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.blocks`

## `window.CI_GUIDES.pgDoc.blocks`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.blocks`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgDoc-blocks` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

Draws one stage's page from its list of blocks: full-page images, splits, galleries, sketch progressions, statements, statistics, callouts, colorways, tables and notes.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.ul`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.fig`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgProg`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDonut`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.kettleG`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgTl`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.stages`

## `window.CI_GUIDES.pgDoc.stages`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.stages`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgDoc-stages` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

Draws a page for each stage of the example's case study.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.blocks`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.sec`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc`

## `window.CI_GUIDES.pgDoc.opSplit`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc.opSplit`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-example/#fn-window-CI_GUIDES-pgDoc-opSplit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-example.mdx`)

The project's opener as a split: the number, title, category, summary and a table of facts on one side, the hero drawing on the other.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgArt`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDoc`

Known quirks:

- **question, open** (`pg-split-cover-ignores-tools`, found batch 7 (theme styles, data, templates and patterns)): For the three types with `openSplit: true` (gd, mkt, uiux), the example's `tools` list is never drawn: `opSplit` shows only `meta`, whose 'Tools' row gets `data-k="tools"`. The block editor still offers the `tools` list for those types, so editing it changes nothing anyone sees.

  A question for the owner: drop `tools` for those types, or draw it.

  Evidence: careers-industry/assets/js/guides.js:693 (opSplit draws P.meta only, Tools row tagged data-k="tools"); :697 (P.tools read only in the non-split cover); careers-industry/assets/data/pg-examples.json (gd, mkt, uiux each have both `tools` and a 'Tools' meta row); careers-industry/assets/js/field-editor.js:11 (labels `tools` as 'Tools'; :25 HIDE lists openSplit but not tools).

## `window.CI_GUIDES.plainName`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.plainName`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-plainName` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

Turns a name that may hold HTML into plain text: tags removed, and the common escaped characters turned back.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgJourney`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSection`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSteps`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgPages`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.pgTypes`
- Assumes:
  - PURE. Its answer is plain text and must be escaped before it goes on a page.

## `window.CI_GUIDES.pgSteps`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSteps`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-pgSteps` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

Builds the list of steps for an example: the opening steps, one step for each stage of its process, and the closing steps.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.plainName`
  - `careers-industry/assets/js/site.js#window.CI_SITE.blockSteps`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSection`
- Reads:
  - global `BLOCKS`: the Portfolio guide block's own steps, through `blockSteps('portfolio.guide')`

## `window.CI_GUIDES.pgOrder`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgOrder`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-pgOrder` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

Lists the example's pages by section, in the order they appear.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Nothing calls it, and the file does not hand it back.

Known quirks:

- **dead-code, open** (`guides-pg-order-never-called`, found batch 6 (theme JavaScript)): pgOrder is never called and is not handed back.

  Evidence: careers-industry/assets/js/guides.js:892 defines it; it is not in the returned object (:1041-1080), and grep over careers-industry, careers-industry-core, tests, dev and tools finds no other mention.

## `window.CI_GUIDES.pgStepHtml`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgStepHtml`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-pgStepHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

The HTML of one step: its counter, heading, lead, paragraphs, pin labels and, on the last step, its buttons.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.tpl`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSection`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.step`
- Reads:
  - global `X.STEP_TOTAL`: the step count the editor set, when it set one

Known quirks:

- **question, open** (`guides-pg-step-html-shares-resume-keys`, found batch 6 (theme JavaScript)): The portfolio guide's step counter is looked up under the resume guide's site-text names, so editing it for one guide changes both.

  Evidence: careers-industry/assets/js/guides.js:896 uses T('Resume guide|Step counter', 'Step') and T('Resume guide|Step counter, “of”', ' of '), the same keys rgStepHtml uses at :363; the first-step eyebrow uses its own 'Portfolio guide|First step eyebrow'.

## `window.CI_GUIDES.pgSection`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSection`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-pgSection` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

Draws the whole portfolio guide: the top bar with the design type and format buttons, the step list, every step, and the example.

- Runs when:
  - call `careers-industry/assets/js/sections/portfolio.js`: the Portfolio guide section, as `A.G.pgSection()`
  - test `tests/e2e/specs/13-features-in-blocks.spec.js`: `#pg .rg-step` shows among blocks
  - test `tests/e2e/specs/19-features.spec.js`: the Portfolio guide block shows `.rg-wrap`
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgP`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgF`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSteps`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgK`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.plainName`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgStepHtml`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRebuild`
- Reads:
  - global `X.GUIDE_SLOT`: in the editor, an empty slot instead
- Writes:
  - global `PG`: the steps for this example

## `window.CI_GUIDES.pgIdOf`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgIdOf`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-pgIdOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

A page's ID: an added page's own ID, or its section.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgShows`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgVisited`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.pgShows`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgShows`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-pgShows` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

Says whether a step lights up a page.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgF`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgIdOf`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgVisited`

## `window.CI_GUIDES.pgAll`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgAll`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-pgAll` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

Says whether a step shows the whole document.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgF`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgVisited`

## `window.CI_GUIDES.pgVisited`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgVisited`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-pgVisited` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

The pages the reader has reached by a step: every page lit up by that step or one before it.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgAll`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgShows`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgIdOf`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`
- Reads:
  - dom `#pd-page .rd-sec`

## `window.CI_GUIDES.pgActive`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgActive`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-pgActive` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

Works out which step the reader is reading: the last one whose top has passed a line about a third of the way down the space below the guide's top bar.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderPG`
- Reads:
  - dom `#pg .rg-step, #pg-top, #pg-stage`: their places on screen

## `window.CI_GUIDES.renderPG`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderPG`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-renderPG` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

Sets the portfolio guide going once it is on the page: measures the top bar, watches for size changes, and shows the step being read.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgCamera`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgActive`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRebuild`
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Writes:
  - dom `#pg --rgtop`: the top bar's height

## `window.CI_GUIDES.pgApply`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-pgApply` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

Shows one step: updates the counter, the progress bar and the step list, lights up the step's pages of the example, adds its pins, and asks the camera to zoom in.

- Runs when:
  - js-event `scroll on window`: at most once a frame, from the listener this file adds
  - js-event `resize on window`: at most once a frame
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgFit`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgF`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgAll`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgVisited`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgShows`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgIdOf`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgCamera`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRebuild`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRedraw`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderPG`
- Writes:
  - global `S.pg`: the step shown
  - dom `#pd-page .rd-sec`: classes `todo`, `on`, `write`; and `overview` on the page
  - dom `#pd-page .pin`: numbered pins on the lit pages' parts
  - dom `#pg-count, #pg-bar, #pg-steps`: the counter, progress bar and current step
- Assumes:
  - The counter's words are English, not site text.

Known quirks:

- **dead-code, open** (`guides-pg-apply-pins-function-check-unused`, found batch 6 (theme JavaScript)): pgApply treats a step's pins as a possible function, but pins are always lists.

  Evidence: careers-industry/assets/js/guides.js:953 `ann = typeof s.ann === 'function' ? s.ann(F) : s.ann`; `ann` comes from TD lists (PG_OPEN/PG_CLOSE :871-881), block steps (saved JSON) or pgSteps `st[5]` (:885), never a function.
- **text-mismatch, open** (`guides-pg-apply-step-counter-english`, found batch 6 (theme JavaScript)): pgApply's step counter is hard-coded English, and its total ignores STEP_TOTAL, unlike pgStepHtml's site-text counter.

  Evidence: careers-industry/assets/js/guides.js:954 writes 'Start · N steps' / 'Step i of N' with PG.length - 1; pgStepHtml at :896 uses T('Resume guide|Step counter') and (X.STEP_TOTAL || PG.length) - 1, so the totals differ only when the editor sets STEP_TOTAL. rgApply at :413 has the same hard-coded English counter (its total does use X.STEP_TOTAL).

## `window.CI_GUIDES.pgCamera`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgCamera`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-pgCamera` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

Moves and scales the example so it fits the stage: the whole document, or a close view of the pages the step is about.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderPG`
- Reads:
  - global `S.pg`
- Writes:
  - dom `#pd-page style.transform`

## `window.CI_GUIDES.pgRebuild`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRebuild`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-pgRebuild` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

Draws the portfolio guide again after the design type or format changes, and lands on the same step, or the nearest one.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSection`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderPG`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgGo`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetFmt`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetProg`
- Writes:
  - dom `#pg`: replaced by a new guide

## `window.CI_GUIDES.pgSetProg`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetProg`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-pgSetProg` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

Switches the example to another design type, and remembers it in the browser.

- Runs when:
  - js-event `click on [data-action=pg-prog]`: through the page-wide click listener in `site.js`
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgOk`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgK`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRebuild`
  - `careers-industry/assets/js/site.js#window.CI_SITE.set`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `S.pgType`
  - storage `ci-pg-type`: local storage, through `store.set`

## `window.CI_GUIDES.pgSetFmt`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetFmt`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-pgSetFmt` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

Switches the example between website and PDF, and remembers it in the browser.

- Runs when:
  - js-event `click on [data-action=pg-fmt]`: through the page-wide click listener in `site.js`
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgF`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRebuild`
  - `careers-industry/assets/js/site.js#window.CI_SITE.set`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `S.pgFmt`
  - storage `ci-pg-fmt`: local storage, through `store.set`

## `window.CI_GUIDES.pgGo`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgGo`
- Page: `/codebase/careers-industry/assets/js/guides/portfolio-steps/#fn-window-CI_GUIDES-pgGo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/portfolio-steps.mdx`)

Scrolls the window so a step sits right below the guide's top bar.

- Runs when:
  - js-event `click on [data-action=pg-go]`: through the page-wide click listener in `site.js`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgRebuild`

## `window.CI_GUIDES.contactEmail`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.contactEmail`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-contactEmail` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

The careers office's email address as a link, or a link to the contact part of the page when the site has no usable address.

- Runs when:
  - test `dev/checks.php`: every `CI.site` key `guides.js` reads is in the resume and portfolio pages' site data
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.tpl`
- Reads:
  - global `CI.site.email`: the public email; without a valid one, a link to the Contact section (`#contact`)

## `window.CI_GUIDES.tpl`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.tpl`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-tpl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

Fills in a guide step's wording: shows or hides the bracketed parts that depend on the example, and puts in the example's own words for each `{name}`.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.contactEmail`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgStepHtml`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgStepHtml`
- Assumes:
  - PURE. Fills `{name}` placeholders and keeps or drops `[pdf: …]`, `[web: …]`, `[degrees: …]` and `[exhibitions: …]` parts.
  - In the editor (`EDIT`) it hands the wording back unchanged, so it can be edited.

Known quirks:

- **question, open** (`guides-tpl-degrees-counts-characters`, found batch 6 (theme JavaScript)): tpl's [degrees: …] test is P.edu.length > 1, but a portfolio example's edu is a string, so for portfolio wording it is true for any education line.

  Evidence: careers-industry/assets/js/guides.js:248 `degrees: !!(P && P.edu && P.edu.length > 1)`; the resume examples' edu is a list (site.js RGP, through rsNorm), but the portfolio example's edu at :519 is a string, whose length counts characters. No default portfolio wording uses [degrees: …] today; staff-edited wording could.

## `window.CI_GUIDES.rgP`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgP`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rgP` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

The example resume for the program the reader chose, or the Industrial Design one.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.exHtml`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgBullet`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSection`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSetProg`
- Reads:
  - global `S.rgProg`: the program the reader chose
  - global `RGP`: the example resumes from `site.js`

## `window.CI_GUIDES.rsKey`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsKey`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rsKey` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

Finds which program an example resume belongs to: `id`, `gd`, or `id` when it isn't one of them.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.rsAll`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsAll`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rsAll` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

Every program's saved resume layout: the editor's copy while staff are editing, or the one saved on the page's Resume guide block.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsLayout`
- Reads:
  - global `CI.resumeLayout`: the saved layouts, when the page has them
  - global `BLOCKS`: the Resume guide block's saved layouts otherwise

## `window.CI_GUIDES.rsLayout`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsLayout`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rsLayout` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

One program's resume layout, cleaned: every section in a known order, which are hidden, which go in the side column, how many columns, the spacing and the type size.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsAll`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsLayout.known`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsLayout.uniq`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.resumeLayout`
- Assumes:
  - Unknown section keys are dropped; every section is in the order, with `header` first.

## `window.CI_GUIDES.rsLayout.known`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsLayout.known`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rsLayout-known` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

Says whether a name is one of the resume's sections other than the header.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsLayout`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.rsLayout.uniq`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsLayout.uniq`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rsLayout-uniq` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

Keeps each item of a list once, in its first place.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsLayout`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.rsClass`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsClass`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rsClass` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

The classes for the resume's outer box, which set its spacing, type size and columns in the style sheet.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.rgPinClear`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPinClear`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rgPinClear` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

Takes every pin, highlight and marker that `rgPins` added off the example resume.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`
- Writes:
  - dom `.pin, .rd-tx, [data-ai], .mk, .hl`: inside the page it is given: removes pins, unwraps found phrases, clears marks

## `window.CI_GUIDES.rgFind`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgFind`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rgFind` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

Finds a phrase inside one section of the resume and wraps it in its own element, so a pin can point at it.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins`
- Reads:
  - dom `.rd-sec`: the section's text, to find a phrase
- Writes:
  - dom `span.rd-tx`: wraps the phrase it finds, when it sits in one text node

## `window.CI_GUIDES.rgPins`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rgPins` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

Puts a step's numbered pins on the example resume, and hands back, for each pin, the elements it marks.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgFind`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins.pin`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins.mark`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/editor.js#ResumeGuideWindow`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`
- Writes:
  - dom `.pin`: numbered circles added to the example

## `window.CI_GUIDES.rgPins.pin`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins.pin`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rgPins-pin` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

Makes one numbered pin and puts it in an element.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins.mark`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.rgPins.mark`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins.mark`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rgPins-mark` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

Marks one element as pointed at by the current pin, and gives it the pin.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins.pin`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins`

## `window.CI_GUIDES.rgDoc`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rgDoc` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

Draws an example resume as HTML: the header, then each section in the saved order, in one column or two.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc.it`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc.bl`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc.mt`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc.k0`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsKey`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsLayout`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsClass`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSection`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSetProg`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.guideDoc`
- Reads:
  - global `P`: the example resume it is given
- Sends:
  - output `the example resume's HTML`

## `window.CI_GUIDES.rgDoc.it`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc.it`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rgDoc-it` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

Wraps one entry of a resume section in a box that says which list it is in and where.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.rgDoc.bl`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc.bl`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rgDoc-bl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

Draws an entry's bullets as a list, each bullet tagged with where it is.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.rgDoc.mt`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc.mt`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rgDoc-mt` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

A little space above every entry after the first.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.rgDoc.k0`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc.k0`
- Page: `/codebase/careers-industry/assets/js/guides/resume-example/#fn-window-CI_GUIDES-rgDoc-k0` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-example.mdx`)

Tags a part with its `data-k` code, on a section's first entry only.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.exHtml`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.exHtml`
- Page: `/codebase/careers-industry/assets/js/guides/resume-steps/#fn-window-CI_GUIDES-exHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-steps.mdx`)

One version of the example bullet on the Quantify impact step, with its "what you did", "result" and "how" parts colored.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgP`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgBullet`

## `window.CI_GUIDES.rgStepHtml`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgStepHtml`
- Page: `/codebase/careers-industry/assets/js/guides/resume-steps/#fn-window-CI_GUIDES-rgStepHtml` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-steps.mdx`)

Draws one step of the resume guide: its counter, heading, wording, pin labels, and the extras of the Quantify impact and last steps.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.tpl`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.safeUrl`
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TR`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSection`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSetProg`
  - `careers-industry/assets/js/site.js#window.CI_SITE.editorApi.step`
- Reads:
  - global `S.rgEx`: the version of the example bullet that is pressed
  - global `X.STEP_TOTAL`: the step count the editor set, when it set one

## `window.CI_GUIDES.rgSection`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSection`
- Page: `/codebase/careers-industry/assets/js/guides/resume-steps/#fn-window-CI_GUIDES-rgSection` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-steps.mdx`)

Draws the whole resume guide: the bar with the counter and program buttons, the list of steps to jump to, every step, and the example resume.

- Runs when:
  - call `careers-industry/assets/js/sections/resume.js`: the Resume guide section, as `A.G.rgSection()`
  - test `tests/e2e/specs/01-public.spec.js`: `the guides load only where a guide is shown`: `#rg` is visible
  - test `tests/e2e/specs/13-features-in-blocks.spec.js`: `#rg .rg-step` shows among blocks
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgP`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgStepHtml`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `X.GUIDE_SLOT`: in the editor, an empty slot instead

## `window.CI_GUIDES.rgVisited`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgVisited`
- Page: `/codebase/careers-industry/assets/js/guides/resume-steps/#fn-window-CI_GUIDES-rgVisited` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-steps.mdx`)

Which sections of the resume the reader has reached by a given step.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSetProg`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.rgActive`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgActive`
- Page: `/codebase/careers-industry/assets/js/guides/resume-steps/#fn-window-CI_GUIDES-rgActive` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-steps.mdx`)

Works out which step the reader is reading: the last one whose top has passed a line about a third of the way down the space below the guide's top bar.

- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderRG`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSetProg`
- Reads:
  - dom `#rg .rg-step, #rg-top, #rg-stage`: their places on screen

## `window.CI_GUIDES.renderRG`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderRG`
- Page: `/codebase/careers-industry/assets/js/guides/resume-steps/#fn-window-CI_GUIDES-renderRG` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-steps.mdx`)

Sets the resume guide going on the page: measures the top bar, starts watching for size changes, and shows the step being read.

- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgCamera`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgActive`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`
- Writes:
  - dom `#rg --rgtop`: the top bar's height

## `window.CI_GUIDES.rgApply`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`
- Page: `/codebase/careers-industry/assets/js/guides/resume-steps/#fn-window-CI_GUIDES-rgApply` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-steps.mdx`)

Shows one step: updates the counter, the progress bar and the step list, lights up the step's sections of the resume, adds its pins and rings, and asks the camera to zoom in.

- Runs when:
  - js-event `scroll on window`: at most once a frame, from the listener this file adds
  - js-event `resize on window`: at most once a frame
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgP`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply.here`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgVisited`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPinClear`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgBullet`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgCamera`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderRG`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSetProg`
- Reads:
  - global `X.STEP_TOTAL`: the counter's total, when the editor set one
- Writes:
  - global `S.rg`: the step shown
  - dom `#rd-page .rd-sec`: classes `todo`, `on`, `write`; and `overview` on the page
  - dom `#rg-count, #rg-bar, #rg-steps`: the counter, progress bar and current step
- Assumes:
  - The counter's words are English, not site text.

## `window.CI_GUIDES.rgApply.here`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply.here`
- Page: `/codebase/careers-industry/assets/js/guides/resume-steps/#fn-window-CI_GUIDES-rgApply-here` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-steps.mdx`)

Says whether the example resume shows a given section.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`
- Facts: checked, nothing to record.

## `window.CI_GUIDES.rgSetProg`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSetProg`
- Page: `/codebase/careers-industry/assets/js/guides/resume-steps/#fn-window-CI_GUIDES-rgSetProg` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-steps.mdx`)

Switches the example to another program, remembers the choice in the browser, and redraws the steps and the resume with a short fade.

- Runs when:
  - js-event `click on [data-action=rg-prog]`: through the page-wide click listener in `site.js`
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgP`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgStepHtml`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgVisited`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgActive`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.set`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `S.rgProg`
  - storage `ci-rg-prog`: local storage, through `store.set`

## `window.CI_GUIDES.rgCamera`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgCamera`
- Page: `/codebase/careers-industry/assets/js/guides/resume-steps/#fn-window-CI_GUIDES-rgCamera` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-steps.mdx`)

Moves and scales the example resume, like a camera: the whole page fits on the opening step, and on any other step it glides in on the lit sections.

- Runs when:
  - js-event `click on [data-action=rg-ex]`: after `site.js` changes the example bullet
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderRG`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`
- Writes:
  - dom `#rd-page style.transform`

## `window.CI_GUIDES.rgBullet`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgBullet`
- Page: `/codebase/careers-industry/assets/js/guides/resume-steps/#fn-window-CI_GUIDES-rgBullet` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-steps.mdx`)

Sets the first bullet of the example resume: the chosen version of the example bullet on the Quantify impact step, and the example's own first bullet everywhere else.

- Runs when:
  - js-event `click on [data-action=rg-ex]`: after `site.js` sets `S.rgEx`
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgP`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.exHtml`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`
- Reads:
  - global `S.rgEx`: the version of the example bullet picked
  - global `S.rg`: the step shown
- Writes:
  - dom `#rd-b1 .b1t`: the example bullet, with the class `swap` to replay its animation

## `window.CI_GUIDES.rgGo`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgGo`
- Page: `/codebase/careers-industry/assets/js/guides/resume-steps/#fn-window-CI_GUIDES-rgGo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-steps.mdx`)

Scrolls the page so a given step lands at the reading line.

- Runs when:
  - js-event `click on [data-action=rg-go]`: through the page-wide click listener in `site.js`
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.setupWidgets`

## `window.CI_GUIDES.copyText`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.copyText`
- Page: `/codebase/careers-industry/assets/js/guides/resume-steps/#fn-window-CI_GUIDES-copyText` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-steps.mdx`)

Copies text to the reader's clipboard, with an older way to do it when the browser won't allow the new one.

- Runs when:
  - js-event `click on [data-action=rg-copy]`: through `site.js`'s click listener; no element on the site has this action
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.copyText.fb`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - other `the clipboard`: `navigator.clipboard.writeText` on a secure page, or `fb`
- Assumes:
  - Returns a promise that settles once the text is copied, falling back to a hidden text box when the clipboard tool fails.

Known quirks:

- **dead-code, open** (`guides-copy-text-no-rg-copy-element`, found batch 6 (theme JavaScript)): copyText's only caller is the rg-copy click case, but nothing in the repository draws an element with data-action="rg-copy".

  Evidence: careers-industry/assets/js/site.js:1486 `case 'rg-copy': G.copyText($('#rd-b1 .b1t').textContent)`; grep for rg-copy finds no other match in the theme, plugin, tests, dev or tools (staff-edited step wording could still add one).

## `window.CI_GUIDES.copyText.fb`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.copyText.fb`
- Page: `/codebase/careers-industry/assets/js/guides/resume-steps/#fn-window-CI_GUIDES-copyText-fb` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-steps.mdx`)

The older way to copy text: put it in a hidden text box, select it, and ask the browser to copy.

- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.copyText`
- Writes:
  - dom `textarea`: a hidden, read-only text box added to `document.body` and removed again
- Sends:
  - other `the clipboard`: `document.execCommand('copy')`

## `window.CI_GUIDES.annHl`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.annHl`
- Page: `/codebase/careers-industry/assets/js/guides/resume-steps/#fn-window-CI_GUIDES-annHl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/resume-steps.mdx`)

Lights up the part of the example a pin's label is about, while the reader points at the label or tabs to it.

- Runs when:
  - js-event `mouseover on document`: from the listener this file adds; `.rg-ann button` only
  - js-event `focusin on document`: the same, for tabbing
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$$`
- Called by:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES`
- Reads:
  - global `S.rg`
  - global `S.pg`: the step each guide shows: a label lights its part only on that step
- Writes:
  - dom `.rd-page .hl`: clears every light, then lights the parts the label names on the lit sections

## `window.CI_GUIDES`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

The whole file: sets up both guides with the tools `site.js` passes in, adds the scroll, resize and pointing listeners, and hands back the guides' functions and lists.

- Runs when:
  - test `dev/checks.php`: `the placeholder art is in guides.js, not site.js`
  - test `tests/e2e/specs/01-public.spec.js`: `the guides load only where a guide is shown`
  - test `tests/e2e/specs/17-scripts.spec.js`: only the Resume and Portfolio pages and the student portfolio grid load `guides.js`
- Calls:
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSteps`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgActive`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.annHl`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgApply`
  - `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgActive`
  - `careers-industry/assets/js/site.js#window.CI_SITE.TD`
  - `careers-industry/assets/js/site.js#window.CI_SITE.blockSteps`
  - `careers-industry/assets/js/site.js#window.CI_SITE.raw`
  - `careers-industry/assets/js/site.js#window.CI_SITE.on`
  - `careers-industry/assets/js/site.js#window.CI_SITE.$`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE`
- Reads:
  - global `CI.pgWords`: the other design types' examples, from `pg-examples.json`
  - global `CI.pgLayout`: layout mode, defaults and saved layouts
  - request `pglayout`: `?pglayout=classic` turns saved layouts off
- Sends:
  - output `the object of guide functions and lists`: kept by `site.js` as `G`
- Assumes:
  - Runs once, called by `site.js` with its tools; `on` adds no listeners in the editor.

## `window.CI_GUIDES.rgP~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgP~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-rgP~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that picks the example resume, `rgP`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.rgP`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `rgP`

## `window.CI_GUIDES.RS_KEYS`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.RS_KEYS`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-RS_KEYS` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the list of the example resume's section keys, `RS_KEYS`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.RS_KEYS`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `RS_KEYS`

## `window.CI_GUIDES.RS_NAMES`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.RS_NAMES`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-RS_NAMES` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the names of the example resume's sections, by key, `RS_NAMES`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.RS_NAMES`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `RS_NAMES`

## `window.CI_GUIDES.RS_PARTS`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.RS_PARTS`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-RS_PARTS` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the parts of each resume section a step can pin, `RS_PARTS`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.RS_PARTS`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `RS_PARTS`

## `window.CI_GUIDES.rsLayout~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rsLayout~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-rsLayout~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that works out an example resume's layout, `rsLayout`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.rsLayout`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `rsLayout`

## `window.CI_GUIDES.rgPinClear~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPinClear~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-rgPinClear~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that clears the pins from the example resume, `rgPinClear`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.rgPinClear`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `rgPinClear`

## `window.CI_GUIDES.rgPins~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgPins~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-rgPins~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that puts a step's pins on the example resume, `rgPins`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.rgPins`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `rgPins`

## `window.CI_GUIDES.rgDoc~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgDoc~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-rgDoc~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that draws an example resume, `rgDoc`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.rgDoc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `rgDoc`

## `window.CI_GUIDES.RG`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.RG`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-RG` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the resume guide's steps, `RG`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.RG`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `RG`

## `window.CI_GUIDES.rgStepHtml~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgStepHtml~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-rgStepHtml~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that draws one resume guide step, `rgStepHtml`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.rgStepHtml`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `rgStepHtml`

## `window.CI_GUIDES.rgSection~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSection~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-rgSection~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that draws the whole resume guide, `rgSection`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/sections/resume.js`: reading `A.G.rgSection`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `rgSection`

## `window.CI_GUIDES.renderRG~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderRG~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-renderRG~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that sets the resume guide going, `renderRG`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.renderRG`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `renderRG`

## `window.CI_GUIDES.rgSetProg~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgSetProg~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-rgSetProg~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that switches the example resume's program, `rgSetProg`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.rgSetProg`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `rgSetProg`

## `window.CI_GUIDES.rgCamera~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgCamera~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-rgCamera~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that zooms the example resume, `rgCamera`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.rgCamera`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `rgCamera`

## `window.CI_GUIDES.rgBullet~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgBullet~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-rgBullet~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that swaps the example bullet, `rgBullet`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.rgBullet`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `rgBullet`

## `window.CI_GUIDES.rgGo~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.rgGo~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-rgGo~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that scrolls to a resume guide step, `rgGo`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.rgGo`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `rgGo`

## `window.CI_GUIDES.copyText~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.copyText~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-copyText~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that copies text to the clipboard, `copyText`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.copyText`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `copyText`

## `window.CI_GUIDES.PGP`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PGP`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-PGP` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the example portfolios, by design type, `PGP`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.PGP`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PGP`

## `window.CI_GUIDES.PG_TYPES`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PG_TYPES`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-PG_TYPES` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the design types, `PG_TYPES`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.PG_TYPES`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PG_TYPES`

## `window.CI_GUIDES.PGP_KEY`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PGP_KEY`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-PGP_KEY` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the site text key each example portfolio is saved under, `PGP_KEY`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.PGP_KEY`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PGP_KEY`

## `window.CI_GUIDES.PGT_BASE`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PGT_BASE`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-PGT_BASE` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the type each added design type takes its default layouts from, `PGT_BASE`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.PGT_BASE`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PGT_BASE`

## `window.CI_GUIDES.PGT_HIDE`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PGT_HIDE`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-PGT_HIDE` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the design types that are hidden, `PGT_HIDE`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.PGT_HIDE`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PGT_HIDE`

## `window.CI_GUIDES.PF_CUR`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PF_CUR`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-PF_CUR` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the example and format smart blocks are drawn for, `PF_CUR`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.PF_CUR`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PF_CUR`

## `window.CI_GUIDES.pfSmartDef~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pfSmartDef~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-pfSmartDef~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that gives a smart block's starting settings, `pfSmartDef`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.pfSmartDef`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `pfSmartDef`

## `window.CI_GUIDES.pgDocL~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgDocL~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-pgDocL~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that draws a laid-out example portfolio, `pgDocL`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.pgDocL`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `pgDocL`

## `window.CI_GUIDES.pgMaster~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgMaster~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-pgMaster~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that gives the footer line settings, `pgMaster`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.pgMaster`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `pgMaster`

## `window.CI_GUIDES.PG_OPEN`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PG_OPEN`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-PG_OPEN` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the portfolio guide's opening steps, `PG_OPEN`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.PG_OPEN`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PG_OPEN`

## `window.CI_GUIDES.PG_CLOSE`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PG_CLOSE`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-PG_CLOSE` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the portfolio guide's closing steps, `PG_CLOSE`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.PG_CLOSE`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PG_CLOSE`

## `window.CI_GUIDES.plainName~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.plainName~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-plainName~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that turns a name into plain text, `plainName`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.plainName`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `plainName`

## `window.CI_GUIDES.pgStepHtml~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgStepHtml~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-pgStepHtml~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that draws one portfolio guide step, `pgStepHtml`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.pgStepHtml`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `pgStepHtml`

## `window.CI_GUIDES.pgSection~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSection~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-pgSection~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that draws the whole portfolio guide, `pgSection`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/sections/portfolio.js`: reading `A.G.pgSection`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `pgSection`

## `window.CI_GUIDES.renderPG~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.renderPG~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-renderPG~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that sets the portfolio guide going, `renderPG`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.renderPG`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `renderPG`

## `window.CI_GUIDES.pgSetProg~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetProg~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-pgSetProg~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that switches the example portfolio's design type, `pgSetProg`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.pgSetProg`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `pgSetProg`

## `window.CI_GUIDES.pgSetFmt~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgSetFmt~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-pgSetFmt~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that switches the example portfolio's format, `pgSetFmt`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.pgSetFmt`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `pgSetFmt`

## `window.CI_GUIDES.pgGo~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.pgGo~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-pgGo~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Hands back the function that scrolls to a portfolio guide step, `pgGo`, each time it is read.

- Runs when:
  - call `careers-industry/assets/js/site.js`: reading `G.pgGo`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `pgGo`

## `window.CI_GUIDES.PF_CUR~2`

- Id: `careers-industry/assets/js/guides.js#window.CI_GUIDES.PF_CUR~2`
- Page: `/codebase/careers-industry/assets/js/guides/what-it-hands-back/#fn-window-CI_GUIDES-PF_CUR~2` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/guides/what-it-hands-back.mdx`)

Lets code outside the file change `PF_CUR`, the example and format smart blocks are drawn for.

- Runs when:
  - call `careers-industry/assets/js/site.js`: writing `G.PF_CUR` in `editorApi.pgSmartDef`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `PF_CUR`
