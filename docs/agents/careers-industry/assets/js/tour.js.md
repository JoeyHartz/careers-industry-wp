# careers-industry/assets/js/tour.js

The Site tour in the browser - the offer card and Take the tour button on an account's Overview, the panel that walks them through the site stop by stop, Resume tour when they wander off, and the steps it sends to the server.

The Site tour shows a new account around the site: a student, faculty member, Employer or Community Partner, or alum, each with a tour of their own. A small panel sits beside one part of a page at a time, with that part outlined, and says what it is for: "Stop 2 of 7", a heading, a sentence, and Back, Next (Finish on the last stop) and Exit tour. Next opens the next stop's page when it is on another page, and the panel picks up there.

Page: `/codebase/careers-industry/assets/js/tour/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Documented: 47. With facts: 47.

## `$`

- Id: `careers-industry/assets/js/tour.js#$`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-$` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Finds the first element that matches a selector, in the page or inside another element.

- Called by:
  - `careers-industry/assets/js/tour.js#place`
  - `careers-industry/assets/js/tour.js#replace`
- Facts: checked, nothing to record.

## `esc`

- Id: `careers-industry/assets/js/tour.js#esc`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-esc` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Makes text safe to put into HTML: the five characters that mean something in HTML become their codes.

- Called by:
  - `careers-industry/assets/js/tour.js#decline`
  - `careers-industry/assets/js/tour.js#link`
  - `careers-industry/assets/js/tour.js#offerCard`
- Facts: checked, nothing to record.

## `T`

- Id: `careers-industry/assets/js/tour.js#T`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-T` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

The tour's wording: staff's text for a key when Site messages has one, or else the default written here.

- Called by:
  - `careers-industry/assets/js/tour.js#decline`
  - `careers-industry/assets/js/tour.js#link`
  - `careers-industry/assets/js/tour.js#offerCard`
- Reads:
  - global `CI.text`: staff's wording from Site messages, keys starting `Site tour|`
- Assumes:
  - `tools/site-text.js` reads each `T('Site tour|…', '…')` call in this file for `site-text.json`.

## `api`

- Id: `careers-industry/assets/js/tour.js#api`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-api` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Sends one request to the site's REST API and hands back the answer, or fails with the server's message.

- Called by:
  - `careers-industry/assets/js/tour.js#send`
- Reads:
  - global `CI.nonce`: sent as `X-WP-Nonce`
- Sends:
  - http `the site's REST API`: `fetch` to `ciRestUrl( CI.rest, path )`, `no-store`, same-origin cookies, `keepalive` when asked
- Assumes:
  - `window.ciRestUrl` from `site.js` is on the page.

## `send`

- Id: `careers-industry/assets/js/tour.js#send`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-send` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Sends one step of the tour to the server, after the step before it has been answered, with `keepalive`, and never lets a failure stop the tour.

- Calls:
  - `careers-industry/assets/js/tour.js#api`
- Called by:
  - `careers-industry/assets/js/tour.js#decline`
  - `careers-industry/assets/js/tour.js#exit`
  - `careers-industry/assets/js/tour.js#finish`
  - `careers-industry/assets/js/tour.js#offerCard`
  - `careers-industry/assets/js/tour.js#start`
- Sends:
  - http `POST /ci/v1/me/site-tour`: one step as JSON, with `keepalive`, after the step before it settles
- Assumes:
  - A failed step is swallowed: the tour runs on without the record.

## `leave`

- Id: `careers-industry/assets/js/tour.js#leave`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-leave` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Opens another page once the steps waiting to be sent have gone, or after 1500 milliseconds at most.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: Start the tour then Next at once still records the start
- Calls:
  - `careers-industry/assets/js/tour.js#leave.now`
- Called by:
  - `careers-industry/assets/js/tour.js#finish`
  - `careers-industry/assets/js/tour.js#go`
- Assumes:
  - Steps not yet sent after 1500 ms (`SENT`) are lost with the page.

## `leave.now`

- Id: `careers-industry/assets/js/tour.js#leave.now`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-leave-now` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Opens the page `leave` was given, the first time it is called, and never again.

- Runs when:
  - timer `setTimeout`: `SENT`, 1500 ms
- Called by:
  - `careers-industry/assets/js/tour.js#leave`
