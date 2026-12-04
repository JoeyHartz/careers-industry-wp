# tests/e2e/specs/35-review-events-on-events.spec.js

The third part of 35-review-events-on-events.spec.js. Tests that cancelling an Event with booking tells its people once through the reviews code, that a busy Review Event stops the cancel, that a closed Event's Review Event takes nothing from the public, that the Event can't leave Published, and that deleting for good leaves nothing behind.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/cancel-guards-and-delete/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/cancel-guards-and-delete.mdx`)

Documented: 22. With facts: 22.

## `GUARD`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#GUARD`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/cancel-guards-and-delete/#fn-GUARD` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/cancel-guards-and-delete.mdx`)

Writes the sentence that refuses taking an Event with booking out of Published, for a given number of people.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: "leaving Published is refused with the sentence about the Review Event's people"
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cancelEvent`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#cancelEvent`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/cancel-guards-and-delete/#fn-cancelEvent` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/cancel-guards-and-delete.mdx`)

Cancels an Event the way the confirmation screen's button does, and hands back what the plugin answered.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: the cancel, guard and delete tests, and the later tests that need a Cancelled Event
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ mailed } or { error }`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event-cancel`: `{ id }`; the route runs `cic_event_cancel`

Known quirks:

- **question, open** (`spec35-cancel-order-unobserved`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test titled "cancelling … cancels the Review Event first …" only checks the end state (Review Event, session and Event all Cancelled), so it cannot tell whether the Review Event was cancelled before the sign-ups were closed.

  `cic_event_cancel` does ask for the `event_cancelled` Session Change before closing sign-ups, and refuses the whole cancel when that fails (the busy-cancel test proves the refusal). The ordering claim in the title is not observed by any check; the page describes what the test proves.

  Evidence: tests/e2e/specs/35-review-events-on-events.spec.js:342 (title), :352-356 (end-state checks only); careers-industry-core/inc/events/lifecycle.php cic_event_cancel: `cic_rev_change( 'event_cancelled', … )` before the `UPDATE … SET status = 'closed'`.

## `restoreEvent`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#restoreEvent`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/cancel-guards-and-delete/#fn-restoreEvent` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/cancel-guards-and-delete.mdx`)

Restores a Cancelled Event the way its Restore button does.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: the tests that expect Restore to be refused, and "a Cancelled, Draft or trashed Event's Review Event…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ ok: true } or { error }`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event-restore`: `{ id }`; the route runs `cic_event_restore`

## `rest`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#rest`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/cancel-guards-and-delete/#fn-rest` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/cancel-guards-and-delete.mdx`)

Sends a REST request as the signed-in tab, with its nonce, and hands back the status and the answer.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: for REST requests as a signed-in student or staff, in every group but "The Review Event follows its Event" and "Staff screens"
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by:
  - `tests/e2e/specs/35-review-events-on-events.spec.js#publicly`
  - `tests/e2e/specs/35-review-events-on-events.spec.js#timesOf`
- Reads:
  - request `the status and the JSON body`
- Sends:
  - http `<method> /wp-json<path>`: with the tab's sign-in, the header `X-WP-Nonce` and `data` as the body

## `publicly`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#publicly`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/cancel-guards-and-delete/#fn-publicly` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/cancel-guards-and-delete.mdx`)

Tries everything the public can do with an Event's Review Event and hands back one status for each, so a test can compare the whole picture at once.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: "a Cancelled, Draft or trashed Event's Review Event takes no booking…", six times
- Calls:
  - `tests/e2e/specs/35-review-events-on-events.spec.js#rev`
  - `tests/e2e/specs/35-review-events-on-events.spec.js#rest`
  - `tests/e2e/helpers.js#uniq`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `each answer's status, and the booking's message`
- Sends:
  - http `GET /wp-json/ci/v1/reviews/event-<Event ID>`: signed out
  - http `POST /wp-json/ci/v1/reviews/<id>/book`: as the student, with a Reviewer ID that does not exist
  - http `POST /wp-json/ci/v1/reviews/<id>/waitlist`: as the student; when it answers 200, a DELETE to the same address follows
  - http `POST /wp-json/ci/v1/reviews/<id>/reviewers`: signed out, a Reviewer "Nadia Nope" with a new example.com address
  - http `GET /events/portfolio-reviews/event-<Event ID>/`: without following redirects
  - http `GET <the Event's address>`: without following redirects

## `make`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#make`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/cancel-guards-and-delete/#fn-make` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/cancel-guards-and-delete.mdx`)

Makes a Portfolio Reviews Event with booking three days away, with a new title made from the word given.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: "a Cancelled, Draft or trashed Event's Review Event takes no booking…", for the Draft and the Cancelled Event
- Calls:
  - `tests/e2e/specs/35-review-events-on-events.spec.js#event`
  - `tests/e2e/specs/35-review-events-on-events.spec.js#reviews`
  - `tests/e2e/helpers.js#uniq`
  - `tests/e2e/helpers.js#day`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `chicago`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#chicago`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/following-the-event/#fn-chicago` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/following-the-event.mdx`)

Turns a moment, in seconds, into the date and the time Chicago's clocks show, like `['2027-02-09', '10:20']`.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: wherever a test compares a Slot, a session or a Review Event's start with a date and time of day
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `flushQueue`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#flushQueue`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/following-the-event/#fn-flushQueue` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/following-the-event.mdx`)

Sends every email waiting in the plugin's mail queue now, so the test can read them.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: before a test clears the mailbox and before it reads what a change sent
- Calls:
  - `tests/e2e/helpers.js#runCron`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/cron/cic_acct_mailq`: through `runCron`

## `about`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#about`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/following-the-event/#fn-about` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/following-the-event.mdx`)

Picks, from the caught emails, those to `student` or that name a given title.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: to check nobody was emailed about an Event, and to find the cancel emails
- Calls:
  - `tests/e2e/helpers.js#mail`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `kept`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#kept`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/following-the-event/#fn-kept` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/following-the-event.mdx`)

Checks that the Event and its Review Event still have their old time and place, and that the booking is where it was.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: "while its Review Event is busy, the save puts the time and place back…", after each refused save
- Calls:
  - `tests/e2e/specs/35-review-events-on-events.spec.js#rev`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the public list of Events`: the Event's entry, found by its key
- Sends:
  - http `GET /wp-json/ci/v1/events`

## `save`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#save`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/owning-the-review-event/#fn-save` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/owning-the-review-event.mdx`)

Saves an Event through the test site's `event` route and hands back what the route answered, a refusal included.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: through `event`, and directly in the tests that expect a save to be refused
- Called by:
  - `tests/e2e/specs/35-review-events-on-events.spec.js#event`
- Reads:
  - request `{ id, key, url, slug, thumb, error }`: the route's answer; fails the test unless the request worked
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event`: the Event's fields as JSON, with `id` to change one

## `event`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#event`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/owning-the-review-event/#fn-event` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/owning-the-review-event.mdx`)

Saves an Event that must go through: it fails the test if the plugin refused the save.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: almost every test, for each Event it makes or changes
- Calls:
  - `tests/e2e/specs/35-review-events-on-events.spec.js#save`
- Called by:
  - `tests/e2e/specs/35-review-events-on-events.spec.js#make`
- Assumes:
  - The save is meant to go through: a refusal (`error` not empty) fails the test.

## `rev`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#rev`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/owning-the-review-event/#fn-rev` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/owning-the-review-event.mdx`)

Reads everything about an Event's Review Event from the test site: its row, counts, Reviewers, Review Sessions and whether it is open to the public.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: almost every test, before and after each change
- Called by:
  - `tests/e2e/specs/35-review-events-on-events.spec.js#kept`
  - `tests/e2e/specs/35-review-events-on-events.spec.js#publicly`
- Reads:
  - request `{ key, row, counts, reviewers, sessions, live, dates }`: not checked for success
- Sends:
  - http `GET /wp-json/ci-e2e/v1/event-rev?id=<Event ID>`

## `carried`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#carried`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/owning-the-review-event/#fn-carried` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/owning-the-review-event.mdx`)

Counts the rows, in every reviews table, that carry a Review Event's ID, so a test can see that nothing was copied or left behind.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: the tests that make, remove, move or delete a Review Event
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ events, reviewers, sessions, waitlist, answers, all }`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/rev-counts?event=<Review Event ID>`: callers may append `&sessions=<id>`

