# tests/e2e/specs/26-expo-attendees.spec.js

The end-to-end tests of Expo Attendees. Students, faculty and alumni sign up and cancel, staff add them after the deadline, the Expo's own portfolio review moves and cancels with the Expo, attending students are shown only to the right people, and Representatives get a link to their table.

Students, faculty and alumni take part in the Expo by signing up to attend, which makes them Expo Attendees. This file holds the end-to-end tests of that, mostly through the plugin's REST API and the staff screen of the Expo. It tests four things that hang off a sign-up:

Page: `/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendeesspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendees.spec.mdx`)

Documented: 14. With facts: 14.

## `newContext`

- Id: `tests/e2e/specs/26-expo-attendees.spec.js#newContext`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendeesspec/#fn-newContext` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendees.spec.mdx`)

Opens a new browser context, the browser's version of a fresh private window, and remembers it so it can be closed after the file's last test.

- Called by:
  - `tests/e2e/specs/26-expo-attendees.spec.js#signedIn`
- Writes:
  - global `contexts`: each new browser context, closed by the file's `test.afterAll`

## `signedIn`

- Id: `tests/e2e/specs/26-expo-attendees.spec.js#signedIn`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendeesspec/#fn-signedIn` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendees.spec.mdx`)

Opens a tab in a context of its own and signs a test person in there, and hands the tab back.

- Runs when:
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: most tests, once per person they act as, and the `attending students` group's `test.beforeAll`
- Calls:
  - `tests/e2e/specs/26-expo-attendees.spec.js#newContext`
  - `tests/e2e/helpers.js#login`
- Called by:
  - `tests/e2e/specs/26-expo-attendees.spec.js#reg`

## `api`

- Id: `tests/e2e/specs/26-expo-attendees.spec.js#api`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendeesspec/#fn-api` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendees.spec.mdx`)

Sends one request to the plugin's REST API as the tab's signed-in person, and hands back its status code, its body and its caching header.

- Runs when:
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: most tests, and the `attending students` group's `test.beforeAll`
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by:
  - `tests/e2e/specs/26-expo-attendees.spec.js#reg`
  - `tests/e2e/specs/26-expo-attendees.spec.js#shares`
- Sends:
  - http `<method> /wp-json/ci/v1/<path>`: from `page.request`, with `X-WP-Nonce`; hands back the status, the JSON body (or `null`) and the `Cache-Control` header

## `seed`

- Id: `tests/e2e/specs/26-expo-attendees.spec.js#seed`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendeesspec/#fn-seed` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendees.spec.mdx`)

Clears the site's rate limits and makes a fresh Published Expo, 40 days from today, and keeps its ids in `PK`.

- Runs when:
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: the file's `test.beforeAll`, both groups' `test.beforeAll`, and the tests about the sign-up deadline (`?signup_close=past`), the portfolio review and a draft Expo
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `PK`: `id`, `table` and `sponsor` from the route's answer
- Sends:
  - http `DELETE /wp-json/ci-e2e/v1/limits`
  - http `POST /wp-json/ci-e2e/v1/expo-seed<query>`: deletes every Expo, Expo Attendee and Expo Review Event first

## `submit`

- Id: `tests/e2e/specs/26-expo-attendees.spec.js#submit`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendeesspec/#fn-submit` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendees.spec.mdx`)

Clicks something that sends a form, and waits for the page the form sends the browser back to.

- Runs when:
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: the staff tests, for each staff button
- Called by:
  - `tests/e2e/specs/26-expo-attendees.spec.js#add`
  - `tests/e2e/specs/26-expo-attendees.spec.js#setDir`
- Assumes:
  - The click loads a new page; if it doesn't, the wait for navigation times out.

## `add`

- Id: `tests/e2e/specs/26-expo-attendees.spec.js#add`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendeesspec/#fn-add` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendees.spec.mdx`)

Types an email address in the staff screen's "Add an Expo Attendee" box and sends it.

- Runs when:
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: the test "after the sign-up deadline a student cannot sign up but staff can add them", four times
- Calls:
  - `tests/e2e/specs/26-expo-attendees.spec.js#submit`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `#expo-attend-email`
- Assumes:
  - The test's `page` is a staff tab open on the Expo's screen.

## `expoReview`

- Id: `tests/e2e/specs/26-expo-attendees.spec.js#expoReview`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendeesspec/#fn-expoReview` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendees.spec.mdx`)

Reads an Expo's own Review Event as it is stored, from the test site.