- Sends:
  - redirect `the url given`: `location.assign`, once

## `view`

- Id: `careers-industry/assets/js/tour.js#view`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-view` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

The name of the page the browser is on, such as `account` or `jobs`.

- Called by:
  - `careers-industry/assets/js/tour.js#boot`
  - `careers-industry/assets/js/tour.js#finish`
  - `careers-industry/assets/js/tour.js#here`
- Reads:
  - dom `#view`: its `data-view`

## `tab`

- Id: `careers-industry/assets/js/tour.js#tab`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-tab` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

The account tab the address points at, read as the account page reads it.

- Called by:
  - `careers-industry/assets/js/tour.js#finish`
  - `careers-industry/assets/js/tour.js#pickUp`
  - `careers-industry/assets/js/tour.js#show`
- Reads:
  - other `location.hash`: `app-…` is `apps`, none is `overview`

## `stop`

- Id: `careers-industry/assets/js/tour.js#stop`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-stop` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

The stop at a place in this person's tour, from the stop table.

- Called by:
  - `careers-industry/assets/js/tour.js#fill`
  - `careers-industry/assets/js/tour.js#go`
  - `careers-industry/assets/js/tour.js#pickUp`
  - `careers-industry/assets/js/tour.js#replace`
  - `careers-industry/assets/js/tour.js#show`
- Reads:
  - global `TABLE / IDS`: this role's stop table and the server's stop ids

## `here`

- Id: `careers-industry/assets/js/tour.js#here`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-here` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Whether a stop is on the page the browser is on. An account tab counts as the same page.

- Calls:
  - `careers-industry/assets/js/tour.js#view`
- Called by:
  - `careers-industry/assets/js/tour.js#go`
  - `careers-industry/assets/js/tour.js#pickUp`

## `pageOf`

- Id: `careers-industry/assets/js/tour.js#pageOf`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-pageOf` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

The address of a stop's page, with its account tab after `#` when it has one.

- Called by:
  - `careers-industry/assets/js/tour.js#go`
- Reads:
  - global `CI.routes`

## `load`

- Id: `careers-industry/assets/js/tour.js#load`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-load` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Reads where this browser tab is in the tour, and throws away a saved place that doesn't fit this person's tour.

- Runs when:
  - js-event `pageshow`: the listener in this file, for a page brought back from the history cache
- Calls:
  - `careers-industry/assets/js/tour.js#clear`
- Called by:
  - `careers-industry/assets/js/tour.js#boot`
- Reads:
  - storage `ci-tour`: sessionStorage
  - global `MEM`: the copy in memory, used when storage is refused
  - global `CI.me.id`: `ME`, compared with the place's `id`
- Assumes:
  - A place counts only for the signed-in account (`id`), this role, with exactly `IDS` in order and a whole `i` inside it.

Known quirks:

- **question, intended** (`site-tour-no-storage-ends-on-next-page`, found Site tour phase 1 (docs close-out)): When the browser refuses session storage, a tour that moves to another page shows nothing there: no panel and no Resume tour. The phase 1 plan's data shapes say it "pauses on the next" page.

  `save()` keeps the place in `MEM` as well as `sessionStorage`, but `MEM` is gone once `go()` opens the next page, so `load()` there finds nothing and `pickUp()` draws nothing. The server has the `started` step but never a `finished` or `exited` one for that tour. The tour's progress log records this as a Ruling ("nothing can be remembered without storage"), rewording the plan's "pauses on the next"; the comment on `MEM` in tour.js says the tour runs on this page only.

  Evidence: tour.js `load`, `save`, `go` and `pickUp`; docs/superpowers/plans/2026-12-19-site-tour-phase-1-the-site-tour-for-students.md (Data shapes, Session state); docs/superpowers/specs/2026-12-18-site-tour-progress.md (the session storage Ruling).

## `save`

