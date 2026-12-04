# tests/e2e/parity/parity.config.js

Playwright's settings for the visual parity check, a separate run that screenshots the site's pages and compares them with a saved baseline. Not part of the regular end-to-end suite.

Some changes should change nothing you can see: tidying the CSS, moving code between files, a new version of a tool. The visual parity check tests that. You take screenshots of the site's pages before the change, the baseline, and again after, and Playwright compares them pixel by pixel.

Page: `/codebase/checking-and-shipping/tests/e2e/parity/parityconfig/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/parity/parity.config.mdx`)

Documented: 0. With facts: 0.
