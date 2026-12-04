# tests/e2e/specs/36-series-and-site-calendar.spec.js

The first part of 36-series-and-site-calendar.spec.js. The file's shared helpers, then the tests of Duplicate (a Draft copy with the same facts and no date), the Series its copies make, Unlink, a new Series, the guards on both buttons, and copies of a Cancelled Event and of one with booking.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/duplicate-and-series/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/duplicate-and-series.mdx`)

Documented: 33. With facts: 33.

## `event`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#event`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/duplicate-and-series/#fn-event` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/duplicate-and-series.mdx`)

Makes an Event, or changes one, through the test site's `event` route, and fails the test unless the save went through.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: nearly every test of the file; and through `series`
- Called by:
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#series`
- Reads:
  - request `{ id, key, url, slug, thumb, error }`: the route's answer; the request must have worked and `error` must be empty
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event`: the Event's fields as JSON
- Assumes:
  - The save goes through: it fails the test when the route answers an `error`.

## `duplicate`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#duplicate`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/duplicate-and-series/#fn-duplicate` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/duplicate-and-series.mdx`)

Duplicates an Event the way its Duplicate button does, and hands back the copy's ID and key.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the Duplicate tests that copy without pressing the button (the Series, guard and booking-copy tests); and through `series`
- Called by:
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#series`
- Reads:
  - request `{ id, key } or { error }`: `error` must be missing; the request's status is not checked
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event-duplicate`: runs `cic_event_duplicate` signed in as `admin`; answers `{ id, key }` or `{ error }`

## `signups`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#signups`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/duplicate-and-series/#fn-signups` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/duplicate-and-series.mdx`)

Writes sign-up rows for an Event, or reads them back with whether the Event is Cancelled.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: "Duplicate on an Event with a sign-up…", "a copy of a Cancelled Event is a Draft…", the Series-of-three test and the first calendar test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ gone, cancelled, mailed, start, series, rows, all }`: the route's answer; the request must have worked
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event-signups`: with `rows`
  - http `GET /wp-json/ci-e2e/v1/event-signups?id=<id>`: without `rows`

## `rev`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#rev`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/duplicate-and-series/#fn-rev` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/duplicate-and-series.mdx`)

Reads everything about an Event's Review Event: its row, counts, Reviewers and sessions.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the booking-copy test, the Reviewer-copy test, and through `times`
- Called by:
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#times`
- Reads:
  - request `the `event-rev` answer`: `row`, `counts`, `reviewers` and more; not checked for success
- Sends:
  - http `GET /wp-json/ci-e2e/v1/event-rev?id=<id>`

## `exists`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#exists`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/duplicate-and-series/#fn-exists` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/duplicate-and-series.mdx`)

Says whether a post, such as an Event or its photo, still exists.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: "a copy of a Cancelled Event is a Draft…", for the deleted original and its photo
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ exists }`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/post-exists?id=<id>`

## `rest`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#rest`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/duplicate-and-series/#fn-rest` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/duplicate-and-series.mdx`)

Sends a REST request with a signed-in tab's sign-in and nonce, and hands back the status and the answer.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the Cancelled-copy test, the Reviewer-copy test and the first calendar test
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the status and the JSON answer`
- Sends:
  - http `<method> /wp-json<path>`: from `page.request`, with `X-WP-Nonce`
- Assumes:
  - The answer is JSON.

## `editor`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#editor`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/duplicate-and-series/#fn-editor` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/duplicate-and-series.mdx`)

Opens an Event's block editor with the Details box showing, or, without an ID, waits for the editor already opening.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: most Duplicate tests; and through `unlink`
- Called by:
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#unlink`
- Reads:
  - global `wp.data`: `core/editor`'s current post ID, in the tab
  - dom `#cic-ev-date`: whether the Details box shows
  - dom `button named "Meta Boxes"`: the toggle of a newer editor's folded pane
- Writes:
  - other `welcomeGuide`: the block editor's `core/edit-post` preference, set to false
- Sends:
  - http `GET /wp-admin/post.php?post=<id>&action=edit`: only when an ID is given

## `editing`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#editing`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/duplicate-and-series/#fn-editing` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/duplicate-and-series.mdx`)

Hands back the ID of the Event open in the block editor.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `wp.data`: `core/editor`'s current post ID, in the tab

Known quirks:

- **dead-code, open** (`spec36-editing-helper-unused`, found batch 8b (Checking & shipping: the end-to-end test specs)): The helper `editing` is declared, but no test calls it.

  Remove it, or use it in place of the URL parsing in `leaveFor`.

  Evidence: tests/e2e/specs/36-series-and-site-calendar.spec.js:54 declares `editing`. `grep -n editing` on the file finds only that line. The tests get the ID of the Event that is open from the editor's address, in `leaveFor` (lines 62-68).

