# tests/e2e/specs/22-portfolio-reviews.spec.js

The fourth part of 22-portfolio-reviews.spec.js. The tests of a student filtering, booking, editing and cancelling a Review Session, two students racing for one time, a Reviewer opening the portfolio, a Reviewer withdrawing, and the waitlist.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/booking/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/booking.mdx`)

Documented: 47. With facts: 47.

## `nonceOf`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#nonceOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/booking/#fn-nonceOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/booking.mdx`)

Reads a REST nonce for whoever the tab is signed in as.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the `who` helpers, "the generic sign-up refuses a Review Event" (before its declaration, which works because no test runs until the file has loaded), and many REST calls from the Booking group to the end of the file
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by:
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#who`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#who~2`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#who~3`

Known quirks:

- **comment-mismatch, open** (`spec22-edit-until-start-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test named "a student edits what they share, until the time starts" never tries an edit after the session starts, so the "until the time starts" part is untested here.

  Attached to `nonceOf`, the helper the test calls, because tests are not units. Moving the session into the past with `rev-age` and expecting 400 would test the name's claim.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:771-787 sends two PATCHes and one edit through the form, all before the Slot; cic_rev_session_update refuses an edit once `time() >= slot_ts` (careers-industry-core/inc/reviews/sessions.php:242-243).

## `uploadPortfolio`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#uploadPortfolio`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/booking/#fn-uploadPortfolio` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/booking.mdx`)

Uploads the tiny test PDF as the signed-in student's portfolio and checks the answer is 200.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "a student filters by area…", the no-account portfolio test (for the race's loser) and the Staff grid test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/me/file`: multipart: `slot=portfolio`, `portfolio.pdf` holding `PDF`; expects 200

## `share`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#share`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/booking/#fn-share` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/booking.mdx`)

Builds a booking's body: by default the area Packaging, the note "Packaging case study", no link and the PDF, with any fields the caller gives laid over them.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: nearly every booking from the Booking group to the end of the file
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `who`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#who`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/booking/#fn-who` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/booking.mdx`)

Opens a browser window of its own signed in as one person and reads their REST nonce.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the race, the portfolio test (`faculty2`), the link-only test, the withdrawal test and the waitlist test
- Calls:
  - `tests/e2e/helpers.js#login`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#nonceOf`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The caller closes the returned context (the race leaves `winner` and `loser` open on purpose).

Known quirks:

- **comment-mismatch, open** (`spec22-other-session-see-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "a student can't see, edit or cancel another student's session" tries PATCH and DELETE only; nothing tries to read another student's session.

  Attached to `who`, which made the two students' windows used here.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:761-769 sends only `PATCH`/`DELETE` to `reviews/session/<sid>`. That route registers only PATCH and DELETE (careers-industry-core/inc/reviews/rest.php:281-331), so "see" would mean checking that another student's session never appears in `GET /ci/v1/reviews/<slug>` or `/ci/v1/me`.

## `book`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#book`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/booking/#fn-book` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/booking.mdx`)

Books a Review Session at Portfolio Review Night as one student, through the REST API.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the race, the no-account portfolio test and the withdrawal test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/reviews/<id>/book`: Portfolio Review Night, with the student's nonce
- Assumes:
  - `ev` was set by the group's first test.

## `filtered`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#filtered`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/booking/#fn-filtered` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/booking.mdx`)

Says whether a request is the page's read of the Review Event with an area filter on.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "a student filters by area…", as the `page.route` rule and in a `waitForResponse` check
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `hold`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#hold`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/booking/#fn-hold` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/booking.mdx`)

Keeps a caught request waiting until the test lets it go, then sends it on.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "a student filters by area…", for each filtered read while the rule is on
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `can`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#can`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/booking/#fn-can` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/booking.mdx`)

Asks the site whether one test account may open another's portfolio file.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "the reviewer can open the student's portfolio…", five times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/can-view`: `viewer`, `owner`, `slot=portfolio`; reads `can`

Known quirks:

- **comment-mismatch, open** (`spec22-portfolio-no-session-comment-wrong`, found batch 8b (Checking & shipping: the end-to-end test specs)): The portfolio test's comment says Rae has no session with `student2`, but whichever of `student2` and `student3` won the race does hold a booked session with her; it is refused only because that booking shared no PDF.

  The check passes for the wrong reason: if the race's body ever shared the PDF, the winner's `can` would turn true and the test would fail with a misleading comment. Line 805 also repeats line 801's check.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:803 `// a student they have no session with` (and 804); the race books Rae for the winner at 735-740 with `pdf: false`, and the winner only cancels later, at 885. careers-industry-core/inc/reviews/sessions.php:438 requires `s.pdf = 1` in cic_rev_can_view_portfolio.

## `countOf`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#countOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/booking/#fn-countOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/booking.mdx`)

Reads how many of Rae's times are open at Portfolio Review Night, from the same answer the page draws.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "the student cancels and the time reopens", before and after the cancel
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/reviews/<slug>`: as `student` with the nonce; reads Rae's `open`

Known quirks:

- **comment-mismatch, open** (`spec22-cancel-reopen-comment-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): "The student cancels and the time reopens" ends with a comment that booking again works and that a student can't cancel after booking closes ("see the window test"), but the test checks neither and no such window test exists in the file.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:900 `// booking again works, and a student's own cancel after booking closes isn't allowed (see the window test)` is followed only by closing the two contexts (901-902). No test in the file tries a student's cancel after booking closes.

