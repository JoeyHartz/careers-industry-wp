# Portfolio guide layout data

Since 1.12.0 the portfolio guide's example pages are drawn from layout data: for each design type and format, a list
of pages, each with frames that say where its blocks sit. This file describes the format. The code that reads it is
`pgDocL()` in `assets/js/site.js`; the code that writes the defaults is `tools/guide-capture.js`; saved changes are
cleaned by `ci_gl_clean_page()` in `inc/guide-layout.php`.

## Where it lives

| What | Where |
| --- | --- |
| Defaults, one file per design type | `assets/data/pg-layout-<type>.json` (`id`, `cmf`, `gd`, `mkt`, `svc`, `uiux`) |
| The examples' wording (but Product Design's) | `assets/data/pg-examples.json`, given to the page as `CI.pgWords` |
| Saved changes | post meta `_ci_guide_layout` on the Portfolio page (revisions on; only Administrators can write it, through the REST API) |
| On or off | option `ci_guide_layouts`: `layout` (default) or `classic`, in Careers & Industry › Settings › Guides |

The Portfolio page includes the `id` (Product Design) defaults inline; the other types' files load when a visitor
picks that type. Until a file has loaded, those pages are drawn by the code, which looks the same. In the block editor,
all types are included. Add `?pglayout=classic` to the page address to see the code drawing.

## A default file

```json
{
  "v": 1,
  "type": "id",
  "web": { "pages": [ PAGE, … ] },
  "pdf": { "pages": [ PAGE, … ] }
}
```

## A page

| Key | Meaning |
| --- | --- |
| `id` | The page's section name (`data-sec`): `head`, `grid`, `cover`, a stage's key, `outcome`, `about`, `end` |
| `w`, `h` | The page's padding box when measured, in px (web pages are 548 or 564 wide; PDF pages are 610 × 471). The page is given height `h`. |
| `tx` | A short signature of the page's text when measured. If the page's wording has been changed since (in the side panel), the page is drawn by the code instead, so longer text can't overlap. Saved pages skip this check. |
| `kids` | How many child elements the page and each container between it and its frames had (`""` is the page itself, `"2"` its third child). If the code draws a different structure, the page is drawn by the code instead. |
| `frames` | The frames, in drawing order |

## A frame

| Key | Meaning |
| --- | --- |
| `id` | `<page>-<n>`, unique in the file |
| `src` | Which element of the page as the code draws it: child indexes from the page, dot-separated (`"3"`, `"2.1"`) |
| `type` | `image`, `drawing`, `text`, `list`, `quote`, `stat`, `color`, `smart`, `table` or `group` (for the editor; drawing doesn't depend on it) |
| `role` | The part tag (`data-k`) steps pin, if the element has one |
| `x`, `y`, `w`, `h` | Position and size, as percentages of the page's padding box (x and w of its width, y and h of its height) |
| `z` | Stacking: 0 for blocks that were in the normal flow, 1 or more for blocks that were positioned (and so drawn above) |
| `fit` | 1 if the frame's height follows its content: it gets no fixed height, so a pin or a longer word can grow it |
| `g` | With `fit`, which way it grows: absent (down), `up` (it was anchored to the bottom of its page) or `mid` (centered) |
| `lock` | 1: the layout editor won't move or resize it (no effect on the site) |
| `hide` | 1: not shown on this page |
| `del` | 1: removed (a block the code draws stays listed, so it can be brought back) |
| `c` | Its own content (1.14.0), drawn instead of the code's block: see below. With `src`, it replaces that block in place; without, it's added to the page |
| `near` | For an added block with no `src`: the block it was copied from, so it's placed beside it (and keeps that block's surroundings for styling) |

## A frame's own content (`c`)