## `publish`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#publish`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/duplicate-and-series/#fn-publish` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/duplicate-and-series.mdx`)

Presses Publish, then Publish again on the editor's check panel, and waits for both saves.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: "Duplicate on an Event with a sign-up, a limit and a photo…", twice
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.editor-header, .edit-post-header`: the button named exactly Publish
  - dom `.editor-post-publish-panel`: its own Publish button
  - global `wp.data`: `isSavingPost` and `isSavingMetaBoxes`
- Sends:
  - other `click on Publish, twice`: the editor saves the post, then posts the Details box to `post.php`

## `leaveFor`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#leaveFor`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/duplicate-and-series/#fn-leaveFor` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/duplicate-and-series.mdx`)

Presses a button that posts a form and lands on an Event's editor, and hands back that Event's ID.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: after each Duplicate or Unlink pressed in the Duplicate tests; and through `unlink`
- Called by:
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#unlink`
- Reads:
  - other `the tab's address`: `post` in `post.php?post=<id>&action=edit` after the redirect
- Sends:
  - http `POST /wp-admin/admin-post.php`: the form of the button it clicks (Duplicate or Unlink from this Series)

## `rows`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#rows`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/duplicate-and-series/#fn-rows` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/duplicate-and-series.mdx`)

Finds the rows of All events with a given title, in one view (and optionally one Series), on the first page of the view that has any.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the Duplicate tests that look at All events; and through `drafts`
- Called by:
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#drafts`
- Reads:
  - dom `table.widefat tbody tr`: those whose `td:nth-child(2) strong` holds the title
  - dom `.tablenav-pages a`: the Next link
- Sends:
  - http `GET /wp-admin/admin.php?page=cic-events&tab=events<query>`

## `drafts`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#drafts`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/duplicate-and-series/#fn-drafts` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/duplicate-and-series.mdx`)

Counts the rows in All events › Drafts with the guard test's title: any would be a copy that should not exist.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: "Duplicate and Unlink are POSTs with their own Event's nonce, for staff only", three times
- Calls:
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#rows`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Both of the test's Events are Published, so a Draft with the title can only be a copy.

## `seriesOf`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#seriesOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/duplicate-and-series/#fn-seriesOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/duplicate-and-series.mdx`)

Reads an Event's Series ID.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: "Duplicate and Unlink are POSTs with their own Event's nonce, for staff only", before and after the student's Unlink
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ series }`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/event-signups?id=<id>`: only its `series` is used

## `as`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#as`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/series-on-the-lists/#fn-as` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/series-on-the-lists.mdx`)

Opens a separate browser window signed in as a test account, and hands back the window and its tab.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the Series sign-up test (`student`), the Reviewer-copy test (`reviewer`) and the Expo-on-the-lists test (`student`)
- Calls:
  - `tests/e2e/helpers.js#login`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The caller closes the returned context.

## `series`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#series`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/series-on-the-lists/#fn-series` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/series-on-the-lists.mdx`)

Makes a Series of Published workshops: the first on one day, then a published copy of it on each other day.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the first six tests of "A Series on the lists"
- Calls:
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#event`
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#duplicate`
  - `tests/e2e/helpers.js#day`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The copies are meant to run 4 to 5 pm: it gives each copy those times, whatever `more` gave the first.

## `label`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#label`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/series-on-the-lists/#fn-label` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/series-on-the-lists.mdx`)

Writes the date `n` days from today the way the lists do, like "Feb 9".

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the tests of "A Series on the lists" that compare a list's dates
- Calls:
  - `tests/e2e/helpers.js#day`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The plugin writes a list date as US English "Mon D".

## `onType`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#onType`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/series-on-the-lists/#fn-onType` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/series-on-the-lists.mdx`)

Finds the entries with a title on an Event Type's list page.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the tests of "A Series on the lists" that read an Event Type's page
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#view .ev-list article.ev`: every entry holding the title

## `onAll`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#onAll`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/series-on-the-lists/#fn-onAll` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/series-on-the-lists.mdx`)

Finds the entries with a title on Fairs & Events, `/events/`.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the tests of "A Series on the lists" that read `/events/`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#ev-list article.ev`: every entry holding the title

## `datesOf`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#datesOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/series-on-the-lists/#fn-datesOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/series-on-the-lists.mdx`)

Reads the dates an entry lists, each as its text and the address it links to.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the tests of "A Series on the lists" that check an entry's dates
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.ev-dates a`: each link's text and full address, inside the entry

## `othersOf`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#othersOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/series-on-the-lists/#fn-othersOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/series-on-the-lists.mdx`)

