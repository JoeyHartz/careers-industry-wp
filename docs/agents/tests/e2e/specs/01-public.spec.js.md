# tests/e2e/specs/01-public.spec.js

The first end-to-end spec. The job feed, the Events list and the advising times answer; every public page loads and draws real content with no script errors; and the guide script loads only where a guide is shown.

This file holds three end-to-end tests about what any visitor sees. They check the public data the pages are drawn from, then open every page the site has, then check that the heavy guide script stays off the pages that don't need it.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/01-publicspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/01-public.spec.mdx`)

Documented: 1. With facts: 1.

## `scripts`

- Id: `tests/e2e/specs/01-public.spec.js#scripts`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/01-publicspec/#fn-scripts` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/01-public.spec.mdx`)

Lists the addresses of every script the open page loaded from a file, as one line of text.

- Runs when:
  - test `tests/e2e/specs/01-public.spec.js`: the test "the guides load only where a guide is shown", on `/resume/` and `/jobs/`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `document.scripts`: each `<script>` element's `src`, in the test's `page`
- Assumes:
  - The test's `page` has finished loading the page it opened; scripts written into the page have no `src` and are left out.