- Id: `careers-industry/assets/js/tour.js#save`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-save` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Keeps where they are in the tour, in memory and in session storage.

- Called by:
  - `careers-industry/assets/js/tour.js#go`
  - `careers-industry/assets/js/tour.js#pause`
  - `careers-industry/assets/js/tour.js#pickUp`
  - `careers-industry/assets/js/tour.js#start`
- Writes:
  - storage `ci-tour`: sessionStorage
  - global `MEM`

## `clear`

- Id: `careers-industry/assets/js/tour.js#clear`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-clear` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Forgets where they are in the tour.

- Called by:
  - `careers-industry/assets/js/tour.js#exit`
  - `careers-industry/assets/js/tour.js#finish`
  - `careers-industry/assets/js/tour.js#load`
- Writes:
  - storage `ci-tour`: sessionStorage
  - global `MEM`

## `css`

- Id: `careers-industry/assets/js/tour.js#css`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-css` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Adds the tour's stylesheet to the page the first time anything of the tour is drawn, and says when it has loaded.

- Called by:
  - `careers-industry/assets/js/tour.js#drawResume`
  - `careers-industry/assets/js/tour.js#offerCard`
  - `careers-industry/assets/js/tour.js#show`
- Reads:
  - global `CI.tour.css`
- Writes:
  - dom `link#ci-tour-css`: added to `head` once
- Assumes:
  - Ready after load, error or 3 seconds, whichever comes first.

## `css.l.onerror`

- Id: `careers-industry/assets/js/tour.js#css.l.onerror`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-css-l-onerror` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

The small function the stylesheet's link calls when it has loaded, or failed to: it makes the stylesheet's promise ready.

- Runs when:
  - js-event `load / error on link#ci-tour-css`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `el`

- Id: `careers-industry/assets/js/tour.js#el`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-el` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Makes an element with the attributes and text given.

- Called by:
  - `careers-industry/assets/js/tour.js#button`
  - `careers-industry/assets/js/tour.js#drawPanel`
- Facts: checked, nothing to record.

## `busy`

- Id: `careers-industry/assets/js/tour.js#busy`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-busy` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Whether the panel is waiting for the next stop's page to open.

- Called by:
  - `careers-industry/assets/js/tour.js#drawPanel`
  - `careers-industry/assets/js/tour.js#exit`
- Reads:
  - dom `#ci-tour`: whether it has `is-moving`

## `drawPanel`

- Id: `careers-industry/assets/js/tour.js#drawPanel`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-drawPanel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Builds the panel the first time a stop is shown: a labelled dialog with the arrow, the count, the heading, the sentence and a row for the buttons, and Escape to leave.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the walk checks the dialog's attributes
  - test `tests/e2e/specs/07-accessibility.spec.js`: the Site tour test: no `aria-modal`, the dialog's name
- Calls:
  - `careers-industry/assets/js/tour.js#el`
  - `careers-industry/assets/js/tour.js#busy`
  - `careers-industry/assets/js/tour.js#exit`
- Called by:
  - `careers-industry/assets/js/tour.js#show`
- Writes:
  - dom `#ci-tour`: a `role="dialog"` panel at the end of `body`, labelled by `#ci-tour-n` and `#ci-tour-h`, described by `#ci-tour-t`, no `aria-modal`

## `button`

- Id: `careers-industry/assets/js/tour.js#button`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-button` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Makes a button with a class, words and what to do when it is pressed, which does nothing once it is marked `aria-disabled="true"`.

- Calls:
  - `careers-industry/assets/js/tour.js#el`
- Called by:
  - `careers-industry/assets/js/tour.js#drawResume`
  - `careers-industry/assets/js/tour.js#fill`
- Reads:
  - dom `aria-disabled`: on the button: a click does nothing while it is `true`

## `fill`

- Id: `careers-industry/assets/js/tour.js#fill`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-fill` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Writes one stop into the panel: the count, the heading, the sentence and its buttons.

- Calls:
  - `careers-industry/assets/js/tour.js#stop`
  - `careers-industry/assets/js/tour.js#button`
  - `careers-industry/assets/js/tour.js#go`
  - `careers-industry/assets/js/tour.js#finish`
  - `careers-industry/assets/js/tour.js#exit`
- Called by:
  - `careers-industry/assets/js/tour.js#show`