## `cancel`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#cancel`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/booking/#fn-cancel` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/booking.mdx`)

Cancels every session `student3` still holds at Portfolio Review Night, checking each cancel works.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the test of a student with no portfolio PDF who books with a link, three times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/reviews/<slug>`: as `student3`; reads `sessions`
  - http `DELETE /wp-json/ci/v1/reviews/session/<sid>`: for each session not already cancelled; expects 200

## `vbook`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#vbook`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/booking/#fn-vbook` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/booking.mdx`)

Books a Review Session at the first virtual date as one student.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "a full event offers the waitlist…", three times for `student2`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/reviews/<id>/book`: the first virtual date

Known quirks:

- **comment-mismatch, open** (`spec22-waitlist-copied-date-comment-wrong`, found batch 8b (Checking & shipping: the end-to-end test specs)): The waitlist test's comment says Rae signed up to the first virtual date "when times were copied to the series", but the copy test signed her up there directly and copied to the second date.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:1006; the copy test volunteers on `hrefs[0]` (511-526) and copies to `hrefs[1]` (537-541); the waitlist test's `vev` is the first virtual link (995), the same date as `hrefs[0]`.

## `who~2`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#who~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/emails/#fn-who~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/emails.mdx`)

Opens a browser window of its own signed in as one person and reads their REST nonce: the Emails group's copy of `who`.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the Emails group: the booking test, the reminders test and the Zoom link test
- Calls:
  - `tests/e2e/helpers.js#login`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#nonceOf`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The caller closes the returned context.

## `asText`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#asText`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/emails/#fn-asText` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/emails.mdx`)

Turns an email's HTML body into plain words, so a test can look for a name or a note in it.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the Emails group, wherever it checks an email's words
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `invite`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#invite`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/emails/#fn-invite` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/emails.mdx`)

Finds an email's calendar invite of one kind: a new or changed event (`REQUEST`) or a cancelled one (`CANCEL`).

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the Emails group's booking test and student-cancels test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - An email's calendar invite is an attachment whose name ends in `.ics`.

## `subjectCount`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#subjectCount`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/emails/#fn-subjectCount` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/emails.mdx`)

Counts the emails in the test mailbox to one address whose subject matches a pattern.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the Emails group's reminders test and Zoom link test
- Calls:
  - `tests/e2e/helpers.js#mail`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `shift~3`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#shift~3`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/emails/#fn-shift~3` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/emails.mdx`)

Moves Portfolio Review Night's start to a number of hours from now, or back to an exact time.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the reminders test: 30 hours, 20 hours, and back in the `finally`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/rev-shift/<id>`: `{ hours, start }`

## `move`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#move`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/emails/#fn-move` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/emails.mdx`)

