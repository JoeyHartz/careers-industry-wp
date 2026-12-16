# tests/e2e/fixtures/trends/timing.json

The job board feed's Timing report of 15 December 2026, kept for the end-to-end tests. The test site answers the plugin's request for the feed's reports/timing.json with this file, so Jobs › Trends › Timing always shows the same figures.

Jobs › Trends shows figures from three report files that the job board feed's repository publishes beside its postings, under `reports/`. This file is the feed's own `reports/timing.json` as it was on 15 December 2026, copied in unchanged, so the test site can answer the plugin's download itself. It is a fixture: the same on every run, and the real file of that day, so the figures the tests expect are the ones the feed's public Timing page showed then.

Page: `/codebase/checking-and-shipping/tests/e2e/fixtures/trends/timing/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/fixtures/trends/timing.mdx`)

Documented: 0. With facts: 0.