- Writes:
  - dom `#ci-tour-n, #ci-tour-h, #ci-tour-t, .ci-tour-acts`: as text

## `unhighlight`

- Id: `careers-industry/assets/js/tour.js#unhighlight`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-unhighlight` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Takes the outline off the stop's target.

- Called by:
  - `careers-industry/assets/js/tour.js#removePanel`
  - `careers-industry/assets/js/tour.js#show`
- Writes:
  - dom `.ci-tour-on`: removed with `is-inset`

## `inset`

- Id: `careers-industry/assets/js/tour.js#inset`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-inset` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Draws the outline inside a target that reaches the window's sides, so all four sides show.

- Called by:
  - `careers-industry/assets/js/tour.js#place`
- Writes:
  - dom `is-inset`: on the target, when it is within 8px of the window's sides

## `removePanel`

- Id: `careers-industry/assets/js/tour.js#removePanel`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-removePanel` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Takes the panel and the outline off the page and stops watching it.

- Calls:
  - `careers-industry/assets/js/tour.js#unhighlight`
  - `careers-industry/assets/js/tour.js#pad`
- Called by:
  - `careers-industry/assets/js/tour.js#exit`
  - `careers-industry/assets/js/tour.js#finish`
  - `careers-industry/assets/js/tour.js#pause`
  - `careers-industry/assets/js/tour.js#start`
- Writes:
  - dom `#ci-tour`: removed

## `pad`

- Id: `careers-industry/assets/js/tour.js#pad`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-pad` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Keeps the bottom of the window clear of the sheet or Resume tour, so the browser scrolls a control a keyboard user moves to above them.

- Runs when:
  - test `tests/e2e/specs/62-site-tour.spec.js`: the keyboard-and-sheet test and the pause test
- Called by:
  - `careers-industry/assets/js/tour.js#drawResume`
  - `careers-industry/assets/js/tour.js#place`
  - `careers-industry/assets/js/tour.js#removePanel`
  - `careers-industry/assets/js/tour.js#replace`
  - `careers-industry/assets/js/tour.js#show`
- Reads:
  - dom `#ci-tour and .ci-tour-resume`: the sheet's height, or how far Resume tour reaches up the window
- Writes:
  - dom `document.documentElement.style.scrollPaddingBottom`: that height plus `GAP`, or removed

## `waitFor`

- Id: `careers-industry/assets/js/tour.js#waitFor`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-waitFor` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Waits for an element to appear on the page, up to 4 seconds, and hands it back, or `null` when it never comes.

- Called by:
  - `careers-industry/assets/js/tour.js#landed`
  - `careers-industry/assets/js/tour.js#show`
- Reads:
  - dom `the selector given`: watched with a MutationObserver on `body` for up to `WAIT`, 4000 ms

## `headerBottom`

- Id: `careers-industry/assets/js/tour.js#headerBottom`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-headerBottom` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Where the sticky header ends, in pixels from the top of the window.

- Called by:
  - `careers-industry/assets/js/tour.js#reveal`
- Reads:
  - dom `.hdr`

## `scrollTo`

- Id: `careers-industry/assets/js/tour.js#scrollTo`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-scrollTo` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Scrolls the page to a height, smoothly unless the person asked for less motion.

- Called by:
  - `careers-industry/assets/js/tour.js#reveal`
- Assumes:
  - `behavior: 'auto'` under `prefers-reduced-motion: reduce`.

## `place`

- Id: `careers-industry/assets/js/tour.js#place`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-place` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Puts the panel beside its target, to the right, the left or above it, with the arrow pointing at it; or, on a phone, when nothing fits or without a target, makes it a sheet at the bottom of the screen.

- Calls:
  - `careers-industry/assets/js/tour.js#inset`
  - `careers-industry/assets/js/tour.js#$`
  - `careers-industry/assets/js/tour.js#pad`
- Called by:
  - `careers-industry/assets/js/tour.js#replace`
  - `careers-industry/assets/js/tour.js#show`
- Writes:
  - dom `#ci-tour`: `is-right`, `is-left`, `is-above` or `is-sheet`, its position and the arrow's
