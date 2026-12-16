# tests/e2e/fixtures/trends/skills-dashboard.json

The job board feed's Skills report of 15 December 2026, kept for the end-to-end tests. The test site answers the plugin's request for the feed's reports/skills-dashboard.json with this file, so Jobs › Trends › Skills always shows the same figures.

Jobs › Trends shows figures from three report files that the job board feed's repository publishes beside its postings, under `reports/`. The plugin downloads them from GitHub. A test can't depend on that: the feed rebuilds them with each run, and the test site may not reach the internet.

Page: `/codebase/checking-and-shipping/tests/e2e/fixtures/trends/skills-dashboard/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/fixtures/trends/skills-dashboard.mdx`)

Documented: 0. With facts: 0.