Moves one Review Session to a new start time and marks it not yet reminded, through a test helper route.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the reminders test, three times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/rev-session-move/<sid>`: `{ ts }`; the route also marks the session not yet reminded

## `subLinks`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#subLinks`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/pages-and-lists/#fn-subLinks` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/pages-and-lists.mdx`)

Finds the links on the page, not in the menu, that go to one Review Event's own page.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "the reviews page links each date", "a Review Event page shows its details", "each date of a series", "copy to the other dates", the waitlist test, the Emails group's Zoom link test, and through `firstSlug` and `virtualEvent`
- Called by:
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#firstSlug`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#virtualEvent`
- Reads:
  - dom `#view a[href*="/events/portfolio-reviews/"][href*="-20"]`: links to a dated Review Event page, not the menu's link to the Reviews page
- Assumes:
  - Every Review Event address on the Reviews page ends in a date that starts `-20`.

Known quirks:

- **bug, open** (`spec22-ci-snapshot-text-check-cannot-fail`, found batch 8b (Checking & shipping: the end-to-end test specs)): "A Review Event page shows its details" checks that the page's HTML doesn't contain `ci-snapshot`, but nothing the theme prints on a front-end page contains that text, so the check can't fail.

  The check means to prove a Review Event's page is never served with the Reviews page's stored snapshot. Checking for `data-snapshot` (and for a filled `.ci-mount`) would test that.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:47 `expect(await res.text()).not.toContain('ci-snapshot')`; careers-industry/inc/blocks.php:119 marks a printed snapshot `data-snapshot="1"`; careers-industry/inc/sections.php:266-267 prints a section's snapshot inside `.ci-mount` with no marker; `grep -rn ci-snapshot careers-industry careers-industry-core` finds only the admin page slug `ci-snapshots` (snapshot.php, convert-admin.php), never printed on a signed-out front-end page. The real guard is `get_query_var( 'ci_rev' ) !== ''` in ci_snapshot_html and ci_snapshot_mount (careers-industry/inc/snapshot.php:192, 202).

## `chicagoAt`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#chicagoAt`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/pages-and-lists/#fn-chicagoAt` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/pages-and-lists.mdx`)

Works out the timestamp of a clock time in Chicago, a number of calendar days from today in Chicago.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the Emails group's reminders test, as `chicagoAt(1, 10, 0)`
- Calls:
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#chicagoAt.wall`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Chicago's offset from UTC is the same at the first guess and at the answer (it can be an hour off on a night the clocks change).

## `chicagoAt.wall`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#chicagoAt.wall`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/pages-and-lists/#fn-chicagoAt-wall` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/pages-and-lists.mdx`)

Says what a Chicago clock and calendar show at a moment: year, month, day, hour and minute.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: twice in each call of `chicagoAt`
- Called by:
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#chicagoAt`
- Assumes:
  - The test runner's `Intl` knows the `America/Chicago` time zone.

## `firstSlug`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#firstSlug`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/pages-and-lists/#fn-firstSlug` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/pages-and-lists.mdx`)

Finds Portfolio Review Night's address on the Reviews page and hands back its last part, like `portfolio-review-night-2027-02-09`.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "the public API hides people and links", the converted-page test, and through `nightEvent`
- Calls:
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#subLinks`
- Called by:
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#nightEvent`
- Reads:
  - dom `#view a[href*="/events/portfolio-reviews/"][href*="-20"]`: the first link holding `portfolio-review-night`
- Sends:
  - http `GET /events/portfolio-reviews/`
- Assumes:
  - The seeded Review Event "Portfolio Review Night" is listed on the Reviews page.

## `asUser`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#asUser`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/pages-and-lists/#fn-asUser` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/pages-and-lists.mdx`)

Opens a new browser window of its own and, when given a name, signs in as that person.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the three "lists link a Review Event to its page" tests and "the generic sign-up refuses a Review Event"
- Calls:
  - `tests/e2e/helpers.js#login`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The caller closes the returned context.

Known quirks:

