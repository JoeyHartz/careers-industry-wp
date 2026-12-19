# tests/e2e/specs/50-analytics.spec.js

The end-to-end tests of analytics. The Settings › Analytics tab turns PostHog on with a project API key, refuses a wrong one and turns it off with an empty one. With no key nothing loads PostHog; with one, a signed-out visitor gets PostHog with its settings and no identify, a student is identified by Analytics ID and role only, an Administrator loads nothing on the site or in wp-admin, or while acting as a student, a browser that was identified is reset (and one identified as someone else is reset before the student is identified, one already identified as that student is not), the cleaner cuts query strings and hashes, a hash change is a pageview, and a private screen pauses recording. A student signing up for an Event, booking a Review Session (at an Expo or not) or registering as an Expo Attendee each send one named event from the server, and a staff walk-in or a staff-added Attendee send none. A signed-out inquiry sends inquiry_sent from the server only with PostHog's cookie, carrying nothing about the sender, and is sent again after PostHog was down; emptying the key drops a waiting event. An Erasure or an Account Deletion asks PostHog's delete endpoint, with the personal API key, to delete the account's Analytics ID with its events and recordings, drops its waiting events and gives the account a new ID; a failed deletion is kept and sent on the next run, one without the personal key waits for it, and an account with no Analytics ID sends nothing; with the personal API key and a Project ID the tab says Erasure deletes from PostHog, or, with the key empty, that Erasure waits while analytics is off. No request ever reaches PostHog.

This file holds the end-to-end tests of analytics: the Settings › Analytics tab where staff set PostHog's Project API key, and who gets PostHog loaded in their browser once a key is set. It also tests the named events the server sends PostHog itself, and the deletions an Erasure or an Account Deletion asks PostHog for. It has twenty-nine tests: one of the tab, eight under `Loading`, three under `Private screens`, eleven under `Server events`, five under `Erasure and Account Deletion` and one under `Analytics tab, Erasure ready`.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Documented: 26. With facts: 24.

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

## `declined`

- Id: `tests/e2e/specs/50-analytics.spec.js#declined`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-declined` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

A Site tour record for a role's tour that was offered and turned down, so Overview draws no offer card and sends nothing.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: the file's `beforeAll`, for each account in `TOURED`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `setKey`

- Id: `tests/e2e/specs/50-analytics.spec.js#setKey`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-setKey` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Sets the Project API key through the tab as `admin`, in a browser context of its own, so the test's own page keeps its sign-in.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `beforeAll` and `afterAll` of the tests with a key (with Project ID `42` for `Erasure and Account Deletion`)
- Calls:
  - `tests/e2e/specs/50-analytics.spec.js#save`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - option `cic_analytics`: through the tab: `phc_e2etest` (and a Project ID when given), then empty
- Assumes:
  - The key always ends empty, so no other spec loads PostHog. Each call saves the Project ID too: empty unless given.

## `fakePostHog`

- Id: `tests/e2e/specs/50-analytics.spec.js#fakePostHog`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-fakePostHog` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Catches every request to a `posthog.com` address in the test's browser context: the assets address gets the fake library, anything else is counted and stopped.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: each `Loading` test, before the page opens, and the Students tab test's second page
- Called by:
  - `tests/e2e/specs/50-analytics.spec.js#who`
- Assumes:
  - No request ever reaches a real `posthog.com` address: the library is `FAKE`, and anything else is stopped and counted.

## `calls`

- Id: `tests/e2e/specs/50-analytics.spec.js#calls`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-calls` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Waits for the fake library's `init`, then hands back every call it recorded.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: the `Loading` tests with a key and the `Private screens` tests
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

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: the `Private screens` tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `window.__ph`: `stopSessionRecording` calls

## `starts`

- Id: `tests/e2e/specs/50-analytics.spec.js#starts`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-starts` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

How many times the fake library was told to start recording again.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: the Students tab test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `window.__ph`: `startSessionRecording` calls

## `paused`

- Id: `tests/e2e/specs/50-analytics.spec.js#paused`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-paused` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Whether `CIAnalytics.paused()` is true in the page.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: the `Private screens` tests, polled
- Calls:
  - `careers-industry/assets/js/analytics.js#A.paused`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cleanAuto`

- Id: `tests/e2e/specs/50-analytics.spec.js#cleanAuto`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-cleanAuto` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

What the cleaner does with an autocapture event now.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: the `Private screens` tests
- Calls:
  - `careers-industry/assets/js/analytics.js#clean`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - `null` while the page is paused, the event otherwise.

## `who`

- Id: `tests/e2e/specs/50-analytics.spec.js#who`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-who` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Signs a fixture person in, in a browser context of their own, with the fake library already routed.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: every `Private screens` test
- Calls:
  - `tests/e2e/specs/50-analytics.spec.js#fakePostHog`
  - `tests/e2e/helpers.js#login`
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The fake library is routed before the sign-in, whose landing page would load the real one.

## `rest`

- Id: `tests/e2e/specs/50-analytics.spec.js#rest`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-rest` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

A ci/v1 request as one of those people.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: the `Private screens` tests, to set up and clean up
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `/wp-json/ci/v1/<path>`: or `/wp-json<path>` with `wp`, with the person's nonce header

## `visitor`

- Id: `tests/e2e/specs/50-analytics.spec.js#visitor`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-visitor` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Opens a signed-out browser context, with PostHog's cookie holding a made-up anonymous ID when one is given.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: every `Server events` test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - cookie `ph_phc_e2etest_posthog`: only with `anon`: URL-encoded JSON `{ distinct_id: anon }`, for `baseURL`
- Assumes:
  - The test closes the context it hands back.

## `inquire`

