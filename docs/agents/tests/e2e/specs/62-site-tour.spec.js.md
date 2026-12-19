# tests/e2e/specs/62-site-tour.spec.js

The end-to-end tests of the Site tour. For students, the panel walks all seven stops, pauses when a student wanders off and picks up again; the offer card, Not now, Overview's Take the tour and the account menu each start or end it; and each step reaches PostHog as its event. Faculty, Employer Partners, Community Partners and alumni each walk their own tour, with stops that follow their permissions and the Expo; nothing loads for an Administrator or an account waiting for approval.

The Site tour shows a new student around the site, one stop at a time, in a panel beside the part of the page each stop is about. This file's end-to-end tests check it in a real WordPress site: that an Approved account gets its own kind's tour and an Administrator or an account waiting for approval none, that the panel walks every stop and puts each one in view, that it pauses and resumes, that it works on a phone and with staff's own wording, and that the offer on Overview, Not now and the two Take the tour links do what they say and are counted in PostHog. The last group walks the tours of faculty, Employer Partners, Community Partners and alumni, and checks a stop goes when the person lacks its permission, and the Expo stop comes and goes with the Expo.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Documented: 22. With facts: 22.

## `signInAs`

- Id: `tests/e2e/specs/62-site-tour.spec.js#signInAs`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-signInAs` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Signs a throwaway account in through WordPress's sign-in form.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: most tests, for a throwaway account
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-login.php`: the sign-in form

Known quirks:

- **comment-mismatch, open** (`site-tour-spec-header-phase-1`, found Site tour phase 2 (docs close-out)): The comment at the top of `62-site-tour.spec.js` still describes phase 1: a student's tour, offered on the student Overview, with "no one else gets any of it", while the file now also tests the tours for faculty, Employer and Community Partners and alumni.

  The header has no named unit, so the note sits on `signInAs`, the file's first function.

  Evidence: the file's first comment ("The Site tour (… phase 1): a student walks …", "It is offered once on the student Overview … no one else gets any of it"); the tests "faculty: two Overview loads send one site_tour_offered" and the group "the tours for faculty, partners and alumni".

## `atStop`

- Id: `tests/e2e/specs/62-site-tour.spec.js#atStop`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-atStop` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Puts this browser tab's tour at a stop, the way `tour.js` keeps it, then opens a page.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the missing-target, phone, keyboard-and-sheet and wording tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.me.id`: the signed-in account's id, in the page
- Writes:
  - storage `ci-tour`: sessionStorage: `{ id: CI.me.id, role: 'student', stops, i, paused: false }`

## `aboveSheet`

- Id: `tests/e2e/specs/62-site-tour.spec.js#aboveSheet`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-aboveSheet` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Whether a stop's target has its top in the window and above the sheet, or the stop is the fallback, which has no target.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the phone walk and the keyboard-and-sheet test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#ci-tour and the target`: the panel's `is-fallback` and top, and the target's top

## `overlaps`

- Id: `tests/e2e/specs/62-site-tour.spec.js#overlaps`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-overlaps` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Whether the panel covers any of its target's part that is inside the window.

- Called by:
  - `tests/e2e/specs/62-site-tour.spec.js#onStop`
- Reads:
  - dom `#ci-tour and the target`: their boxes, the target's cut to the window

## `onStop`

- Id: `tests/e2e/specs/62-site-tour.spec.js#onStop`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-onStop` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Checks the panel is on stop n of the walk: the right page, count and heading, focus on the heading, its target alone outlined, in view and not covered, with the outline inside the window.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: every stop the walk, Escape, pausing and offer tests reach
- Calls:
  - `tests/e2e/specs/62-site-tour.spec.js#overlaps`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#ci-tour-n, #ci-tour-h, .ci-tour-on, #ci-tour`: against `WALK`

## `btn`

- Id: `tests/e2e/specs/62-site-tour.spec.js#btn`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-btn` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Finds one of the panel's buttons by its exact words.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the walk
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `setKey`

- Id: `tests/e2e/specs/62-site-tour.spec.js#setKey`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-setKey` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Sets the analytics Project API key on Settings › Analytics, as the Administrator, in a browser of its own.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the offer tests' `beforeAll` (`phc_e2etest`) and `afterAll` (`''`)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - option `the analytics Project API key`: through Settings › Analytics, as `admin`

