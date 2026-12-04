# tests/e2e/specs/32-partner-orgs.spec.js

The fourth part of 32-partner-orgs.spec.js. Pressing Enter in a note never approves a request to be Listed, a Member who leaves takes their request with them, and a request for an organization that isn't published can't be approved until it is.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/deciding-requests/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/deciding-requests.mdx`)

Documented: 18. With facts: 18.

## `newContext`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#newContext`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/details-and-listing/#fn-newContext` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/details-and-listing.mdx`)

Opens a new, separate browser window, a "context" with cookies of its own, and remembers it so the file can close it at the end.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: through `signedIn`, and directly where a test needs a signed-out visitor
- Called by:
  - `tests/e2e/specs/32-partner-orgs.spec.js#signedIn`
- Writes:
  - global `contexts`: each new browser context, closed by the file's `test.afterAll`

## `signedIn`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#signedIn`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/details-and-listing/#fn-signedIn` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/details-and-listing.mdx`)

Opens a tab in a new window and signs one test person in there, so staff and a Member can act side by side in one test.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: every test that acts as staff or a Member, and through `staffList` and `staffSet`
- Calls:
  - `tests/e2e/specs/32-partner-orgs.spec.js#newContext`
  - `tests/e2e/helpers.js#login`
- Called by:
  - `tests/e2e/specs/32-partner-orgs.spec.js#staffList`
  - `tests/e2e/specs/32-partner-orgs.spec.js#staffSet`

## `api`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#api`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/details-and-listing/#fn-api` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/details-and-listing.mdx`)

Sends one request to the plugin's REST API as the person signed in on a tab, and hands back the status code and the answer.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: the tests that call the plugin's `ci/v1` routes: `me`, `me/org`, `me/org/logo` (to remove a logo), `me/org/listing`, `me/admin`, `me/profile`, `me/public` and `expo/registration`
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the route's status and JSON body`
- Sends:
  - http `<method> /wp-json/ci/v1/<path>`: with the `X-WP-Nonce` header, and `body` as the data when given

## `postLogo`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#postLogo`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/details-and-listing/#fn-postLogo` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/details-and-listing.mdx`)

Uploads a file to `me/org/logo` as the person signed in on a tab, the way a file chooser on a form would send it.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: "a Member edits their organization's details and logo", "a removed Member gets 403" and "a .txt logo is refused"
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the route's status and JSON body`
- Sends:
  - http `POST /wp-json/ci/v1/me/org/logo`: a multipart upload in the field `logo`

## `openOrg`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#openOrg`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/details-and-listing/#fn-openOrg` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/details-and-listing.mdx`)

Opens the account page's Organization tab, freshly loaded from the server.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: the Member tests that use the account page's Organization tab
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /account/`: a visit to `/account/#org`, then a reload

## `staffList`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#staffList`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/details-and-listing/#fn-staffList` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/details-and-listing.mdx`)

Signs staff in, ticks Listed on an organization's edit screen and saves it.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: "ticking Listed on the edit screen while a request waits approves it" and "asking to be removed unlists at once"
- Calls:
  - `tests/e2e/specs/32-partner-orgs.spec.js#signedIn`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `[name="cic_org_listed"], #publish, #save-post`
- Sends:
  - http `GET /wp-admin/post.php?post=<id>&action=edit`
  - http `POST /wp-admin/post.php`: the edit screen's form with `cic_org_listed` ticked

## `reset`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#reset`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/details-and-listing/#fn-reset` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/details-and-listing.mdx`)

Puts an organization back to a clean state through the test site's `org-reset` route, and hands back its ID.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: nearly every test, at its start and some again in `finally`, and the file's second `test.afterAll` for all three organizations
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the reset organization's `id``
- Sends:
  - http `POST /wp-json/ci-e2e/v1/org-reset?name=<name>`

## `activity`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#activity`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/details-and-listing/#fn-activity` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/details-and-listing.mdx`)

Gives an organization one dated piece of activity, a job, an Expo table or a Reviewer, so many days ago, through the test site's `org-activity` route.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: "Ways engaged counts the last two academic years"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/org-activity?name=<name>&what=<what>&days_ago=<days>`

Known quirks:

- **question, open** (`spec32-ways-engaged-window-edge-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): 'Ways engaged counts the last two academic years' checks only activity 30 days ago and 900 days ago, so a window wrongly shrunk to the current academic year, or grown by a year, would still pass on most days of the year.

  The real window starts between one and two years back, so 30 days is always inside and 900 days (about 2.46 years) always outside. A window of the current academic year alone would fail only from 1 to 30 August; a window one year longer would include 900 days only for part of the year. The edge itself, the start of the previous academic year, is never tested. Activity dated a day after and a day before that start would pin it.

  Evidence: tests/e2e/specs/32-partner-orgs.spec.js:139-152; careers-industry-core/inc/accounts/org-public.php:75-80 (cic_org_ways_since: 1 August of the previous academic year)

## `save`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#save`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/details-and-listing/#fn-save` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/details-and-listing.mdx`)

Saves Beta Co's edit screen with one website typed in, as staff.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: "a javascript: website from staff is not saved", three times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `[name="cic_pub[site]"], #publish, #save-post`
- Sends:
  - http `GET /wp-admin/post.php?post=<id>&action=edit`
  - http `POST /wp-admin/post.php`: the edit screen's form with `cic_pub[site]` filled in

## `meta`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#meta`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/details-and-listing/#fn-meta` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/details-and-listing.mdx`)

Reads everything stored about Gamma Studio, its details and its logo, through the test site's `org-meta` route.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: "a removed Member gets 403", before and after the refused saves
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `Gamma Studio's saved fields`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/org-meta?name=Gamma Studio`

## `legacySeed`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#legacySeed`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/moving-old-lists/#fn-legacySeed` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/moving-old-lists.mdx`)

Adds the old Employers, Community Partners and Alumni entries through the test site's `legacy-seed` route, after cleaning up any from before, and hands back their IDs.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: every test of the move to Partner Organizations
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the IDs of the old entries it made`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/legacy-seed`: with the test's query parameters

## `orgIds`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#orgIds`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/moving-old-lists/#fn-orgIds` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/moving-old-lists.mdx`)

Finds the IDs of every organization with exactly this name, in any status, through the test site's `org-find` route.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: "the move proposes matches", "moving twice does nothing the second time" and "the Move button needs the alumni box"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request ``ids`, every organization with that name`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/org-find?name=<name>`

## `latest`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#latest`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/moving-old-lists/#fn-latest` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/moving-old-lists.mdx`)

Gets the ID of the newest post of a post type, or 0 when there is none, through the test site's `latest` route.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: "the move proposes matches", "moving twice does nothing the second time" and "the Move button needs the alumni box"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request ``id`, the newest post of that type, or 0`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/latest/<type>`

## `moveButton`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#moveButton`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/moving-old-lists/#fn-moveButton` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/moving-old-lists.mdx`)

Finds the move screen's Move button by its name, and nothing else.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: the move tests, on the move screen
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `the button named exactly "Move"`

## `post`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#post`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/moving-old-lists/#fn-post` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/moving-old-lists.mdx`)

Sends the move form's fields as staff, without following the redirect that answers it.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: "moving twice does nothing the second time", twice at once
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `form`: the move form's fields, which the test read from `#cic-move-form` before
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-accounts&tab=orgs&move=1`: the move form's fields, without following the redirect

## `meta~2`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#meta~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/moving-old-lists/#fn-meta~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/moving-old-lists.mdx`)

Reads everything stored about one organization, its details and its logo, through the test site's `org-meta` route.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: "legacy-clean puts back every organization a move touched"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the organization's saved fields`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/org-meta?name=<name>`

## `staffSet`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#staffSet`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/public-pages/#fn-staffSet` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/public-pages.mdx`)

Signs staff in and sets an organization's public state on its edit screen: its Partnership level, Listed, In the Strip and the two Ways engaged ticks.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: the public-page tests: once for each organization a test sets up
- Calls:
  - `tests/e2e/specs/32-partner-orgs.spec.js#signedIn`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `[name="cic_org_level"], [name="cic_org_listed"], [name="cic_org_strip"], [name="cic_org_ticks[]"], #publish, #save-post`
- Sends:
  - http `GET /wp-admin/post.php?post=<id>&action=edit`
  - http `POST /wp-admin/post.php`: the edit screen's form with the level, Listed, In the Strip and the ticks

Known quirks:

- **bug, open** (`spec32-javascript-link-test-cannot-fail`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test 'the Employers page never draws a javascript: link' cannot fail. The javascript: website never reaches the site data, so the theme's safeUrl guard in partnerCards is never exercised.

  Beta Co is reset (no website), set Listed with staffSet, and then staff save its website as javascript:alert(1). The save refuses that address, so Beta Co keeps no website and the site data never holds a javascript: address. partnerCards and safeUrl never see one, so the page has no 'javascript:' whatever the theme does. To test the theme's guard, the test would need to put a javascript: address into the site data directly, for example through a helper route that writes cic_org_site without the plugin's cleaning.

  Evidence: tests/e2e/specs/32-partner-orgs.spec.js:350-360; careers-industry-core/inc/accounts/org-public.php:33-48 (cic_org_clean_details leaves a javascript: website out of the clean values); careers-industry-core/inc/accounts/orgs.php:305-321 (cic_org_save_public_fields saves only the clean values and flashes 'Website not saved'); careers-industry/assets/js/site.js:28-32,349-351 (safeUrl, partnerCards)

## `cardNames`

- Id: `tests/e2e/specs/32-partner-orgs.spec.js#cardNames`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgsspec/public-pages/#fn-cardNames` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/32-partner-orgs.spec/public-pages.mdx`)

Reads the names on every partner card of the page, without the little arrow a card with a website adds.

- Runs when:
  - test `tests/e2e/specs/32-partner-orgs.spec.js`: "only Listed organizations show", "the strip lists In the Strip organizations" and both draft tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.pt-card b`: each card's name
