# tests/e2e/specs/34-event-sign-ups.spec.js

The first part of 34-event-sign-ups.spec.js. The file's shared helpers, then the tests of cancelling an Event (who is emailed, and only once), restoring one nobody was told about, and the guards on the Cancel, Restore and Delete permanently forms.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Documented: 40. With facts: 40.

## `event`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#event`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-event` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Makes an Event, or changes one, through the test site's `event` route, and fails the test unless the save went through.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: nearly every test of the file, to make Events and change them
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ id, key, url, slug, thumb, error }`: the route's answer; the request must have worked and `error` must be empty
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event`: the Event's fields as JSON
- Assumes:
  - The save goes through: it fails the test when the route answers an `error`.

## `signups`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#signups`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-signups` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Writes sign-up rows for an Event, or reads them back with whether the Event is Cancelled.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: nearly every test, to seed sign-up rows and read them back; and through `unchanged`
- Called by:
  - `tests/e2e/specs/34-event-sign-ups.spec.js#unchanged`
- Reads:
  - request `{ gone, cancelled, mailed, start, series, rows, all }`: the route's answer; the request must have worked
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event-signups`: with `rows`: writes them straight into the table
  - http `GET /wp-json/ci-e2e/v1/event-signups?id=<id>`: without `rows`

## `cancel`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#cancel`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-cancel` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Cancels an Event the way the confirmation screen's button does, and hands back what the plugin answered.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "cancel emails everyone who can be emailed…", "restoring an Event nobody was told about…", "a Past or Cancelled Event can be trashed…", "a Cancelled, a Past and a sign-up-off Event's page has no button", "a change of time or place to a Draft, a Past or a Cancelled Event emails nobody", the stale-list test and the day-before test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ mailed } or { error }`: not checked for success
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event-cancel`: runs `cic_event_cancel`; answers `{ mailed }` or `{ error }`

## `restore`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#restore`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-restore` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Restores a Cancelled Event the way its Restore button does.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "cancel emails everyone who can be emailed…", which expects the refusal `P7`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ ok } or { error }`: not checked for success
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event-restore`: runs `cic_event_restore`; answers `{ ok }` or `{ error }`

## `userId`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#userId`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-userId` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Looks up a test account's ID by its login.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "cancel emails everyone who can be emailed…", for `student` and `student2`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ id }`: 0 when there is no such account
- Sends:
  - http `GET /wp-json/ci-e2e/v1/user/<login>`

## `sent`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#sent`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-sent` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Sends the queued emails now, and hands back every caught email with one exact subject.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: the tests that check who got "Cancelled:", "Changed:" or "You’re in:"
- Calls:
  - `tests/e2e/helpers.js#runCron`
  - `tests/e2e/helpers.js#mail`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The mailbox was cleared before the action whose emails it counts.

## `listed`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#listed`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-listed` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Hands back the sign-up keys of every Event on the public list.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: many tests, to check whether an Event is on the public list; and through `unchanged`
- Called by:
  - `tests/e2e/specs/34-event-sign-ups.spec.js#unchanged`
- Reads:
  - request `the list of Events`: each entry's `id`, the Event's key
- Sends:
  - http `GET /wp-json/ci/v1/events`: the list the Events pages draw from

## `titlesIn`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#titlesIn`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-titlesIn` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Collects the titles in one view of Events › All events that hold a given word, across every page of the view.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "restoring an Event nobody was told about…", on the Cancelled and Upcoming views
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `table.widefat tbody tr td:nth-child(2) strong`: the titles of the rows holding the tag
  - dom `.tablenav-pages a`: the Next link
- Sends:
  - http `GET /wp-admin/admin.php?page=cic-events&tab=events&view=<view>`

## `rowIn`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#rowIn`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-rowIn` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Finds an Event's row in one view of All events, walking the view's pages until it is there.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "the confirmation names the Event and the people…", twice; and through `staffSees`
- Called by:
  - `tests/e2e/specs/34-event-sign-ups.spec.js#staffSees`
- Reads:
  - dom `table.widefat tbody tr`: the row whose `td:nth-child(2) strong` holds the title
  - dom `.tablenav-pages a`: the Next link
- Sends:
  - http `GET /wp-admin/admin.php?page=cic-events&tab=events&view=<view>`
- Assumes:
  - The Event is somewhere in the view: it fails the test otherwise.

