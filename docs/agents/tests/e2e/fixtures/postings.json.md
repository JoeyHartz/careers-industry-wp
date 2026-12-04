# tests/e2e/fixtures/postings.json

A made-up job feed for the end-to-end tests. The test site answers the Job Board's request for its feed with this file, so the tests never reach the internet and always see the same postings.

On the live site, the Jobs & Internships page lists postings from a feed: a JSON file in another GitHub repository, which `cic_jobs_fetch` in the plugin downloads. A test can't depend on that. The feed changes every weekday, and the test site may not reach the internet.

Page: `/codebase/checking-and-shipping/tests/e2e/fixtures/postings/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/fixtures/postings.mdx`)

Documented: 0. With facts: 0.