## `noPostHog`

- Id: `tests/e2e/specs/62-site-tour.spec.js#noPostHog`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-noPostHog` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Keeps the browser from reaching PostHog: its script is answered with an empty one, and every other request to PostHog is stopped.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: before each offer test
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `newStudent`

- Id: `tests/e2e/specs/62-site-tour.spec.js#newStudent`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-newStudent` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Makes a new throwaway Approved student and hands back their `{ id, login, password }`.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: each offer test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/ci-person`: `who: 'new', as: 'student'`

## `setting`

- Id: `tests/e2e/specs/62-site-tour.spec.js#setting`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-setting` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

The stored Site tour record of an account, or `null` when it has none.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the offer tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_site_tour`: through `GET ci-person`'s `tour`, `null` when there is none

## `tourEvents`

- Id: `tests/e2e/specs/62-site-tour.spec.js#tourEvents`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-tourEvents` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

The `site_tour_` events PostHog would have got since the last clear.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the offer tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `ci_e2e_ph_<i>`: through `phEvents`, only `site_tour_` events

## `postStep`

- Id: `tests/e2e/specs/62-site-tour.spec.js#postStep`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-postStep` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Sends one step to the tour's route as the page's signed-in person, and hands back the answer.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the last test
- Called by:
  - `tests/e2e/specs/62-site-tour.spec.js#noTour`
- Sends:
  - http `POST /wp-json/ci/v1/me/site-tour`: with a fresh REST nonce

## `stepDone`

- Id: `tests/e2e/specs/62-site-tour.spec.js#stepDone`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-stepDone` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Waits for the answer to one of the page's tour steps.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the offer tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `btn~2`

- Id: `tests/e2e/specs/62-site-tour.spec.js#btn~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-btn~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Finds one of the panel's buttons by its exact words, on a page given.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the offer tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `roles`

- Id: `tests/e2e/specs/62-site-tour.spec.js#roles`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-roles` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Waits for the job board's roles to arrive.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the focus test
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `padding`

- Id: `tests/e2e/specs/62-site-tour.spec.js#padding`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-padding` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

How much of the bottom of the window the page keeps clear: the root's `scroll-padding-bottom`, in pixels.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the pause test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `document.documentElement.style.scrollPaddingBottom`

## `noTour`

- Id: `tests/e2e/specs/62-site-tour.spec.js#noTour`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-noTour` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Checks nothing of the tour is on the account page or Jobs for whoever is signed in, and that the route refuses them.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the no-tour test: the Administrator, and acting as a student
- Calls:
  - `tests/e2e/specs/62-site-tour.spec.js#postStep`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `tabStop`

- Id: `tests/e2e/specs/62-site-tour.spec.js#tabStop`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-tabStop` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

The address of an account tab, as a pattern a test can match the page's address against.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: `WALKS`, for each account tab stop
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `btn~3`

- Id: `tests/e2e/specs/62-site-tour.spec.js#btn~3`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-btn~3` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Finds one of the panel's buttons by its exact words, on a page given, for the other kinds' tours.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the tours for faculty, partners and alumni
- Called by:
  - `tests/e2e/specs/62-site-tour.spec.js#walkAll`

## `perms`

- Id: `tests/e2e/specs/62-site-tour.spec.js#perms`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-perms` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

The throwaway Employer Partner's own permissions as the site stores them, or `null` when it has none.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the `ci-person` and `perms` test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/ci-person`: `perms`, the stored `cic_perm_over` or `null`

## `walkAll`

- Id: `tests/e2e/specs/62-site-tour.spec.js#walkAll`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-walkAll` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Walks an account's tour from the account menu's start to Finish, checking each stop, and hands back every address the page went through.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the Employer Partner who may not post jobs
- Calls:
  - `tests/e2e/specs/62-site-tour.spec.js#btn~3`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#ci-tour-n, #ci-tour-h, #ci-tour-t, #ci-tour`: each stop against the rows given

## `stopsNow`

- Id: `tests/e2e/specs/62-site-tour.spec.js#stopsNow`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/62-site-tourspec/#fn-stopsNow` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/62-site-tour.spec.mdx`)

Opens the account page and hands back the stop ids the server gives this account now.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the Expo stop test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI.tour.stops`: on a fresh load of `/account/`