## `staffSees`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#staffSees`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-staffSees` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Opens the staff Sign-ups screen for an Event from its row in All events, and hands back the email address of each person it lists.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "a student signs up from the Event's page…" and "moving the start to another day…"
- Calls:
  - `tests/e2e/specs/34-event-sign-ups.spec.js#rowIn`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `td:nth-child(5) a`: the Sign-ups link on the Event's row
  - dom `table.cic-people tbody tr .description`: each person's line; the address is the part after the last " · "
  - dom `h2`: the Event's title, as a level-2 heading
- Sends:
  - http `GET the staff Sign-ups screen`: by clicking the link in the row's fifth cell
- Assumes:
  - The tab is signed in as staff.
  - The Event is in the Upcoming view.

## `account`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#account`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-account` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Opens a student's account page on its Events tab, and hands back each upcoming sign-up's title, time and place as the page shows them.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "moving the start to another day…", "a new title emails nobody…" and "the confirmation names the Event and the people…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.ac-item`: those holding `[data-ac=ev-cancel]`: their `h3`, `.eyebrow` and `p.muted`
  - dom `heading "Your sign-ups"`
- Sends:
  - http `GET /account/?at=<now>#events`: a new `at` each time, to force a fresh load
- Assumes:
  - The tab is signed in as a student.

## `dayName`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#dayName`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-dayName` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Writes a date as the sign-up emails and the account word a day, like "Friday, November 27".

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "moving the start to another day…", for the email and the account
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The plugin words a sign-up's day as US English "Weekday, Month D".

## `nonceOf`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#nonceOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-nonceOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Gets a real nonce for one form and one Event, for whoever is signed in on a tab.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "Cancel, Restore and Delete permanently need their own Event's nonce, and staff"
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ nonce }`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/nonce?action=cic_event_<act>_<id>`: with the tab's `X-WP-Nonce`, so the nonce is made for that person

## `target`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#target`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-target` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Picks which Event a form is sent for: `binned`, the Event in the Trash, for Delete permanently, and `e`, the test's main Event, for Cancel and Restore.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "Cancel, Restore and Delete permanently need their own Event's nonce, and staff", directly and through `post`
- Called by:
  - `tests/e2e/specs/34-event-sign-ups.spec.js#post`
- Assumes:
  - `binned` is in the Trash and `e` is Published and not Cancelled.

Known quirks:

- **question, open** (`spec34-restore-attempts-aimed-at-live-event`, found batch 8b (Checking & shipping: the end-to-end test specs)): In the nonce and permission test, the restore attempts are aimed at an Event that is not Cancelled. So `unchanged` can't catch a restore that got past the guards. Only the 403 and 500 status checks guard that part of the test.

  Cancel a second Event first, with nobody signed up, and aim the restore attempts at it. Then a restore that got through would bring that Event back, and `unchanged` would fail.

  Evidence: tests/e2e/specs/34-event-sign-ups.spec.js:129-167. `target` (line 138) sends Cancel and Restore to `e`, which is Published and never cancelled. careers-industry-core/inc/events/lifecycle.php `cic_event_restore` (line 320 onward) refuses an Event that is not Cancelled with "This Event is not Cancelled." and changes nothing. So `unchanged` (lines 140-146), which checks that `e` is not Cancelled and is still listed, passes whether the restore handler's nonce check and capability check held or not. A cancel or delete that got through would change `e` or `binned`. A restore that got through would change nothing.

## `post`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#post`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-post` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Sends one of the three staff forms by hand, with a chosen nonce, and hands back the response without following its redirect.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "Cancel, Restore and Delete permanently need their own Event's nonce, and staff", six times
- Calls:
  - `tests/e2e/specs/34-event-sign-ups.spec.js#target`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin-post.php`: a form with `action=cic_event_<act>`, `id` and `_wpnonce`; redirects not followed

## `unchanged`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#unchanged`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancel-and-restore/#fn-unchanged` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancel-and-restore.mdx`)

Checks that none of the forms did anything: the Event exists, isn't Cancelled and is listed, and the Event in the Trash still exists.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "Cancel, Restore and Delete permanently need their own Event's nonce, and staff", after each round
- Calls:
  - `tests/e2e/specs/34-event-sign-ups.spec.js#signups`
  - `tests/e2e/specs/34-event-sign-ups.spec.js#listed`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `workshop~3`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#workshop~3`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancelling-from-the-list/#fn-workshop~3` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancelling-from-the-list.mdx`)

The body for a workshop five days away, 4 to 5 pm in Room 145, with any field replaced or added.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "a sign-up is decided by the Event, not by a list cached before…"
- Calls:
  - `tests/e2e/helpers.js#day`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `signUp~2`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#signUp~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/cancelling-from-the-list/#fn-signUp~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/cancelling-from-the-list.mdx`)

