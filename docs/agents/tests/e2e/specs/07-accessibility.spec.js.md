# tests/e2e/specs/07-accessibility.spec.js

The accessibility spec. Sixteen of the site's main pages are checked against the WCAG 2 A and AA rules with axe-core, in the light theme and in the dark one, after each page has drawn itself and run its scroll effects; and the Site tour's card and panel are checked against WCAG 2.2 AA and by keyboard.

Some visitors use a screen reader, a keyboard instead of a mouse, or need strong contrast to read text. WCAG, the Web Content Accessibility Guidelines, is the published list of rules that keep a page usable for them, in levels A, AA and AAA. axe-core is a library that checks a page against those rules; it is the engine behind the accessibility score in Lighthouse, Chrome's page checker.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/07-accessibilityspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/07-accessibility.spec.mdx`)

Documented: 3. With facts: 3.

## `axe`

- Id: `tests/e2e/specs/07-accessibility.spec.js#axe`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/07-accessibilityspec/#fn-axe` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/07-accessibility.spec.mdx`)

Runs axe-core on the page as it is now, once it has stopped scrolling and fading, and adds each problem it finds to `problems` under a label.

- Runs when:
  - test `tests/e2e/specs/07-accessibility.spec.js`: the Site tour test: the offer card, stops 1 and 2, and stop 2 as the phone's sheet, in each theme
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `the whole page`: axe-core's `TOUR_AXE` rules, once scrolling and animations with an end have settled
- Writes:
  - global `problems`: the test's list, each problem after the label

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