- **question, open** (`spec22-events-api-rev-loop-checks-nothing`, found batch 8b (Checking & shipping: the end-to-end test specs)): In "the events API lists no Review Event of its own", the check that every entry with `rev` has `rev === url` compares two values built from the same call, and on a fresh shard no listed Event has a Review Event when it runs, so it usually checks nothing.

  Attached to `asUser`, the group's helper, because the test itself is not a unit. Making the booking Event first (or reusing the one from "the generic sign-up refuses") and asserting at least one entry has `rev` would make the loop meaningful.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:106 `for (const e of list.filter((x) => x.rev)) expect(e.rev).toBe(e.url);`; careers-industry-core/inc/events.php:71 `'url' => cic_event_url( $post )` and :81 `'rev' => cic_event_url( $post )`; neither cic_event_rows_folded nor cic_event_rows_with_expo (inc/events/rules.php) changes `url` or `rev`. The first Event with booking in this spec is made at line 130, in a later test; the shard-4 specs before 22 (10, 13, 15, 18, 21) make none.

## `nightRow`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#nightRow`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/pages-and-lists/#fn-nightRow` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/pages-and-lists.mdx`)

Finds Portfolio Review Night's row in the Reviews page's list.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the three "lists link a Review Event to its page" tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#view article.ev`: the row holding "Portfolio Review Night"

## `mine`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#mine`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/pages-and-lists/#fn-mine` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/pages-and-lists.mdx`)

Reads a student's Event sign-ups from their account, as text, so two readings can be compared.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "the generic sign-up refuses a Review Event", before and after the sign-up attempt
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/me`: with the student's `X-WP-Nonce`; reads `signups`
- Assumes:
  - The test's tab is signed in as `student` and `h` holds its nonce.

## `shift`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#shift`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/reviewers/#fn-shift` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/reviewers.mdx`)

Moves Portfolio Review Night's start to a number of hours from now, or back to an exact time, through a test helper route.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "sign-up is closed in the last 24 hours": `shift(12)`, then back to `ev.start`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/rev-shift/<id>`: `{ hours, start }`; the route moves the Review Event's start and end, not its sessions

## `shift~2`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#shift~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/reviewers/#fn-shift~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/reviewers.mdx`)

The same as `shift`, declared again inside the private-link test.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "a Reviewer without an account: their link stops…", three times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/rev-shift/<id>`: `{ hours, start }`

## `signUp`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#signUp`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/reviewers/#fn-signUp` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/reviewers.mdx`)

Makes a new, approved Reviewer without an account for Portfolio Review Night and hands back their sign-up's ID and the token from their approval email.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "a Reviewer without an account: their link stops…", for Lia Link and Lou Later
- Calls:
  - `tests/e2e/helpers.js#runCron`
  - `tests/e2e/helpers.js#waitForMail`
  - `tests/e2e/helpers.js#linkIn`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `the test mailbox`: the "you're reviewing" email and its `?r=…&t=` link
- Sends:
  - http `POST /wp-json/ci/v1/reviews/<id>/reviewers`: signed out, a new `example.com` address; expects 201
  - http `GET /wp-json/ci-e2e/v1/rev-reviewer`
  - http `POST /wp-json/ci-e2e/v1/rev-approve/<rid>`

## `view`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#view`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/reviewers/#fn-view` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/reviewers.mdx`)

Opens a Reviewer's sign-up with their token, signed out, and hands back the status code.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "a Reviewer without an account: their link stops…", seven times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/reviews/reviewer/<rid>?t=<token>`: signed out; hands back the status code

## `signUp~2`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#signUp~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/reviewers/#fn-signUp~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/reviewers.mdx`)

Reads Rae's sign-up as staff and hands back its name, status and offered times as one piece of text, so two readings can be compared.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "only the owner can change a sign-up", before and after the attempts
- Calls:
  - `tests/e2e/helpers.js#login`
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/reviews/reviewer/<rid>`: as `admin` with the nonce; reads `mine.name`, `mine.status`, `mine.slots`
- Assumes:
  - Signing the shared tab in as `admin` is fine: the test signs in as `student` again afterwards.

## `again`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#again`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/reviewers/#fn-again` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/reviewers.mdx`)

Says whether an address is the page's read of one Review Event, `/ci/v1/reviews/<address>`, from its text.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "copy to the other dates in the series", through `match` and in two `waitForResponse` checks
- Called by:
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#match`