## `reviews`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#reviews`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/owning-the-review-event/#fn-reviews` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/owning-the-review-event.mdx`)

Builds the fields of a Portfolio Reviews Event two weeks away, 10:00 to 14:00 in Art and Design 145, with any other fields laid on top.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: as the body of almost every Event the file makes, and through `make`
- Calls:
  - `tests/e2e/helpers.js#day`
- Called by:
  - `tests/e2e/specs/35-review-events-on-events.spec.js#make`

Known quirks:

- **question, open** (`spec35-booking-replaces-signup-unchecked`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "publishing with booking makes the Review Event, keyed by the Event; booking replaces sign-up" sends `signup: '1'` and `cap: '12'` but never checks that sign-up or the limit were turned off, so the "booking replaces sign-up" half of its title is untested there.

  The product does do it: `cic_event_clean` sets `signup` to 0 and `cap` to 0 whenever booking is on. Only the page test in the same file (no Sign up button on the Event's page) covers it indirectly. A check of the saved facts, or of the Details box, would pin the rule where the title claims it. The unit is the helper that builds the test's Event, since test bodies have no unit of their own.

  Evidence: tests/e2e/specs/35-review-events-on-events.spec.js:32 (title), :34 `reviews(t, { booking: '1', signup: '1', cap: '12' })`, :35-45 (no check of signup or cap); careers-industry-core/inc/events/rules.php:80-81 `'signup' => ! $book && …`, `'cap' => $book ? 0 : …`.

## `signedIn`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#signedIn`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/page-and-lists/#fn-signedIn` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/page-and-lists.mdx`)

Opens a browser window of its own, with its own cookies, and signs a test account in there.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: the tests of "The Event's page and the lists" that need a student or admin beside the test's tab
- Calls:
  - `tests/e2e/helpers.js#login`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The caller closes the returned context.

## `timesOf`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#timesOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/page-and-lists/#fn-timesOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/page-and-lists.mdx`)

Lists the open times a student is offered for an Event's Review Event, read from its page data rather than from the page.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: "a student books and cancels a Slot…" and "two Review Events' pages…"
- Calls:
  - `tests/e2e/specs/35-review-events-on-events.spec.js#rest`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `each Reviewer's `times` labels`
- Sends:
  - http `GET /wp-json/ci/v1/reviews/event-<Event ID>`: through `rest`, as the signed-in tab

## `shown`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#shown`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/page-and-lists/#fn-shown` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/page-and-lists.mdx`)

Waits for the Reviewers to appear on the page, then reads the text of every time button shown.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: "two Review Events' pages visited one after the other…", once on each page
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.rev-reviewer .rev-time`: the text of each time button, after the first `.rev-reviewer` is visible

## `moveExpo`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#moveExpo`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/page-and-lists/#fn-moveExpo` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/page-and-lists.mdx`)

Moves the Expo by some days on its staff screen, then checks its Review Event followed, and hands back the Review Event's row.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: "the Expo's Review Event answers at its new-form address…": a day forward, and a day back in its `finally` block
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#expo-date`
  - dom `.notice-success`: must say "Saved."
  - request `the Expo's public start and end, and its Review Event row`
- Writes:
  - dom `#expo-date`: the date moved by `days`
- Sends:
  - http `GET /wp-admin/admin.php?page=cic-events&tab=expo&expo=<id>`
  - http `POST the Expo screen's form`: by pressing Save details
  - http `GET /wp-json/ci/v1/expo`
  - http `GET /wp-json/ci-e2e/v1/expo-review`

## `editLink`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#editLink`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/staff-screens/#fn-editLink` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/staff-screens.mdx`)

Makes a pattern that matches the address of an Event's edit screen, for checking where an "Edit the Event" link goes.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: the tests that check an "Edit the Event" link
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `detailsBox`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#detailsBox`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/staff-screens/#fn-detailsBox` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/staff-screens.mdx`)

Waits for the block editor to load and makes sure the Event's Details box is open and showing.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: "Add a Review Event opens a new Event…" and the end-to-end test, twice each
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `window.wp.data`: whether the editor knows the post's ID
  - dom `#cic-ev-date`
  - dom `the "Meta Boxes" button`: pressed when the box is folded away
- Writes:
  - other `the block editor preference core/edit-post welcomeGuide`: set to false

## `forge`

- Id: `tests/e2e/specs/35-review-events-on-events.spec.js#forge`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-eventsspec/staff-screens/#fn-forge` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/35-review-events-on-events.spec/staff-screens.mdx`)

Sends the Review Event screen a form it doesn't offer, with a nonce that is otherwise valid, and checks the answer is the refusal.

- Runs when:
  - test `tests/e2e/specs/35-review-events-on-events.spec.js`: "an Event's Review Event screen has no time, place or cancel controls…", for `cancel_event` and `shift`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the HTML it ends on`: must hold the `OWNS` error notice
- Sends:
  - http `GET /wp-json/ci-e2e/v1/nonce?action=cic_rev_<what>`: as the signed-in tab, with `X-WP-Nonce`
  - http `POST /wp-admin/admin.php?page=cic-events&tab=reviews&ev=<id>`: a form with `_wpnonce`, `cic_rev_do` and `ev`, following the redirect