Reads an Event page's Other dates, each as its text and the address it links to.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the tests of "A Series on the lists" that check an Event page's Other dates
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#view .ev-others li a`: each link's text and full address

## `unlink`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#unlink`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/series-on-the-lists/#fn-unlink` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/series-on-the-lists.mdx`)

Presses Unlink from this Series in an Event's Details box, and checks it lands back on the same Event.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: "an unlinked Event is its own entry again…" and the Reviewer-copy test
- Calls:
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#editor`
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#leaveFor`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#cic_event_details`: its button named "Unlink from this Series"
- Assumes:
  - The tab is signed in as staff.

## `chip`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#chip`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/series-on-the-lists/#fn-chip` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/series-on-the-lists.mdx`)

Finds one audience chip on Fairs & Events.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: "members for different audiences fold only within each audience…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `button[data-action=ev-aud][data-v="<v>"]`

## `clock`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#clock`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/series-on-the-lists/#fn-clock` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/series-on-the-lists.mdx`)

Writes a time in seconds as a Chicago clock time, like "4:00 PM".

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the Reviewer-copy test, through `times`
- Called by:
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#times`
- Assumes:
  - The runtime's `Intl` knows the `America/Chicago` time zone.

## `times`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#times`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/series-on-the-lists/#fn-times` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/series-on-the-lists.mdx`)

Reads the Slots each Reviewer of an Event's Review Event offers, as Chicago clock times.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the Reviewer-copy test, once per Event of the Series
- Calls:
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#rev`
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#clock`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `parseCal`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#parseCal`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/site-calendar/#fn-parseCal` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/site-calendar.mdx`)

Reads a calendar file's text the way a calendar app does, into the calendar's own lines and a list of entries.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the Add to calendar test, on the download; and through `calendar`
- Called by:
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#calendar`
- Assumes:
  - Lines end with CR LF: a bare line break stays inside a value.
  - Every line has a colon.

## `text`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#text`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/site-calendar/#fn-text` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/site-calendar.mdx`)

Undoes a calendar text value's escapes: `\,`, `\;`, `\\` and `\n`.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the tests of "The Site calendar" that compare a SUMMARY, LOCATION or DESCRIPTION
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `one`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#one`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/site-calendar/#fn-one` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/site-calendar.mdx`)

Hands back the values of one name in an entry, or in the calendar's own lines.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: nearly every check of "The Site calendar"; and through `byUid`
- Called by:
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#byUid`

## `calendar`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#calendar`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/site-calendar/#fn-calendar` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/site-calendar.mdx`)

Reads the Site calendar, or another calendar address, as anyone would, and hands back the response, its text and its entries.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: every test of "The Site calendar"
- Calls:
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#parseCal`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the response and its text`
- Sends:
  - http `GET /site-calendar.ics`: or the path given, such as `/?ci_calendar=1`; signed out

## `byUid`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#byUid`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/site-calendar/#fn-byUid` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/site-calendar.mdx`)

Finds the entries whose UID is a given one.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the tests of "The Site calendar" that look for one Event's entry
- Calls:
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#one`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `ymd`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#ymd`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/site-calendar/#fn-ymd` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/site-calendar.mdx`)

Writes the date `n` days from today as a calendar date value, like `20270209`.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: "a hostile title is one SUMMARY…" (all-day Events) and the Expo calendar test
- Calls:
  - `tests/e2e/helpers.js#day`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `utc`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#utc`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/site-calendar/#fn-utc` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/site-calendar.mdx`)

Turns a Chicago date and clock time into the calendar's UTC form, like `20270209T220000Z`.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the tests of "The Site calendar" that check a timed Event's DTSTART or DTEND
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The runtime's `Intl` knows the `America/Chicago` time zone.
  - The time is not in the hour that happens twice when the clocks go back (it would pick the summer offset).

## `unixUtc`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#unixUtc`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/site-calendar/#fn-unixUtc` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/site-calendar.mdx`)

Writes a time in seconds in the calendar's UTC form.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: the Expo calendar test, for its Review Event's start and end
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `stampMs`

- Id: `tests/e2e/specs/36-series-and-site-calendar.spec.js#stampMs`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendarspec/site-calendar/#fn-stampMs` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/36-series-and-site-calendar.spec/site-calendar.mdx`)

Reads a calendar UTC value back into milliseconds, so two stamps can be compared with the clock.

- Runs when:
  - test `tests/e2e/specs/36-series-and-site-calendar.spec.js`: "a hostile title is one SUMMARY…", on the cancel's and the restore's LAST-MODIFIED
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The value is in the form `YYYYMMDDTHHMMSSZ`.