## `match`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#match`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/reviewers/#fn-match` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/reviewers.mdx`)

The same test as `again`, for the address object Playwright hands to a route rule.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "copy to the other dates in the series", as the `page.route` rule that holds the page's reads
- Calls:
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#again`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

Known quirks:

- **comment-mismatch, open** (`spec22-copy-again-comment-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): "Copy to the other dates in the series" ends with the comment "copying again adds nothing", but the test never presses Copy a second time.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:542-544: the comment is followed only by `page.goto(hrefs[0])` and a check that two boxes are ticked; `.rev-copy` is clicked once, at line 537.

## `rowOf`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#rowOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/session-survey/#fn-rowOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/session-survey.mdx`)

Finds a question's row on Settings › Session Survey by the question's exact wording.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "admins add, reword, reorder and delete questions"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `[data-cic-sv-row]`: the row whose `input[data-sv="label"]` has that `value` attribute

## `labels`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#labels`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/session-survey/#fn-labels` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/session-survey.mdx`)

Reads the wording of every question on Settings › Session Survey, in order.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: both tests of the Session Survey group
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `input[data-sv="label"]`: each field's current value

## `asText~3`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#asText~3`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/session-survey/#fn-asText~3` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/session-survey.mdx`)

Turns an email's HTML body into plain words: the last group's copy of `asText`.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "after a session both people get the survey…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `mine~2`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#mine~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/session-survey/#fn-mine~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/session-survey.mdx`)

Says whether an email is one of this session's survey emails: the right subject, the right person, and a link to this session's survey.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the survey and reminder tests' `waitForMail` checks, and through `countOf~2`
- Called by:
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#countOf~2`
- Assumes:
  - `sid` was set by the group's first test.

## `countOf~2`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#countOf~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/session-survey/#fn-countOf~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/session-survey.mdx`)

Counts this session's survey emails to one person whose subject matches a pattern.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the survey test and the reminder test
- Calls:
  - `tests/e2e/helpers.js#mail`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#mine~2`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `qs`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#qs`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/session-survey/#fn-qs` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/session-survey.mdx`)

Builds the query part of a survey address: which side, and its signature.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "a survey link can't be reused or forged", five times
- Called by: none recorded (only callers that have facts are listed; grep for the name)

Known quirks:

- **comment-mismatch, open** (`spec22-survey-first-answers-kept-unchecked`, found batch 8b (Checking & shipping: the end-to-end test specs)): "A survey link can't be reused or forged" says "the answers from the first submission are the ones kept", but it only checks `done` is true; it never compares the stored answers with the first ones.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:1755-1757: the comment is followed by `expect((await get.json()).done).toBe(true)` and a Cache-Control check. The first submission answered attend No and prepared 4 (1681-1682); the rejected one sent `prepared: '3'` (1753).

## `asText~2`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#asText~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/staff/#fn-asText~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/staff.mdx`)

Turns an email's HTML body into plain words: the Staff group's copy of `asText`.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the Staff group: the Zoom link, grid, cancel-session and cancel-Review-Event tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `invite~2`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#invite~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/staff/#fn-invite~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/staff.mdx`)

Finds an email's calendar invite of one kind, `REQUEST` or `CANCEL`: the Staff group's copy of `invite`.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the Staff group: the Zoom link, grid, cancel-session and cancel-Review-Event tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `subjectCount~2`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#subjectCount~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/staff/#fn-subjectCount~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/staff.mdx`)

Counts the emails to one address whose subject matches a pattern: the Staff group's copy of `subjectCount`.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the Staff group: the Zoom link, cancel-session and cancel-Review-Event tests
- Calls:
  - `tests/e2e/helpers.js#mail`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `who~3`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#who~3`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/staff/#fn-who~3` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/staff.mdx`)

Opens a browser window of its own signed in as one person and reads their REST nonce: the Staff group's copy of `who`.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the Staff group: the list test (`editor`), the approve test, the Zoom link test, the grid test and the cancel-Review-Event test
- Calls:
  - `tests/e2e/helpers.js#login`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#nonceOf`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The caller closes the returned context.

