# careers-industry/assets/js/analytics.js

Loads PostHog on front-end pages while a Project API key is set. It identifies a signed-in account by its Analytics ID and role only, cuts query strings and most hashes from every URL before an event leaves, masks every input in replay, and pauses recording and autocapture while another person's Personal Data is on the screen.

PostHog is the analytics service the site can send pageviews, clicks (autocapture) and session replays to, once staff set a Project API key in Settings › Analytics. This file is the only place the site talks to PostHog from the browser. The server sends PostHog a few named events of its own, such as `inquiry_sent`; those come from `analytics.php`, not from here. It loads PostHog's library, tells it who the visitor is in the only words PostHog may know (an Analytics ID and a role), and cleans every event before it leaves.

Page: `/codebase/careers-industry/assets/js/analytics/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/analytics.mdx`)

Documented: 7. With facts: 7.

## `cleanUrl`

- Id: `careers-industry/assets/js/analytics.js#cleanUrl`
- Page: `/codebase/careers-industry/assets/js/analytics/#fn-cleanUrl` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/analytics.mdx`)

Gives back a URL with every query parameter cut except `utm_*`, and its `#…` part cut unless it is a plain tab name.

- Runs when:
  - call `careers-industry/assets/js/analytics.js`: from `cleanProps` and `clean`, for each URL of an event
- Called by:
  - `careers-industry/assets/js/analytics.js#clean`
  - `careers-industry/assets/js/analytics.js#cleanProps`
- Reads:
  - global `KEEP_HASH`: `/^#[a-z-]+$/`: the hashes kept
- Assumes:
  - PURE. Keeps only query parameters whose name starts `utm_`, as written (an encoded name is not decoded).
  - A hash with a digit, an upper-case letter or anything but letters and hyphens is cut: `#app-12` holds an application's ID.

## `cleanProps`

- Id: `careers-industry/assets/js/analytics.js#cleanProps`
- Page: `/codebase/careers-industry/assets/js/analytics/#fn-cleanProps` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/analytics.mdx`)

Cleans, in place, every URL property of one object of event or person properties.

- Calls:
  - `careers-industry/assets/js/analytics.js#cleanUrl`
- Called by:
  - `careers-industry/assets/js/analytics.js#clean`
- Reads:
  - global `URL_KEY`: property names ending `url`, `referrer` or `pathname`, in any case
- Writes:
  - other `the properties object it is given`: each URL property cleaned in place

## `clean`

- Id: `careers-industry/assets/js/analytics.js#clean`
- Page: `/codebase/careers-industry/assets/js/analytics/#fn-clean` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/analytics.mdx`)

PostHog's `before_send`: the event with every URL cleaned, or `null`, which drops it, for an autocapture event while the page is paused.

- Runs when:
  - js-event `PostHog's before_send`: the library calls it for every event before sending it
  - test `tests/e2e/specs/50-analytics.spec.js`: `Loading`: the URL examples, `$elements_chain` (with an escaped quote), a Meta snapshot, and `$autocapture` dropped while paused
- Calls:
  - `careers-industry/assets/js/analytics.js#cleanProps`
  - `careers-industry/assets/js/analytics.js#cleanUrl`
- Called by:
  - `tests/e2e/specs/50-analytics.spec.js#cleanAuto`
- Reads:
  - global `paused`: set by `checkPrivate`
  - global `CUT`: the four URL properties emptied when cleaning fails
- Writes:
  - other `the event it is given`: URLs in `properties`, `$set`, `$set_once`, `$elements_chain`, `$elements` and a `$snapshot` event's Meta snapshot `data.href` cleaned in place
- Assumes:
  - Never throws: on any error it sets `$current_url`, `$referrer`, `$initial_referrer` and `$pathname` to `''` and hands the event back.
  - Handing back `null` drops the event: only `$autocapture` while paused.
  - Of replay's snapshot data only the Meta snapshot's `data.href` is cleaned, and only when `$snapshot_data` is a list (not compressed); the rest is held back by `maskAllInputs` and the pause.

## `A.paused`

- Id: `careers-industry/assets/js/analytics.js#A.paused`
- Page: `/codebase/careers-industry/assets/js/analytics/#fn-A-paused` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/analytics.mdx`)

Says whether recording and autocapture are paused because a `data-ci-private` element is on the page.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: as `window.CIAnalytics.paused()`
- Called by:
  - `tests/e2e/specs/50-analytics.spec.js#paused`
- Reads:
  - global `paused`

## `checkPrivate`

- Id: `careers-industry/assets/js/analytics.js#checkPrivate`
- Page: `/codebase/careers-industry/assets/js/analytics/#fn-checkPrivate` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/analytics.mdx`)

Stops replay when a `data-ci-private` element appears on the page, and starts it again when the last one goes.

- Runs when:
  - js-event `MutationObserver on document.body`: any element added or removed, or a `data-ci-private` attribute changed
- Called by:
  - `careers-industry/assets/js/analytics.js#loaded`
- Reads:
  - dom `[data-ci-private]`: whether any is on the page
- Writes:
  - global `paused`
- Sends:
  - other `posthog.stopSessionRecording / posthog.startSessionRecording`: on entering and leaving a private screen
- Assumes:
  - A new screen that shows another person's Personal Data adds `data-ci-private` and `ph-no-capture` to its outer element; nothing else pauses recording.

## `loaded`

- Id: `careers-industry/assets/js/analytics.js#loaded`
- Page: `/codebase/careers-industry/assets/js/analytics/#fn-loaded` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/analytics.mdx`)

Runs once PostHog's real library is ready: identifies the account by its Analytics ID and role (resetting first a browser identified as a different ID), or resets a browser that is signed out now, and starts watching for private screens.

- Runs when:
  - js-event `PostHog's loaded`: the library calls it once `init` has run
- Calls:
  - `careers-industry/assets/js/analytics.js#checkPrivate`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `window.CIAnalytics`: `id` and `role`
  - cookie `PostHog's cookie`: `$user_state`, through `get_property`
  - cookie `PostHog's cookie`: the distinct ID, through `get_distinct_id`, compared with the account's Analytics ID
- Sends:
  - other `posthog.identify( id, { role } )`: signed in
  - other `posthog.reset()`: signed out in a browser PostHog still knows as identified
- Assumes:
  - `identify` gets the Analytics ID and the role only.

## `ph.init`

- Id: `careers-industry/assets/js/analytics.js#ph.init`
- Page: `/codebase/careers-industry/assets/js/analytics/#fn-ph-init` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/analytics.mdx`)

The `init` of PostHog's standard stub: it asks for the real library and turns `window.posthog` into a queue of calls that the library replays when it arrives.

- Runs when:
  - file-load `careers-industry/assets/js/analytics.js`: once, as `window.posthog.init( key, settings )`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `window.CIAnalytics`: `assets`, PostHog's US assets address
- Writes:
  - global `window.posthog`: the stub: a queue of calls, `_i` and `people`
  - dom `script[src$="/static/array.js"]`: added before the first script
- Sends:
  - http `https://us-assets.i.posthog.com/static/array.js`: PostHog's library
- Assumes:
  - A copy of PostHog's standard snippet for the default instance only; the real library replays the queue and `people` and runs the `init` in `_i`.