Sends the plugin's own sign-up request as `student3`, for an Event key and a start time.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "a sign-up is decided by the Event, not by a list cached before…", four times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/signups`: as `student3`, with `X-WP-Nonce`; `{ key, ts }` and optionally `cancel`

## `as~2`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#as~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/changing-an-event/#fn-as~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/changing-an-event.mdx`)

Opens a separate browser window signed in as a test account: this group's copy of `as`.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "moving the start to another day…" and "a new title emails nobody…", as `student`; "a full Event puts the next person on the waitlist…", as `student` and `student2`
- Calls:
  - `tests/e2e/helpers.js#login`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The caller closes the returned context.

## `openDetails`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#openDetails`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/changing-an-event/#fn-openDetails` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/changing-an-event.mdx`)

Opens an Event in the block editor with the Details box showing.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "moving the start to another day…", "turning sign-up off…", "when the sign-ups cannot be moved…" and "the Details box links to the Event’s own sign-ups…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `wp.data`: `core/editor`'s current post ID, in the tab
  - dom `#cic-ev-date`: whether the Details box shows
  - dom `button named "Meta Boxes"`: the toggle of a newer editor's folded pane
- Writes:
  - other `welcomeGuide`: the block editor's `core/edit-post` preference, set to false
- Sends:
  - http `GET /wp-admin/post.php?post=<id>&action=edit`

## `save`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#save`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/changing-an-event/#fn-save` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/changing-an-event.mdx`)

Presses Update (or Save) in the block editor and waits for both of its saves: the post, then the Details box.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "moving the start to another day…", "turning sign-up off…" and "when the sign-ups cannot be moved…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.editor-header, .edit-post-header`: the button named exactly Update or Save
  - global `wp.data`: `isSavingPost` and `isSavingMetaBoxes`
- Sends:
  - other `click on Update or Save`: the editor saves the post, then posts the Details box to `post.php`

## `row`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#row`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/changing-an-event/#fn-row` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/changing-an-event.mdx`)

Finds one Event's entry in the list's REST answer, by its key.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "moving the start to another day…", "turning sign-up off…" and "when the sign-ups cannot be moved…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the list of Events`: the entry whose `id` is the key
- Sends:
  - http `GET /wp-json/ci/v1/events`

## `workshop~2`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#workshop~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/changing-an-event/#fn-workshop~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/changing-an-event.mdx`)

The body for a workshop five days away, 4 to 5 pm in Room 145, with any field replaced or added.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: every Event of "Changing an Event people signed up for"
- Calls:
  - `tests/e2e/helpers.js#day`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `signUp`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#signUp`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/changing-an-event/#fn-signUp` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/changing-an-event.mdx`)

Signs one person up for the waitlist test's Event, or cancels, the way the Sign up button does, and hands back that person's row for the Event from their own list.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "a full Event puts the next person on the waitlist…", five times (once in its `finally`)
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `list`: the answer's own list of the person's live sign-ups; the row for the test's Event and start is handed back, or `undefined`
- Sends:
  - http `POST /wp-json/ci/v1/signups`: from the person's own browser, with `X-WP-Nonce`; `{ key, ts }` and optionally `cancel`; the answer must be a success
- Assumes:
  - The test's Event `e` and its `start` are set before it is called.

## `save~2`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#save~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/changing-an-event/#fn-save~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/changing-an-event.mdx`)

Saves an Event through the test site's `event` route and hands back only what the save refused.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "a Past Event people were signed up for cannot be given a date to come…", five times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ error }`: handed back whatever it holds
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event`: its answer's `error` is handed back unchecked

## `P5`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#P5`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/leaving-published/#fn-P5` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/leaving-published.mdx`)

Writes the refusal staff read when an Event with people signed up would leave Published, for a given number of people.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "every door out of Published…", always as `P5(2)`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The plugin's sentence (`cic_event_guard`) reads word for word the same.

## `rest`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#rest`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/leaving-published/#fn-rest` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/leaving-published.mdx`)

Sends a REST request with a signed-in tab's sign-in and nonce, and hands back the status and the answer.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: every test of "Leaving Published, and deleting for good"
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the status and the JSON answer`
- Sends:
  - http `<method> /wp-json<path>`: from `page.request`, with `X-WP-Nonce`
- Assumes:
  - The answer is JSON.

## `openEditor`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#openEditor`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/leaving-published/#fn-openEditor` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/leaving-published.mdx`)

Opens an Event in the block editor and waits until the editor knows which post it holds.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "every door out of Published…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `wp.data`: `core/editor`'s current post ID, in the tab
- Writes:
  - other `welcomeGuide`: the block editor's `core/edit-post` preference, set to false
