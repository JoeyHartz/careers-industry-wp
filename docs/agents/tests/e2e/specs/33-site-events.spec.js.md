# tests/e2e/specs/33-site-events.spec.js

The end-to-end tests of Events made on the site. Staff make and publish them in the block editor, each has its own page under its Event Type's page, the lists read them, Drafts and password-protected Events stay private, and addresses keep working when the title, date or type changes.

An Event is made and kept on the site, and each has its own page. This file holds the end-to-end tests of that: staff making Events in wp-admin, what an Event's page shows, where its address is and how the address follows a new title, date or Event Type, what the lists show, and the staff screen All events. Its first comment says the same, and adds how the tests make their Events: through the test site's helper route, which uses the Details box's own save, unless a test says "in wp-admin".

Page: `/codebase/checking-and-shipping/tests/e2e/specs/33-site-eventsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/33-site-events.spec.mdx`)

Documented: 13. With facts: 13.

## `event`

- Id: `tests/e2e/specs/33-site-events.spec.js#event`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/33-site-eventsspec/#fn-event` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/33-site-events.spec.mdx`)

Makes an Event, or changes one when given its ID, through the test site's helper route, and hands back what the test needs to know about it.

- Runs when:
  - test `tests/e2e/specs/33-site-events.spec.js`: almost every test, once for each Event it makes or changes
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ id, key, url, slug, thumb, error }`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event`: the Event's fields as JSON, with `id` to change one

Known quirks:

- **dead-code, open** (`spec33-draft-slug-guards-never-run`, found batch 8b (Checking & shipping: the end-to-end test specs)): The check guarded by `if (draft.slug)` in 'a Draft is not public', and the slug addresses guarded by `if (ev.slug)` for the never-Published Draft in 'a signed-in account that is not staff gets nothing of a Draft', never run: a Draft made by the helper has an empty slug.

  So 'a Draft is not public' never checks /?ci_event=<slug> for a never-Published Draft, and the student test tries the slug addresses only for the once-Published Event. The guards make the test pass silently instead of checking anything. Either give the Draft a post_name in the helper, or drop the guarded lines.

  Evidence: tests/e2e/specs/33-site-events.spec.js:274,307; tests/e2e/mu-plugins/ci-e2e.php:776-814 (wp_insert_post with status draft leaves post_name empty, and the route answers 'slug' => post_name); careers-industry-core/inc/events/store.php:251-256 (cic_event_upkeep_slug sets an address only for a Published Event)

## `workshop`

- Id: `tests/e2e/specs/33-site-events.spec.js#workshop`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/33-site-eventsspec/#fn-workshop` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/33-site-events.spec.mdx`)

Builds the body of a typical workshop for `event`: tomorrow, 16:00 to 17:00, in Art & Design Building, Room 145, with anything given laid on top.

- Runs when:
  - test `tests/e2e/specs/33-site-events.spec.js`: the tests that make an ordinary workshop
- Calls:
  - `tests/e2e/helpers.js#day`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `pathOf`

- Id: `tests/e2e/specs/33-site-events.spec.js#pathOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/33-site-eventsspec/#fn-pathOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/33-site-events.spec.mdx`)

Takes a full address and keeps only its path, like `/events/workshops/resume-clinic-2027-02-09/`.

- Runs when:
  - test `tests/e2e/specs/33-site-events.spec.js`: the tests that compare addresses
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `head`

- Id: `tests/e2e/specs/33-site-events.spec.js#head`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/33-site-eventsspec/#fn-head` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/33-site-events.spec.mdx`)

Asks for an address without following a redirect, and hands back its status code and where it points.

- Runs when:
  - test `tests/e2e/specs/33-site-events.spec.js`: "a refused edit of a Published Event", "a retitled Event's old address redirects" and "a retyped Event's old address redirects"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the status and the `Location` header`
- Sends:
  - http `GET <url>`: without following redirects

## `listed`

- Id: `tests/e2e/specs/33-site-events.spec.js#listed`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/33-site-eventsspec/#fn-listed` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/33-site-events.spec.mdx`)

Reads the public list of upcoming Events, the one the site's lists draw from.

- Runs when:
  - test `tests/e2e/specs/33-site-events.spec.js`: the tests that check whether an Event is listed, or what its row says
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the list of upcoming Events`
- Sends:
  - http `GET /wp-json/ci/v1/events`

## `as`

- Id: `tests/e2e/specs/33-site-events.spec.js#as`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/33-site-eventsspec/#fn-as` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/33-site-events.spec.mdx`)

Opens a new, separate browser window and signs one test person in there.