- Assumes:
  - Never below the target; a sheet at 600px wide or less, without a target, or when no side fits.

## `reveal`

- Id: `careers-industry/assets/js/tour.js#reveal`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-reveal` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Scrolls so the stop is in view: the panel and the target's top beside it, or the target's top right under the header, above the sheet.

- Calls:
  - `careers-industry/assets/js/tour.js#headerBottom`
  - `careers-industry/assets/js/tour.js#scrollTo`
- Called by:
  - `careers-industry/assets/js/tour.js#show`

## `replace`

- Id: `careers-industry/assets/js/tour.js#replace`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-replace` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Places the panel again after the page redraws or the window changes size, at most once per frame, and outlines the new copy of a target the page drew again.

- Runs when:
  - js-event `resize`: the listener in this file
  - js-event `MutationObserver on body`: started by `show`, for changes outside the panel
- Calls:
  - `careers-industry/assets/js/tour.js#pad`
  - `careers-industry/assets/js/tour.js#stop`
  - `careers-industry/assets/js/tour.js#$`
  - `careers-industry/assets/js/tour.js#place`
- Called by:
  - `careers-industry/assets/js/tour.js#show`

## `show`

- Id: `careers-industry/assets/js/tour.js#show`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-show` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Shows one stop on this page: opens its account tab first if needed, waits for its target, outlines it, fills and places the panel, and moves focus to the heading.

- Runs when:
  - js-event `hashchange`: the listener in this file, once the account page has drawn the tab the tour asked for
  - test `tests/e2e/specs/62-site-tour.spec.js`: every stop of the walk
- Calls:
  - `careers-industry/assets/js/tour.js#stop`
  - `careers-industry/assets/js/tour.js#pad`
  - `careers-industry/assets/js/tour.js#tab`
  - `careers-industry/assets/js/tour.js#unhighlight`
  - `careers-industry/assets/js/tour.js#css`
  - `careers-industry/assets/js/tour.js#waitFor`
  - `careers-industry/assets/js/tour.js#drawPanel`
  - `careers-industry/assets/js/tour.js#fill`
  - `careers-industry/assets/js/tour.js#place`
  - `careers-industry/assets/js/tour.js#reveal`
  - `careers-industry/assets/js/tour.js#replace`
- Called by:
  - `careers-industry/assets/js/tour.js#go`
  - `careers-industry/assets/js/tour.js#pickUp`
- Writes:
  - dom `.ci-tour-on / is-fallback`: the outline on the target, or `is-fallback` on the panel
  - other `location.hash`: for a stop on an account tab that isn't open

## `go`

- Id: `careers-industry/assets/js/tour.js#go`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-go` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Goes to another stop: shows it when it is on this page, or saves it and opens its page.

- Calls:
  - `careers-industry/assets/js/tour.js#stop`
  - `careers-industry/assets/js/tour.js#save`
  - `careers-industry/assets/js/tour.js#here`
  - `careers-industry/assets/js/tour.js#show`
  - `careers-industry/assets/js/tour.js#moving`
  - `careers-industry/assets/js/tour.js#leave`
  - `careers-industry/assets/js/tour.js#pageOf`
- Called by:
  - `careers-industry/assets/js/tour.js#drawResume`
  - `careers-industry/assets/js/tour.js#fill`
  - `careers-industry/assets/js/tour.js#start`

## `moving`

- Id: `careers-industry/assets/js/tour.js#moving`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-moving` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Marks the panel as waiting for the next page, and turns its buttons off without taking focus off the one pressed.

- Called by:
  - `careers-industry/assets/js/tour.js#finish`
  - `careers-industry/assets/js/tour.js#go`
- Writes:
  - dom `is-moving`: and `aria-disabled="true"` on the panel's buttons, which keep focus

## `start`

- Id: `careers-industry/assets/js/tour.js#start`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-start` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Starts the tour from stop 1, from the offer card, Overview's Take the tour or the account menu, and tells the server.

- Runs when:
  - js-event `click on [data-ci-tour="offer"] / [data-ci-tour="overview"]`: the click listener in this file: `from` `offer` or `overview`
  - test `tests/e2e/specs/62-site-tour.spec.js`: each way to start, and its `site_tour_started` event
- Calls:
  - `careers-industry/assets/js/tour.js#dropCard`
  - `careers-industry/assets/js/tour.js#save`
  - `careers-industry/assets/js/tour.js#send`
  - `careers-industry/assets/js/tour.js#removePanel`
  - `careers-industry/assets/js/tour.js#go`