- Sends:
  - http `GET /wp-admin/post.php?post=<id>&action=edit`

## `saved`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#saved`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/leaving-published/#fn-saved` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/leaving-published.mdx`)

Waits until the block editor has finished saving the post and the boxes under it.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "every door out of Published…", after each save in the editor
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `wp.data`: `isSavingPost` and `isSavingMetaBoxes`, in the tab

## `trashList`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#trashList`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/leaving-published/#fn-trashList` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/leaving-published.mdx`)

Opens the Trash list of Events in the dashboard.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "a Past or Cancelled Event can be trashed…", "Empty Trash keeps an Event…" and "a bulk Delete Permanently…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-admin/edit.php?post_type=ci_event&post_status=trash`

## `as`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#as`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/sign-up-on-the-page/#fn-as` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/sign-up-on-the-page.mdx`)

Opens a separate browser window signed in as a test account, and hands back the window and its tab.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: the three tests of "Sign up on the Event page"
- Calls:
  - `tests/e2e/helpers.js#login`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The caller closes the returned context.

## `workshop`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#workshop`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/sign-up-on-the-page/#fn-workshop` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/sign-up-on-the-page.mdx`)

The body for a workshop four days away, 4 to 5 pm in Room 145, with any field replaced or added.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: every Event of "Sign up on the Event page"
- Calls:
  - `tests/e2e/helpers.js#day`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `mount`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#mount`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/sign-up-on-the-page/#fn-mount` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/sign-up-on-the-page.mdx`)

Finds the sign-up paragraph on an Event's page.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: the three tests of "Sign up on the Event page"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#view.ci-event [data-ev-signup]`

## `inList`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#inList`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/sign-up-on-the-page/#fn-inList` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/sign-up-on-the-page.mdx`)

Finds an Event's entry on a list page by its title.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "a student signs up from the Event's page…" and "a signed-out visitor sees…", on `/events/workshops/`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#view article.ev`: the first holding the title

## `signInLink`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#signInLink`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/sign-up-on-the-page/#fn-signInLink` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/sign-up-on-the-page.mdx`)

Finds the "Sign in to sign up" link inside part of a page.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "a signed-out visitor sees…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `a`: holding "Sign in to sign up", inside the given part of the page

## `setLive`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#setLive`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/sign-up-on-the-page/#fn-setLive` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/sign-up-on-the-page.mdx`)

Turns accounts on for everyone, or back to preview, through Settings › Accounts, as the Administrator.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: "a signed-out visitor sees…": on, then off in its `finally` block
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `input[name="cic_acct[live]"]`
- Writes:
  - option `cic_acct`: its `live` key, through the Accounts settings form
- Sends:
  - http `GET /wp-admin/admin.php?page=cic-settings&tab=accounts`
  - http `POST /wp-admin/options.php`: the settings form, through its first submit button
- Assumes:
  - Accounts were in preview before the test (the test site's own state): it turns them off again at the end.

## `workshop~4`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#workshop~4`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/the-day-before/#fn-workshop~4` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/the-day-before.mdx`)

The body for a workshop tomorrow, 4 to 5 pm in Room 145, with any field replaced or added.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: the four Events of the day-before test
- Calls:
  - `tests/e2e/helpers.js#day`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `remind`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#remind`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/the-day-before/#fn-remind` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/the-day-before.mdx`)

Runs the day-before reminder now, with the "Event reminders" setting on or off for that run only.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: the day-before test, three times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ was }`: whether the setting was on before the run; the request must have worked
- Sends:
  - http `POST /wp-json/ci-e2e/v1/signup-reminders`: `{ on }`; runs `cic_signup_queue_reminders` with the setting on or off for that run

## `told`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#told`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/the-day-before/#fn-told` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/the-day-before.mdx`)

Sends the queued emails, and hands back who got each of a list of subjects.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: the day-before test, after each run
- Calls:
  - `tests/e2e/helpers.js#runCron`
  - `tests/e2e/helpers.js#mail`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The mailbox was cleared before the run whose emails it counts.

## `testRow`

- Id: `tests/e2e/specs/34-event-sign-ups.spec.js#testRow`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-upsspec/the-day-before/#fn-testRow` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/34-event-sign-ups.spec/the-day-before.mdx`)

Writes `student3`'s row for the plugin's test Event, with a given status.

- Runs when:
  - test `tests/e2e/specs/34-event-sign-ups.spec.js`: the day-before test: `confirmed` before the runs, `cancelled` in its `finally` block
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event-signups`: `{ test: true, rows }`: `student3`'s row for the plugin's test Event, at `before`
