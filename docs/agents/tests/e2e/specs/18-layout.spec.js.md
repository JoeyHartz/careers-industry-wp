# tests/e2e/specs/18-layout.spec.js

The end-to-end tests of the page grid on pages built from blocks. Sections, wide blocks and the theme's patterns share one left and right edge at every width, other blocks start on that left edge, centered things stay centered, and the editor lays them out the same.

A page built from blocks mixes the site's sections, the theme's patterns and ordinary blocks. For the page to look like one design, their edges must line up. This file holds five end-to-end tests of that "one grid". Four measure one test page at four window widths. Sections, wide blocks and full-width bands must share the same left and right edges. Blocks that aren't wide must start on that left edge, at most 760 pixels wide, instead of sitting in the middle. A group set to center, and centered text, must stay centered. The fifth test checks that the block editor lays the blocks out the same way.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/18-layoutspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/18-layout.spec.mdx`)

Documented: 7. With facts: 7.

## `pattern`

- Id: `tests/e2e/specs/18-layout.spec.js#pattern`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/18-layoutspec/#fn-pattern` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/18-layout.spec.mdx`)

Reads one of the theme's patterns from its file and hands back its blocks, without the PHP header at the top.

- Runs when:
  - file-load `tests/e2e/specs/18-layout.spec.js`: five times, while `CONTENT` is built
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `careers-industry/patterns/<n>.php`
- Assumes:
  - The pattern file has one `?>`, closing its PHP header, and no PHP among its blocks.

## `sec`

- Id: `tests/e2e/specs/18-layout.spec.js#sec`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/18-layoutspec/#fn-sec` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/18-layout.spec.mdx`)

Writes one section block as block text, by the section's name.

- Runs when:
  - file-load `tests/e2e/specs/18-layout.spec.js`: twice, while `CONTENT` is built
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `para`

- Id: `tests/e2e/specs/18-layout.spec.js#para`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/18-layoutspec/#fn-para` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/18-layout.spec.mdx`)

Writes one paragraph block holding the text given, with a class of its own when one is given.

- Runs when:
  - file-load `tests/e2e/specs/18-layout.spec.js`: four times, while `CONTENT` is built
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `group`

- Id: `tests/e2e/specs/18-layout.spec.js#group`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/18-layoutspec/#fn-group` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/18-layout.spec.mdx`)

Writes one group block around other blocks, with the settings and class given.

- Runs when:
  - file-load `tests/e2e/specs/18-layout.spec.js`: three times, while `CONTENT` is built
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `box`

- Id: `tests/e2e/specs/18-layout.spec.js#box`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/18-layoutspec/#fn-box` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/18-layout.spec.mdx`)

Measures an element's left and right edges on the screen.

- Runs when:
  - test `tests/e2e/specs/18-layout.spec.js`: inside `page.evaluate` in each "one grid at …px" test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `the element's bounding box`

## `content`

- Id: `tests/e2e/specs/18-layout.spec.js#content`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/18-layoutspec/#fn-content` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/18-layout.spec.mdx`)

Measures where a section's content starts and ends: the edges of its `.wrap` box, inside its padding.

- Runs when:
  - test `tests/e2e/specs/18-layout.spec.js`: inside `page.evaluate` in each "one grid at …px" test, once per section
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.wrap`: its bounding box and computed left and right padding
- Assumes:
  - Every section placed on the page draws a `.wrap` inside it.

## `textCentre`

- Id: `tests/e2e/specs/18-layout.spec.js#textCentre`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/18-layoutspec/#fn-textCentre` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/18-layout.spec.mdx`)

Finds the middle of an element's text on the screen, rather than the middle of its box.

- Runs when:
  - test `tests/e2e/specs/18-layout.spec.js`: inside `page.evaluate` in each "one grid at …px" test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `the element's text`: measured through a range