- Called by:
  - `careers-industry/assets/js/tour.js#boot`
- Writes:
  - global `CI.tour.offer`: set to false
  - storage `ci-tour`: sessionStorage, through `save`: `{ id, role, stops, i: 0, paused: false }`

## `exit`

- Id: `careers-industry/assets/js/tour.js#exit`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-exit` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Ends the tour where the student is: tells the server which stop they left on, clears the panel, and puts focus where they can start again.

- Runs when:
  - js-event `click on Exit tour / Escape in #ci-tour`
  - test `tests/e2e/specs/62-site-tour.spec.js`: Escape, and Exit tour on stop 2
- Calls:
  - `careers-industry/assets/js/tour.js#busy`
  - `careers-industry/assets/js/tour.js#send`
  - `careers-industry/assets/js/tour.js#clear`
  - `careers-industry/assets/js/tour.js#removePanel`
- Called by:
  - `careers-industry/assets/js/tour.js#drawPanel`
  - `careers-industry/assets/js/tour.js#fill`
- Writes:
  - dom `focus`: `[data-ci-tour="overview"]`, else `#view`

## `finish`

- Id: `careers-industry/assets/js/tour.js#finish`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-finish` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Ends the tour after the last stop: tells the server, and goes back to Overview, where `landed` brings Next steps into view.

- Runs when:
  - js-event `click on Finish`
- Calls:
  - `careers-industry/assets/js/tour.js#send`
  - `careers-industry/assets/js/tour.js#clear`
  - `careers-industry/assets/js/tour.js#moving`
  - `careers-industry/assets/js/tour.js#view`
  - `careers-industry/assets/js/tour.js#removePanel`
  - `careers-industry/assets/js/tour.js#tab`
  - `careers-industry/assets/js/tour.js#landed`
  - `careers-industry/assets/js/tour.js#leave`
- Called by:
  - `careers-industry/assets/js/tour.js#fill`
- Writes:
  - storage `ci-tour-done`: sessionStorage, read once by `landed`

## `landed`

- Id: `careers-industry/assets/js/tour.js#landed`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-landed` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Back on Overview after Finish: scrolls Next steps into view and puts focus on Take the tour, once.

- Runs when:
  - js-event `hashchange`: the listener in this file, after Finish opens Overview
- Calls:
  - `careers-industry/assets/js/tour.js#waitFor`
- Called by:
  - `careers-industry/assets/js/tour.js#boot`
  - `careers-industry/assets/js/tour.js#finish`
- Reads:
  - storage `ci-tour-done`: sessionStorage, removed as it is read
- Writes:
  - dom `focus`: Take the tour, else `#view`, with `#ac-next` scrolled into view

## `pause`

- Id: `careers-industry/assets/js/tour.js#pause`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-pause` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Pauses the tour when the student opens another account tab by a link of their own: the panel goes and Resume tour appears.

- Runs when:
  - js-event `hashchange`: the listener in this file, for a tab change the tour didn't make
- Calls:
  - `careers-industry/assets/js/tour.js#save`
  - `careers-industry/assets/js/tour.js#removePanel`
  - `careers-industry/assets/js/tour.js#drawResume`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `drawResume`

- Id: `careers-industry/assets/js/tour.js#drawResume`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-drawResume` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Draws the Resume tour button in the bottom corner of the screen, which goes back to the stop they left.

- Calls:
  - `careers-industry/assets/js/tour.js#button`
  - `careers-industry/assets/js/tour.js#go`
  - `careers-industry/assets/js/tour.js#css`
  - `careers-industry/assets/js/tour.js#pad`
- Called by:
  - `careers-industry/assets/js/tour.js#pause`
  - `careers-industry/assets/js/tour.js#pickUp`
