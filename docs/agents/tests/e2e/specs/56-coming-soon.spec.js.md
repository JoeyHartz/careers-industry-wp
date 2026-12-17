# tests/e2e/specs/56-coming-soon.spec.js

The end-to-end tests of Coming Soon mode. The coming-soon page in place of the site, the pages that stay open, where sign-in lands, an account waiting for approval, private links on their own pages, email links, WCAG 2 AA in light and dark mode, and the data gate on the REST API, feeds, embeds, the sitemap and oEmbed.

This file holds the end-to-end tests of Coming Soon mode, added on 16 December 2026: the page gate (the first nine tests) and the data gate (a `data gate` group of fourteen more). While the mode is on, only Approved accounts, Administrators and Editors use the site, and everyone else gets the coming-soon page. The tests turn the mode on through a helper route and check what each kind of person gets on each kind of page. The file's first comment says so.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soonspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soon.spec.mdx`)

Documented: 10. With facts: 10.

## `soon`

- Id: `tests/e2e/specs/56-coming-soon.spec.js#soon`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soonspec/#fn-soon` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soon.spec.mdx`)

Turns Coming Soon mode on or off on the test site, and checks the site says it did.

- Runs when:
  - test `tests/e2e/specs/56-coming-soon.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/soon`: `{ on: 1 }` or `{ on: 0 }`; the answer must be `{ soon }` with the same value
- Assumes:
  - The test site's helper plugin is loaded, so the route exists.

## `withQuery`

- Id: `tests/e2e/specs/56-coming-soon.spec.js#withQuery`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soonspec/#fn-withQuery` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soon.spec.mdx`)

Adds query values to an address.

- Runs when:
  - test `tests/e2e/specs/56-coming-soon.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `isSoonResponse`

- Id: `tests/e2e/specs/56-coming-soon.spec.js#isSoonResponse`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soonspec/#fn-isSoonResponse` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soon.spec.mdx`)

Checks that an answer from the site is the coming-soon page: its status, its headers and its heading, with no script and no site data.

- Runs when:
  - test `tests/e2e/specs/56-coming-soon.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `the answer's status, headers and body`

## `isRefused`

- Id: `tests/e2e/specs/56-coming-soon.spec.js#isRefused`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soonspec/#fn-isRefused` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soon.spec.mdx`)

Checks that an answer from the REST API is the data gate's refusal: 401, no cache, the gate's error and nothing of the test Event.

- Runs when:
  - test `tests/e2e/specs/56-coming-soon.spec.js`: the `data gate` tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `the answer's status, headers and body`

## `isSoonPage`

- Id: `tests/e2e/specs/56-coming-soon.spec.js#isSoonPage`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soonspec/#fn-isSoonPage` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soon.spec.mdx`)

Checks that the page open in the browser is the coming-soon page.

- Runs when:
  - test `tests/e2e/specs/56-coming-soon.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `h1, meta[name=robots], script`
  - global `window.CI`: must be undefined

## `ciKeys`

- Id: `tests/e2e/specs/56-coming-soon.spec.js#ciKeys`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soonspec/#fn-ciKeys` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soon.spec.mdx`)

Lists the keys of the open page's `window.CI`.

- Runs when:
  - test `tests/e2e/specs/56-coming-soon.spec.js`
- Called by:
  - `tests/e2e/specs/56-coming-soon.spec.js#noSiteData`
- Reads:
  - global `window.CI`: its keys

## `noSiteData`

- Id: `tests/e2e/specs/56-coming-soon.spec.js#noSiteData`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soonspec/#fn-noSiteData` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soon.spec.mdx`)

Checks that the open page's `window.CI` carries none of the site's data.

- Runs when:
  - test `tests/e2e/specs/56-coming-soon.spec.js`
- Calls:
  - `tests/e2e/specs/56-coming-soon.spec.js#ciKeys`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `window.CI`: none of `SITE_DATA`'s keys may be there

## `signinTo`

- Id: `tests/e2e/specs/56-coming-soon.spec.js#signinTo`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soonspec/#fn-signinTo` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soon.spec.mdx`)

Reads the `to=` from the coming-soon page's Sign in button.

- Runs when:
  - test `tests/e2e/specs/56-coming-soon.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.cs-card a.btn.solid`: the Sign in link's `href`

## `sendLoginForm`

- Id: `tests/e2e/specs/56-coming-soon.spec.js#sendLoginForm`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soonspec/#fn-sendLoginForm` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soon.spec.mdx`)

Fills in WordPress's own sign-in form and sends it, keeping the `redirect_to` the page already has.

- Runs when:
  - test `tests/e2e/specs/56-coming-soon.spec.js`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#user_login, #user_pass, #login_error`
- Writes:
  - dom `#user_login, #user_pass`
- Assumes:
  - The page is already on `wp-login.php`, with the `redirect_to` the test wants kept.

## `esc`

- Id: `tests/e2e/specs/56-coming-soon.spec.js#esc`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soonspec/#fn-esc` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/56-coming-soon.spec.mdx`)

Writes `&` the way HTML does, as `&amp;`.

- Runs when:
  - test `tests/e2e/specs/56-coming-soon.spec.js`: inside the signed-out test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