## `virtualEvent`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#virtualEvent`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/staff/#fn-virtualEvent` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/staff.mdx`)

Finds the first virtual date on the Reviews page and gathers its address, ID and page.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the Staff group's Zoom link test and cancel-Review-Event test
- Calls:
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#subLinks`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /events/portfolio-reviews/`
  - http `GET /wp-json/ci/v1/reviews/<slug>`: signed out, for the ID
- Assumes:
  - A virtual date is listed; it doesn't check that a link was found.

## `screen`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#screen`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/staff/#fn-screen` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/staff.mdx`)

Builds the address of one Review Event's staff screen.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the Staff group, whenever it opens a Review Event's screen
- Called by: none recorded (only callers that have facts are listed; grep for the name)

Known quirks:

- **comment-mismatch, open** (`spec22-reviewer-mode-room-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "a Reviewer's mode, room and table are set on the screen" sets only the table; the Reviewer Mode and room are never touched.

  Attached to `screen`, which builds the address the forged form is posted to.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:1293-1306 fills only `input[name=tbl]`. Its forged post (1303) sends `rid`, while cic_rev_admin_actions reads `id` from `$_POST` (careers-industry-core/inc/reviews/admin.php:423-425), so it is refused by check_admin_referer (admin.php:422) but would change nothing even with a good nonce; it doesn't prove the nonce is what stops a well-formed forgery.

## `cell`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#cell`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/staff/#fn-cell` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/staff.mdx`)

Finds the grid's cell for one Reviewer at one time.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the Staff group's grid test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#rev-grid tbody tr td[data-label]`: the cell in the row whose `th` holds the Reviewer's name

## `row`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#row`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/staff/#fn-row` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/staff.mdx`)

Finds the staff screen's row for the Reviewer named `=HYPERLINK("x")`.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: "the CSV is safe, and a withdrawn Reviewer can be reinstated", eight times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#rev-reviewers tbody tr`: the row holding `HYPERLINK`

## `visit`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#visit`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/who-is-looking/#fn-visit` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/who-is-looking.mdx`)

Opens Portfolio Review Night's page in a new browser window, signed in as one person or signed out, and waits until the heading is there.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: the first three tests of "A Review Event page is laid out for who is looking"
- Calls:
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#nightEvent`
  - `tests/e2e/helpers.js#login`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#view h1`: must hold "Portfolio Review Night"
- Sends:
  - http `GET <Portfolio Review Night's page>`: in a new browser context
- Assumes:
  - The caller closes the returned context.

## `nightEvent`

- Id: `tests/e2e/specs/22-portfolio-reviews.spec.js#nightEvent`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviewsspec/who-is-looking/#fn-nightEvent` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/22-portfolio-reviews.spec/who-is-looking.mdx`)

Gathers what the tests need to know about Portfolio Review Night: its address, its ID, its start and end, its page, and the REST route Reviewers sign up through.

- Runs when:
  - test `tests/e2e/specs/22-portfolio-reviews.spec.js`: `visit`, the pending-account test, most Reviewers tests, and the first test of the Booking, Emails, Staff and "Session Survey, answered" groups
- Calls:
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#firstSlug`
- Called by:
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#visit`
- Sends:
  - http `GET /wp-json/ci/v1/reviews/<slug>`: signed out, for `id`, `start` and `end`

Known quirks:

- **comment-mismatch, open** (`spec22-account-email-twice-comment-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): "The same email can't sign up twice" says "the account's own email is the same one, too", but it only loads the page as `reviewer`; it never tries a second sign-up with the account's address.

  Attached to `nightEvent`, which the test calls, because tests are not units. A POST to the sign-up route as `reviewer` (or anonymously with the reviewer account's address) expecting 400 `cic_rev_dupe` would test what the comment claims.

  Evidence: tests/e2e/specs/22-portfolio-reviews.spec.js:371-375: after the comment it only does `login(page, 'reviewer')`, `page.goto(ev.url)` and expects `.rev-mine` to say "You're reviewing". The sign-up route forces a signed-in person's address to the account's (careers-industry-core/inc/reviews/reviewers.php:912-913), so a POST as `reviewer` would be refused with `cic_rev_dupe`.