- Writes:
  - dom `.ci-tour-resume`: Resume tour, at the end of `body`; `aria-disabled="true"` once pressed

## `dropCard`

- Id: `careers-industry/assets/js/tour.js#dropCard`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-dropCard` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Removes the offer card from the page.

- Called by:
  - `careers-industry/assets/js/tour.js#decline`
  - `careers-industry/assets/js/tour.js#start`
- Writes:
  - dom `.ci-tour-offer`: removed

## `offerCard`

- Id: `careers-industry/assets/js/tour.js#offerCard`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-offerCard` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

The offer card's HTML for Overview, "Take a short tour of the site", with Start the tour and Not now, while the offer is due; and the first time on a page, tells the server it was offered.

- Runs when:
  - call `careers-industry/assets/js/account.js`: `overviewTab`, through `window.CI_TOUR.offerCard`
  - test `tests/e2e/specs/62-site-tour.spec.js`: the offer's place, words and one `site_tour_offered`
- Calls:
  - `careers-industry/assets/js/tour.js#css`
  - `careers-industry/assets/js/tour.js#send`
  - `careers-industry/assets/js/tour.js#esc`
  - `careers-industry/assets/js/tour.js#T`
- Called by:
  - `careers-industry/assets/js/account.js#overview2`
- Reads:
  - global `CI.tour.offer`
- Sends:
  - output `section.ac-sec.ci-tour-offer`: returned HTML, or ''

## `link`

- Id: `careers-industry/assets/js/tour.js#link`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-link` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Overview's Take the tour button, which starts the tour again at any time.

- Runs when:
  - call `careers-industry/assets/js/account.js`: `overviewTab`, through `window.CI_TOUR.link`
- Calls:
  - `careers-industry/assets/js/tour.js#esc`
  - `careers-industry/assets/js/tour.js#T`
- Called by:
  - `careers-industry/assets/js/account.js#overview2`
- Sends:
  - output `button[data-ci-tour="overview"]`: returned HTML, or '' with no stops

## `decline`

- Id: `careers-industry/assets/js/tour.js#decline`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-decline` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Not now: ends the offer, tells the server, shows a short message, and puts focus on Take the tour.

- Runs when:
  - js-event `click on [data-ci-tour="decline"]`: the click listener in this file
  - test `tests/e2e/specs/62-site-tour.spec.js`: Not now, its toast and `site_tour_declined`
- Calls:
  - `careers-industry/assets/js/tour.js#dropCard`
  - `careers-industry/assets/js/tour.js#send`
  - `careers-industry/assets/js/tour.js#esc`
  - `careers-industry/assets/js/tour.js#T`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `#toast`: shown for 3200 ms
  - global `CI.tour.offer`: set to false

## `boot`

- Id: `careers-industry/assets/js/tour.js#boot`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-boot` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Starts the tour's part of each page: a start from the account menu, the landing after Finish, or picking up a tour already under way.

- Runs when:
  - file-load `careers-industry/assets/js/tour.js`
- Calls:
  - `careers-industry/assets/js/tour.js#view`
  - `careers-industry/assets/js/tour.js#load`
  - `careers-industry/assets/js/tour.js#start`
  - `careers-industry/assets/js/tour.js#landed`
  - `careers-industry/assets/js/tour.js#pickUp`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `tour=menu`: in the address; removed with `history.replaceState`

## `pickUp`

- Id: `careers-industry/assets/js/tour.js#pickUp`
- Page: `/codebase/careers-industry/assets/js/tour/#fn-pickUp` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/tour.mdx`)

Picks up a tour under way in this tab: shows its stop when this page is where it is, or else pauses it to Resume tour.

- Runs when:
  - js-event `pageshow`: the listener in this file, for a page brought back from the history cache
- Calls:
  - `careers-industry/assets/js/tour.js#stop`
  - `careers-industry/assets/js/tour.js#here`
  - `careers-industry/assets/js/tour.js#tab`
  - `careers-industry/assets/js/tour.js#show`
  - `careers-industry/assets/js/tour.js#save`
  - `careers-industry/assets/js/tour.js#drawResume`
- Called by:
  - `careers-industry/assets/js/tour.js#boot`