- Id: `tests/e2e/specs/50-analytics.spec.js#inquire`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-inquire` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Sends an inquiry from a context, as the Start an Inquiry form does, and expects 201.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: every `Server events` test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/inquiry`: through the context's own request, so its cookies go with it
- Assumes:
  - Expects 201; the rate limits were cleared before the test (`DELETE /ci-e2e/v1/limits`).

## `requests`

- Id: `tests/e2e/specs/50-analytics.spec.js#requests`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-requests` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Reads every PostHog request the test site kept since the last clear, failed ones too, without running the flush.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `Server events`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/posthog`
- Assumes:
  - Doesn't run the flush, and keeps requests with `ok` false.

## `member`

- Id: `tests/e2e/specs/50-analytics.spec.js#member`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-member` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Signs a fixture account in, in a browser context of its own, and hands back what a test needs to act as them and to recognise their events: the REST headers, their Analytics ID and what must never reach PostHog.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `Server events`: Event sign-ups, Review Sessions and Expo sign-ups, and `offerTwo`
- Calls:
  - `tests/e2e/helpers.js#login`
  - `tests/e2e/helpers.js#restNonce`
- Called by:
  - `tests/e2e/specs/50-analytics.spec.js#offerTwo`
- Sends:
  - http `GET /wp-json/wp/v2/users/me?context=edit`: the person's email, names and user ID, so tests can check none reaches PostHog
  - http `GET /account/`: to read `window.CIAnalytics.id`
- Assumes:
  - Analytics is on (the key is saved), so the account page prints `window.CIAnalytics` with the person's Analytics ID.

## `post`

- Id: `tests/e2e/specs/50-analytics.spec.js#post`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-post` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Posts to a `ci/v1` route as a person from `member`, with their REST nonce.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `Server events`
- Called by:
  - `tests/e2e/specs/50-analytics.spec.js#cancelOpen`
  - `tests/e2e/specs/50-analytics.spec.js#offerTwo`
- Sends:
  - http `POST /wp-json/ci/v1/<path>`: through the person's own request, with their REST nonce

## `expectNoPerson`

- Id: `tests/e2e/specs/50-analytics.spec.js#expectNoPerson`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-expectNoPerson` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Expects that none of the events holds a person's email address, name or WordPress user ID.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `Server events`: Event sign-ups, Review Sessions and Expo sign-ups
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Checks the email address and names as text, and the user ID only against whole values, so a date doesn't match it.

## `offerTwo`

- Id: `tests/e2e/specs/50-analytics.spec.js#offerTwo`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-offerTwo` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Makes the Reviewer account an approved Reviewer at a Review Event with two times offered, and hands back her sign-up and the two times.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `Server events`: the two Review Session tests
- Calls:
  - `tests/e2e/specs/50-analytics.spec.js#member`
  - `tests/e2e/specs/50-analytics.spec.js#post`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/reviews/<id>/reviewers`: the Reviewer signs up
  - http `POST /wp-json/ci-e2e/v1/rev-approve/<rid>`: approves her
  - http `PATCH /wp-json/ci/v1/reviews/reviewer/<rid>`: offers the first two times
- Assumes:
  - The Review Event offers at least two times; the Reviewer fixture is `reviewer`.

## `cancelOpen`

- Id: `tests/e2e/specs/50-analytics.spec.js#cancelOpen`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-cancelOpen` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Cancels each of the `student` account's advising requests that can still change, from inside the advising request test.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `Server events`, the advising request test, at its start and in its `finally`
- Calls:
  - `tests/e2e/specs/50-analytics.spec.js#post`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/me`: as `student`, with her REST nonce
  - http `POST /wp-json/ci/v1/me/advising/cancel`: once for each advising request with `canChange`

## `privacy`

- Id: `tests/e2e/specs/50-analytics.spec.js#privacy`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-privacy` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Runs one of the test site's `privacy/run` actions for an address and hands back its answer, failing the test on an error answer.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `Erasure and Account Deletion`
- Called by:
  - `tests/e2e/specs/50-analytics.spec.js#student`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/privacy/run`: `?what=<aid|queue|erase|delete|state>&email=`
- Assumes:
  - A failed answer fails the test, showing its text.

## `kept`

- Id: `tests/e2e/specs/50-analytics.spec.js#kept`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-kept` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Reads every PostHog request the test site kept since the last clear, events and deletions, failed ones too, without running a task.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `Erasure and Account Deletion`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/posthog`
- Assumes:
  - Runs no task first, and keeps failed requests.

## `student`

- Id: `tests/e2e/specs/50-analytics.spec.js#student`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-student` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Makes a throwaway student, and gives it an Analytics ID unless asked not to.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `Erasure and Account Deletion`, at the start of each test
- Calls:
  - `tests/e2e/specs/50-analytics.spec.js#privacy`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/privacy/setup`
- Assumes:
  - Each student's address goes into `people`, deleted after the group.
  - With `bare`, no Analytics ID is made.

## `delBody`

- Id: `tests/e2e/specs/50-analytics.spec.js#delBody`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-delBody` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

The body PostHog's delete endpoint should get for one Analytics ID.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `Erasure and Account Deletion`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The shape `cic_analytics_erase_request()` builds: one distinct ID, events and recordings deleted too.

## `due`

- Id: `tests/e2e/specs/50-analytics.spec.js#due`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-due` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Makes every pending PostHog deletion due now, so the next run sends a second pass, or a failed one's next try, without waiting a day or five minutes.

- Facts: none recorded yet.

## `count`

- Id: `tests/e2e/specs/50-analytics.spec.js#count`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/50-analyticsspec/#fn-count` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/50-analytics.spec.mdx`)

Counts how many times one action is in a list of activity log actions.

- Facts: none recorded yet.
