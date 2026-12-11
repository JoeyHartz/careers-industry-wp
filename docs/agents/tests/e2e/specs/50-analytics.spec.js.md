# tests/e2e/specs/50-analytics.spec.js

The end-to-end tests of analytics. The Settings › Analytics tab turns PostHog on with a project API key, refuses a wrong one and turns it off with an empty one. With no key nothing loads PostHog; with one, a signed-out visitor gets PostHog with its settings and no identify, a student is identified by Analytics ID and role only, an Administrator loads nothing on the site or in wp-admin, a browser that was identified is reset, the cleaner cuts query strings and hashes, a hash change is a pageview, and a private screen pauses recording. No request ever reaches PostHog.

This file holds the end-to-end tests of analytics: the Settings › Analytics tab where staff set PostHog's Project API key, and who gets PostHog loaded in their browser once a key is set. It has ten tests: one of the tab, six under `Loading`, and three under `Private screens`.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Documented: 11. With facts: 5.

## `save`

- Id: `tests/e2e/specs/50-analytics.spec.js#save`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-save` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Fills the Analytics tab's two fields and presses Save analytics settings.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: the tab's test, and `setKey`
- Called by:
  - `tests/e2e/specs/50-analytics.spec.js#setKey`
- Sends:
  - http `POST /wp-admin/options.php`: the Analytics tab's form

## `setKey`

- Id: `tests/e2e/specs/50-analytics.spec.js#setKey`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-setKey` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Sets the Project API key through the tab as `admin`, in a browser context of its own, so the test's own page keeps its sign-in.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `beforeAll` and `afterAll` of the tests with a key
- Calls:
  - `tests/e2e/specs/50-analytics.spec.js#save`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - option `cic_analytics`: through the tab: `phc_e2etest`, then empty
- Assumes:
  - The key always ends empty, so no other spec loads PostHog.

## `fakePostHog`

- Id: `tests/e2e/specs/50-analytics.spec.js#fakePostHog`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-fakePostHog` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Catches every request to a `posthog.com` address in the test's browser context: the assets address gets the fake library, anything else is counted and stopped.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: each `Loading` test, before the page opens
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - No request ever reaches a real `posthog.com` address: the library is `FAKE`, and anything else is stopped and counted.

## `calls`

- Id: `tests/e2e/specs/50-analytics.spec.js#calls`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-calls` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Waits for the fake library's `init`, then hands back every call it recorded.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: the `Loading` tests with a key
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `window.__ph`: the fake library's record of calls

## `named`

- Id: `tests/e2e/specs/50-analytics.spec.js#named`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-named` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

The recorded calls with one name.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: the `Loading` tests with a key
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE.

## `stops`

- Id: `tests/e2e/specs/50-analytics.spec.js#stops`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-stops` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

How many times the fake library was told to stop recording.

- Facts: none recorded yet.

## `starts`

- Id: `tests/e2e/specs/50-analytics.spec.js#starts`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-starts` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

How many times the fake library was told to start recording again.

- Facts: none recorded yet.

## `paused`

- Id: `tests/e2e/specs/50-analytics.spec.js#paused`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-paused` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Whether `CIAnalytics.paused()` is true in the page.

- Facts: none recorded yet.

## `cleanAuto`

- Id: `tests/e2e/specs/50-analytics.spec.js#cleanAuto`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-cleanAuto` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

What the cleaner does with an autocapture event now.

- Facts: none recorded yet.

## `who`

- Id: `tests/e2e/specs/50-analytics.spec.js#who`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-who` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Signs a fixture person in, in a browser context of their own, with the fake library already routed.

- Facts: none recorded yet.

## `rest`

- Id: `tests/e2e/specs/50-analytics.spec.js#rest`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-rest` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

A ci/v1 request as one of those people.

- Facts: none recorded yet.