| `c.k` | Holds |
| --- | --- |
| `text` | `html` (bold and italic only), `st` (style: `heading`, `label`, `lead`, `body`, `caption`), `al` (`left`, `center`, `right`), `inv` (light text) |
| `list` | `items` (each bold and italic only), `st` (`lead` or `body`), `inv` |
| `quote` | `html` |
| `stat` | `num` and `html`; `pct` (0–100) adds a ring |
| `color` | `col`: `navy`, `orange`, `rust`, `tint`, `mist`, `paper` or `white` |
| `art` | A drawing from the library: `art` (its name, as in `pgArt()`), `n` (variation), `cap` (caption); a journey map (`art: journey`) can have `items`, its stages' labels (up to 8) |
| `image` | From the Media Library: `id`, `url`, `sizes` (`[{u, w}]`, so the browser loads the size the block needs), `alt`, `fit` (`cover` or `contain`), `fx`, `fy` (focal point, %), `z` (zoom, 1–4), `cap` |
| `smart` | A smart block, as the code draws it for this design type (or the first type that has one): `s` is `prog` (sketch progression), `tl` (timeline) or `qr` (QR code). Its own settings (1.17.0), each optional: `prog` takes `caps` (three captions), `nr` (rough sketches, 1–24) and `nm` (developed ones, 1–6); `tl` takes `items` (`[when, phase, text]`, up to 8); `qr` takes `url` (a real QR code for it, when `assets/js/qr.js` is on the page) |
| `html` | A block copied from the code drawing when its text was edited (or it was copied): its HTML, with drawings as `<i data-art="name:n">` and images as `<img data-ci="…">` (the image's settings, URL-encoded JSON). Copied with its surroundings, it's wrapped in `<div class="… pf-ctx" style="display:contents">` and the block itself is marked `data-pf` |

The server keeps only these keys and cleans the HTML (`ci_gl_clean_content()`).

## Pages added, removed and reordered

A saved format can also hold:

- added pages: `pages[id]` with `add: 1`, `sec` (the step's section name, so steps that show it show this page too), `cls` (the page's classes) and its own frames (all with `c`); ids look like `research~a1b2`
- removed pages: `pages[id] = { id, del: 1 }`
- `order`: every page id in the order they're drawn (the editor only moves pages within their step)

- a step's own page (1.16.0): `pages[key]` for a stage with no default page (one added in the layout editor), like an
  added page but without `add`: it's drawn instead of the code's page for that stage (its own frames, all with `c`;
  `cls` its classes) and placed where the code puts that stage, unless `order` says otherwise

- a page replaced with a copy of another example's page (1.17.0): `rep: 1`, its own frames (all with `c`) and `cls`; the
  code's blocks for that page aren't drawn
- `nm` on any page: `1` leaves the master's footer line off it, `0` puts it on (the opening page has it off to start)

## Masters (1.17.0)

`_master` at the top of the saved value: `{ "web": MASTER, "pdf": MASTER }`, the footer line on every page of that format
in every design type. A MASTER has `on`, `nm` (the name), `pj` (the project's number and name), `pn` (the page number),
each `0` or `1`, `name` (text) and `pos` (`bl`, `bc`, `br`, `tl`, `tc`, `tr`). Without one, the PDF shows the footer as
before (the name from the wording "Your name in page footers", the project, the page number, bottom left) and the
website none. The page numbers follow the drawn order. `pgMaster()` and the end of `pgDocL()` in `site.js` draw it.

## Design types (1.17.0)

The guide's buttons are the wording list `Portfolio guide|Design types`: rows of `[code, name, short name, hidden, base]`
(`hidden` is `'1'` or empty; `base` only on types added in the editor). The theme's six have their examples in the
code (Product Design, in `site.js`) and in `assets/data/pg-examples.json` (the other five). A type added in the layout
editor keeps its example in the guide section's wording as `Portfolio guide|Example: <code>` (cleaned like the Product
Design example), its saved pages under its code here, and starts from its `base` type's default layout files, so it
needs no file of its own. Hidden types stay in the editor and out of the guide.

## History (1.17.0)

`GET /wp-json/ci/v1/guide-history/<page id>` (Administrators): the page's revisions, newest first, one for each change
to the guide: `layout` (this value, from the revision's meta), `t` and `steps` (the Portfolio guide section's wording and
Guide step blocks), `who`, `date` and `pages` (how many pages had saved changes). The layout editor's History restores
one into its draft.

## Steps and the pages they show (1.16.0)

A step shows pages by section name (`secs`, as before: a stage shows its own key, `['all']` the whole example). Picked
in the layout editor, a step also has `pg`: `{ "web": [page ids], "pdf": [page ids] }` (an added page's own id, such as
`research~a1b2`; `["all"]` for the whole example). With `pg` for the format, `secs` is ignored there (`pgShows()` in
`site.js`). Shared steps keep it in their Guide step block (`step.pg`); a design type's own steps keep it as the 7th
part of the stage in its example (`[key, name, heading, tips, page, ann, pg]`). Pins (`ann`) point to part names
(`data-k`); a frame's `role` sets or overrides its block's part name. A step showing no page that exists in the
format shows the whole example.

Each frame's element is drawn by `pgDoc()` as before (wording, drawings, the generators, part tags for pins), then
given `position:absolute` with these values. Containers between the page and a frame (a split, a grid, the sketch
progression…) get the class `lay-x` and stop being positioned.

## The layout editor

`assets/js/guide-editor.js` (1.13.0; content, blocks and pages since 1.14.0) loads when **Edit layouts** is pressed on the Portfolio guide section. It edits a copy of the `_ci_guide_layout` value; **Done** puts it in the page (`editPost`), and it's saved, with a revision, when the page is updated. Its Steps mode (1.16.0) also changes the section's `t` (the examples' stages) and its Guide step blocks, through `onDone(layout, { t, steps })`. A changed page is stored whole under its id, so the site uses it instead of the default (and skips the `tx` check).

## Changing the code

After changing how the portfolio examples are drawn, measure them again with the site running locally:

```
node tools/guide-capture.js http://localhost:8099           # rewrite the files
node tools/guide-capture.js http://localhost:8099 --check   # only compare
```

Frame sizes follow the text, so measure with the same fonts as the live site: Inter Tight self-hosted in
`assets/fonts` (`InterTight-Variable.ttf`), or reachable from Google Fonts. The release workflow runs
`node tools/guide-capture.js --validate`, which checks that every design type has a well-formed file but can't measure.
