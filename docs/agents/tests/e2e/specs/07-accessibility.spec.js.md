# tests/e2e/specs/07-accessibility.spec.js

The accessibility spec. Sixteen of the site's main pages are checked against the WCAG 2 A and AA rules with axe-core, in the light theme and in the dark one, after each page has drawn itself and run its scroll effects; the student's Site tour card and panel are checked against WCAG 2.2 AA and by keyboard; and the tours for faculty, partners and alumni are checked with axe-core and for the contrast of each stop's outline.

Some visitors use a screen reader, a keyboard instead of a mouse, or need strong contrast to read text. WCAG, the Web Content Accessibility Guidelines, is the published list of rules that keep a page usable for them, in levels A, AA and AAA. axe-core is a library that checks a page against those rules; it is the engine behind the accessibility score in Lighthouse, Chrome's page checker.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/07-accessibilityspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/07-accessibility.spec.mdx`)

Documented: 8. With facts: 8.

## `axe`

- Id: `tests/e2e/specs/07-accessibility.spec.js#axe`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/07-accessibilityspec/#fn-axe` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/07-accessibility.spec.mdx`)

Runs axe-core on the page as it is now, once it has stopped scrolling and fading, and adds each problem it finds to `problems` under a label.

- Runs when:
  - test `tests/e2e/specs/07-accessibility.spec.js`: the student's Site tour test: the offer card, stops 1 and 2, and stop 2 as the phone's sheet, in each theme
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `the whole page`: axe-core's `TOUR_AXE` rules, once scrolling and animations with an end have settled
- Writes:
  - global `problems`: the test's list, each problem after the label

Known quirks:

- **comment-mismatch, open** (`a11y-spec-header-last-test`, found Site tour phase 2 (docs close-out)): The comment at the top of `07-accessibility.spec.js` says "The last test is the Site tour's card and panel", but the last test is now the one for the tours of faculty, partners and alumni (axe and the outline's contrast).

  The header has no named unit, so the note sits on `axe`, the first function the Site tour tests name.

  Evidence: the file's first comment; the test "the Site tours for faculty, partners and alumni: axe, and the highlight's outline is 3:1 against its background" comes after "the Site tour's card and panel meet WCAG 2.2 AA, by keyboard, in both themes".

## `stop`

- Id: `tests/e2e/specs/07-accessibility.spec.js#stop`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/07-accessibilityspec/#fn-stop` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/07-accessibility.spec.mdx`)

Checks the panel is showing stop n with its heading, focus on the heading, one outline and the panel settled.

- Runs when:
  - test `tests/e2e/specs/07-accessibility.spec.js`: the Site tour test, stops 1 and 2
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#ci-tour-n, #ci-tour-h, .ci-tour-on, #ci-tour`: the count, the heading with focus, one outline, not `is-moving`

## `dur`

- Id: `tests/e2e/specs/07-accessibility.spec.js#dur`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/07-accessibilityspec/#fn-dur` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/07-accessibility.spec.mdx`)

Reads how long the panel's buttons row takes to fade, in seconds.

- Runs when:
  - test `tests/e2e/specs/07-accessibility.spec.js`: the Site tour test's reduced motion check
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#ci-tour .ci-tour-acts`: its computed `transition-duration`

## `axe~2`

- Id: `tests/e2e/specs/07-accessibility.spec.js#axe~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/07-accessibilityspec/#fn-axe~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/07-accessibility.spec.mdx`)

The fourth test's own copy of `axe`: runs axe-core on the page once it has settled, and adds each problem to that test's `problems` under a label.

- Runs when:
  - test `tests/e2e/specs/07-accessibility.spec.js`: the tours for faculty, partners and alumni test: the Employer Partner's offer card, and the Community and Alumni page stops with the panel, in each theme
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `the whole page`: axe-core's `TOUR_AXE` rules, once scrolling and animations with an end have settled
- Writes:
  - global `problems`: that test's list, each problem after the label

## `outlineRatio`

- Id: `tests/e2e/specs/07-accessibility.spec.js#outlineRatio`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/07-accessibilityspec/#fn-outlineRatio` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/07-accessibility.spec.mdx`)

Measures, in the page, the contrast between the tour's outline and the color right outside it (or right inside, when the outline is drawn inside the target), as WCAG's ratio.

- Runs when:
  - test `tests/e2e/specs/07-accessibility.spec.js`: every stop of the four tours, in each theme
- Calls:
  - `tests/e2e/specs/07-accessibility.spec.js#outlineRatio.rgba`
  - `tests/e2e/specs/07-accessibility.spec.js#outlineRatio.over`
  - `tests/e2e/specs/07-accessibility.spec.js#outlineRatio.lum`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.ci-tour-on`: its computed `outline-color`, `is-inset`, and the background colors and images of it or its parent and their ancestors up to the first solid one
- Assumes:
  - With no solid background up to the root, the page is white, or `rgb(14,23,40)` when the body's `color-scheme` is `dark`.

## `outlineRatio.rgba`

- Id: `tests/e2e/specs/07-accessibility.spec.js#outlineRatio.rgba`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/07-accessibilityspec/#fn-outlineRatio-rgba` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/07-accessibility.spec.mdx`)

Turns a computed CSS color like `rgba(0, 0, 0, 0.5)` into its red, green, blue and alpha numbers.

- Called by:
  - `tests/e2e/specs/07-accessibility.spec.js#outlineRatio`
- Assumes:
  - The text is a computed `rgb(…)` or `rgba(…)` color.

## `outlineRatio.over`

- Id: `tests/e2e/specs/07-accessibility.spec.js#outlineRatio.over`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/07-accessibilityspec/#fn-outlineRatio-over` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/07-accessibility.spec.mdx`)

Lays a see-through color over another and hands back the solid color you would see.

- Called by:
  - `tests/e2e/specs/07-accessibility.spec.js#outlineRatio`
- Facts: checked, nothing to record.

## `outlineRatio.lum`

- Id: `tests/e2e/specs/07-accessibility.spec.js#outlineRatio.lum`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/07-accessibilityspec/#fn-outlineRatio-lum` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/07-accessibility.spec.mdx`)

How light a color is, as WCAG's relative luminance, from 0 for black to 1 for white.

- Called by:
  - `tests/e2e/specs/07-accessibility.spec.js#outlineRatio`
- Facts: checked, nothing to record.
