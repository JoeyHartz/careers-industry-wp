# tests/e2e/specs/17-scripts.spec.js

The end-to-end tests of which script files each page loads. Every page loads the site script and only the section files it shows, never misses one, the guides' file loads only where a guide or the student grid is, and the editor has every section.

The site's JavaScript is split into files. `site.js` runs on every page, and each page's sections are drawn by a file of their own in `assets/js/sections/`, like `credit.js` or `expo-live.js`. The resume and portfolio guides, and the placeholder art they and the student portfolio grid draw, are in `guides.js`, a large file. A page should load only the files it needs, so it opens quickly, and never miss one, or a section would be missing. This file holds four end-to-end tests that check both.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/17-scriptsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/17-scripts.spec.mdx`)

Documented: 0. With facts: 0.