- Runs when:
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: the portfolio review tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/expo-review[?expo=<id>]`

## `revCounts`

- Id: `tests/e2e/specs/26-expo-attendees.spec.js#revCounts`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendeesspec/#fn-revCounts` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendees.spec.mdx`)

Counts what is stored under one Review Event id: events, Reviewers, sessions and waitlist rows.

- Runs when:
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: the tests "moving the Expo moves the review and its bookings" and "a busy review keeps the move…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/rev-counts?event=<id>`

## `flushQueue`

- Id: `tests/e2e/specs/26-expo-attendees.spec.js#flushQueue`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendeesspec/#fn-flushQueue` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendees.spec.mdx`)

Sends whatever the mail queue holds now.

- Runs when:
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: the portfolio review tests: before the first clears the emails, after its hourly runs, after the Expo is moved, and after a cancelled sign-up cancels a Review Session
- Calls:
  - `tests/e2e/helpers.js#runCron`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/cron/cic_acct_mailq`: through `runCron`

## `terms`

- Id: `tests/e2e/specs/26-expo-attendees.spec.js#terms`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendeesspec/#fn-terms` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendees.spec.mdx`)

Agrees to the student information terms for a test account, or takes the agreement away.

- Runs when:
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: the `attending students` group's `test.beforeAll`: off for five accounts, then on for `employer2` and `faculty2`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/dir-terms?login=<login>&on=<0|1>`: its answer isn't checked

## `shares`

- Id: `tests/e2e/specs/26-expo-attendees.spec.js#shares`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendeesspec/#fn-shares` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendees.spec.mdx`)

Saves what a student shares with partners, as they do on their account page.

- Runs when:
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: the `attending students` group's `test.beforeAll`, for `student`, `student2` and `student3`
- Calls:
  - `tests/e2e/specs/26-expo-attendees.spec.js#api`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

Known quirks:

- **comment-mismatch, open** (`spec26-sue-comment-names-no-account`, found batch 8b (Checking & shipping: the end-to-end test specs)): The `attending students` group's comment says "Sue isn't attending", but the student who shares and isn't attending is `student3`, Sam student3. No test account is called Sue, so the later check `not.toMatch(/Sam student2|Sue|count|total/i)` can never catch `student3`'s name.

  tests/e2e/setup.sh creates `student2` and `student3` both with the first name Sam (`--display_name="Sam $n"`). Test 17 still proves `student3` is left out, through `toEqual(['Ada Student'])` on the names. The "Sue" part of the regular expression checks nothing. The note sits on `shares` because the comment describes the `shares` calls in the group's `test.beforeAll`, which has no unit of its own.

  Evidence: tests/e2e/specs/26-expo-attendees.spec.js:441-444 (comment "Sue isn't attending", `shares(... 'student3' ..., ['profile'])`), :467 (`not.toMatch(/Sam student2|Sue|count|total/i)`); tests/e2e/setup.sh:45-46 (`--first_name=Sam --last_name=$n --display_name="Sam $n"` for student2 and student3).

## `reg`

- Id: `tests/e2e/specs/26-expo-attendees.spec.js#reg`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendeesspec/#fn-reg` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendees.spec.mdx`)

Signs a partner in and registers their organization for the "Table" package, with one Representative.

- Runs when:
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: the `attending students` group's `test.beforeAll`, for `employer2` and `employer4`
- Calls:
  - `tests/e2e/specs/26-expo-attendees.spec.js#signedIn`
  - `tests/e2e/specs/26-expo-attendees.spec.js#api`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PK`: `PK.table`

## `setDir`

- Id: `tests/e2e/specs/26-expo-attendees.spec.js#setDir`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendeesspec/#fn-setDir` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendees.spec.mdx`)

Opens `employer3`'s account screen as staff and sets their own "See the student directory" permission.

- Runs when:
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: the test "a member of a confirmed Exhibitor whose own permissions leave out the directory is told why": `deny`, then `''` in `finally`
- Calls:
  - `tests/e2e/specs/26-expo-attendees.spec.js#submit`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `select[name="over[directory]"]`: in the form that holds it, on the staff tab `admin`
- Sends:
  - http `GET /wp-admin/admin.php?page=cic-accounts&user=<id>`: the staff tab opens `employer3`'s account screen

## `end`

- Id: `tests/e2e/specs/26-expo-attendees.spec.js#end`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendeesspec/#fn-end` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/26-expo-attendees.spec.mdx`)

Ends the test Expo a given number of days ago, and says whether that worked.

- Runs when:
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: the test "attending students are shown until 30 days after the Expo…": 29, then 31
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PK`: `PK.id`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/expo-end?id=<PK.id>&on=1&days_ago=<days>`