- Runs when:
  - test `tests/e2e/specs/33-site-events.spec.js`: the student and staff checks that need a window of their own, and through `signUp`
- Calls:
  - `tests/e2e/helpers.js#login`
- Called by:
  - `tests/e2e/specs/33-site-events.spec.js#signUp`

## `newEventEditor`

- Id: `tests/e2e/specs/33-site-events.spec.js#newEventEditor`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/33-site-eventsspec/#fn-newEventEditor` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/33-site-events.spec.mdx`)

Opens the block editor for a new Event and makes sure the Details box can be seen.

- Runs when:
  - test `tests/e2e/specs/33-site-events.spec.js`: "staff create and publish an Event in wp-admin" and "publishing an Event with no date keeps it a Draft"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `window.wp.data`: the editor's current post ID
  - dom `#cic-ev-date`
- Writes:
  - other `the block editor preference core/edit-post welcomeGuide`: set to false
- Sends:
  - http `GET /wp-admin/post-new.php?post_type=ci_event`

## `publish`

- Id: `tests/e2e/specs/33-site-events.spec.js#publish`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/33-site-eventsspec/#fn-publish` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/33-site-events.spec.mdx`)

Presses Publish in the block editor, then Publish again on the check panel, and waits until both saves have finished.

- Runs when:
  - test `tests/e2e/specs/33-site-events.spec.js`: the first two tests of "Making Events"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.editor-header, .edit-post-header, .editor-post-publish-panel`: the two Publish buttons
  - dom `window.wp.data`: whether the post or the boxes are saving

## `save`

- Id: `tests/e2e/specs/33-site-events.spec.js#save`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/33-site-eventsspec/#fn-save` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/33-site-events.spec.mdx`)

Presses Update (or Save) in the block editor and waits until the post and the Details box have both been saved.

- Runs when:
  - test `tests/e2e/specs/33-site-events.spec.js`: "a refused edit of a Published Event", twice
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.editor-header, .edit-post-header`: the Update or Save button
  - dom `window.wp.data`: whether the post or the boxes are saving

## `nothing`

- Id: `tests/e2e/specs/33-site-events.spec.js#nothing`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/33-site-eventsspec/#fn-nothing` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/33-site-events.spec.mdx`)

Asks for one address as the signed-in student and checks it was refused, then hands back the answer's text.

- Runs when:
  - test `tests/e2e/specs/33-site-events.spec.js`: "a signed-in account that is not staff gets nothing of a Draft", once for each address
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the final status and the answer's text`
- Sends:
  - http `GET <path>`: as the signed-in student, following redirects; must answer 401, 403 or 404

## `signUp`

- Id: `tests/e2e/specs/33-site-events.spec.js#signUp`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/33-site-eventsspec/#fn-signUp` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/33-site-events.spec.mdx`)

Signs one student in, presses the Event's Sign up button on the Workshops page, and checks what the button then says.

- Runs when:
  - test `tests/e2e/specs/33-site-events.spec.js`: "sign-up from the list respects the Event's limit", for `student` and `student2`
- Calls:
  - `tests/e2e/specs/33-site-events.spec.js#as`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#view article.ev [data-action=ev-signup]`: the Event's Sign up button and its words
- Sends:
  - http `GET /events/workshops/`
  - http `POST /wp-json/ci/v1/signups`: sent by the theme's script when the button is pressed

## `rows`

- Id: `tests/e2e/specs/33-site-events.spec.js#rows`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/33-site-eventsspec/#fn-rows` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/33-site-events.spec.mdx`)

Finds the rows of the All events table that belong to this test, by the word its titles share.

- Runs when:
  - test `tests/e2e/specs/33-site-events.spec.js`: "All events: the filters, the Trash link, and Restore", through `titles` and to check the Draft row
- Called by:
  - `tests/e2e/specs/33-site-events.spec.js#titles`
- Reads:
  - dom `table.widefat tbody tr`: the rows whose text holds the test's word

## `titles`

- Id: `tests/e2e/specs/33-site-events.spec.js#titles`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/33-site-eventsspec/#fn-titles` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/33-site-events.spec.mdx`)

Reads the titles of this test's rows from every page of All events, sorted, and goes back to the page it started on.

- Runs when:
  - test `tests/e2e/specs/33-site-events.spec.js`: "All events: the filters, the Trash link, and Restore", six times
- Calls:
  - `tests/e2e/specs/33-site-events.spec.js#rows`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `td:nth-child(2) strong`: each row's title
  - dom `.tablenav-pages a`: the Next link
- Sends:
  - http `GET the next page of All events`: by clicking Next, then back to the first
