# tests/e2e/specs/28-expo-program.spec.js

The Expo Program spec. What its tests prove about Spaces, the Expo Schedule and the run of show, Program Items and their presenters, Program Pitches and Panel invitations, how they depend on each other, and a map of the file's parts.

This file holds the end-to-end tests for the staff side of the Expo's day. Staff plan the Expo Schedule: they add Spaces and Schedule Entries, are warned of clashes, and move the whole day. They build the Program from Program Items, decide on Program Pitches, and invite Panelists.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/index.mdx`)

Documented: 22. With facts: 22.

## `drop`

- Id: `tests/e2e/specs/28-expo-program.spec.js#drop`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/older-expos/#fn-drop` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/older-expos.mdx`)

Deletes the seeded Expo's Schedule Entries of some kinds, or all of them, and says how many went.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: the last test, as `drop('fair')` and `drop('')`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PK`: `PK.id`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/expo-entries-drop?expo=<PK.id>&kinds=<kinds>`

Known quirks:

- **question, open** (`spec28-review-entry-alone-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The last test's title says 'no career fair entry, or no review entry', but it never removes only the review entry; the review entry comes back only after every entry is dropped.

  A `drop('review')` step, with the other entries present, would test the review branch of `cic_expo_schedule_heal` alone, as the title promises.

  Evidence: tests/e2e/specs/28-expo-program.spec.js:828 (title), :837 `drop('fair')`, :846 `drop('')`; careers-industry-core/inc/expo/schedule.php:457-471 (the review branch of `cic_expo_schedule_heal` runs on its own when only the review entry is missing).

## `kinds`

- Id: `tests/e2e/specs/28-expo-program.spec.js#kinds`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/older-expos/#fn-kinds` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/older-expos.mdx`)

Sums up a schedule as a sorted list of "kind:title" pieces of text, so two schedules can be compared.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: the last test, on the schedule before and after the career fair entry is put back
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `params`

- Id: `tests/e2e/specs/28-expo-program.spec.js#params`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/panels/#fn-params` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/panels.mdx`)

Turns a link's query, the part after `?`, into an object.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: "staff invite Panelists from the pool…" and "an invitation not answered in 5 days…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `look`

- Id: `tests/e2e/specs/28-expo-program.spec.js#look`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/panels/#fn-look` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/panels.mdx`)

Asks the invitation route what a link shows, signed out, with `GET`.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: "an invitation link shows the invitation…" and "an invitation not answered in 5 days…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/expo/panel?panel=&do=&sig=`: signed out

Known quirks:

- **question, open** (`spec28-aged-invite-links-void-by-seam`, found batch 8b (Checking & shipping: the end-to-end test specs)): The reminder test's 403 on the first invitation link comes from the helper route that aged the invitation, not from the reminder. On the real site the first email's links keep working after a reminder, so the check tests the seam, not product behavior.

  The signature covers the invitation's `invited` time. `expo-invite-age` moves that time back 6 days, which voids the first links by itself. `cic_expo_invite_remind` never changes `invited`, so the reminder's links are signed with the same (aged) time, and without the seam the first email's links would still work. The comment is accurate about why the links are void, but read with the test's title ('reminded once, with links that work') it can suggest a reminder voids earlier links. Either say in the comment that the helper route voids them, or age the invitation in a way that leaves the signed time alone and check that the first links still work.

  Evidence: tests/e2e/specs/28-expo-program.spec.js:789 (`expo-invite-age?...&days=6`) and :796-797 (comment 'the aged invitation's old links are void', then `look(request, inv.al.accept)` expects 403); tests/e2e/mu-plugins/ci-e2e.php:3797-3811 (the route rewrites `invited`, its comment: 'which voids its links'); careers-industry-core/inc/expo/program.php:849-851 (`cic_expo_invite_data` signs the `invited` time), :861 and :876 (link and check use it); program.php:1116-1134 (`cic_expo_invite_remind` only sets `reminded = 1` and sends links signed with the stored time).

## `answer`

- Id: `tests/e2e/specs/28-expo-program.spec.js#answer`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/panels/#fn-answer` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/panels.mdx`)

Answers an invitation through the route, signed out, with `POST`.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: the Panels part's tests that send an answer by link
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/expo/panel`: signed out, with `panel`, `do` and `sig` as the JSON body

## `groups`

- Id: `tests/e2e/specs/28-expo-program.spec.js#groups`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/panels/#fn-groups` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/panels.mdx`)

Reads the Panel pool's list on the Panel's form as groups of names.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: "staff invite Panelists from the pool…", once
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `admin`: the staff tab
  - dom `#expo-panel-pick optgroup`: each group's label and its options' text

## `itemEntry`

- Id: `tests/e2e/specs/28-expo-program.spec.js#itemEntry`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/program-items/#fn-itemEntry` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/program-items.mdx`)

Finds the Workshop's Schedule Entry row on the Expo screen.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: "staff create a Workshop…", "moving its entry emails the presenters" and "cancelling the item…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `ITEM`
  - dom `#expo-entries tr[data-kind="item"]`: the row whose text holds `ITEM`

## `program`

- Id: `tests/e2e/specs/28-expo-program.spec.js#program`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/program-items/#fn-program` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/program-items.mdx`)

Reads the public Program from `GET /wp-json/ci/v1/expo`, signed out.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: the Program Items, Program Pitches and Panels parts, to see what a visitor sees
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/expo`: signed out; keeps `program`

## `pitchBody`

- Id: `tests/e2e/specs/28-expo-program.spec.js#pitchBody`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/program-pitches/#fn-pitchBody` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/program-pitches.mdx`)

Builds the fields of a good pitch, a 45-minute Talk called "Sketching in public", with any fields the caller wants changed.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: each pitch sent in the Program Pitches part
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PITCH`

## `pitchRow`

- Id: `tests/e2e/specs/28-expo-program.spec.js#pitchRow`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/program-pitches/#fn-pitchRow` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/program-pitches.mdx`)

Finds a pitch's row in staff's pitches table by its title.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: the staff tests of the Program Pitches part
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#expo-pitch-list tbody tr`: rows whose text holds the title

Known quirks:

- **comment-mismatch, open** (`spec28-approved-pitch-change-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The comment says an approved pitch 'can't be withdrawn or changed any more', but the test only tries a withdrawal; no test sends a PATCH after approval.

  The behavior is right (a change after approval is refused), but it is untested here. Adding a `PATCH expo/pitches/<id>` expecting 409 would match the comment.

  Evidence: tests/e2e/specs/28-expo-program.spec.js:593-595 (comment, then only `POST expo/pitches/<id>/withdraw` expecting 409); careers-industry-core/inc/expo/pitches.php:242-296 (`cic_expo_pitch_update` refuses with 409 `cic_expo_bad_move` when `cic_expo_pitch_next( $status, 'resubmit', false )` is null); careers-industry-core/inc/expo/rules.php:577-597 (`cic_expo_pitch_next`: only `changes` + `resubmit` gives a status).

## `mailBody`

- Id: `tests/e2e/specs/28-expo-program.spec.js#mailBody`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/program-pitches/#fn-mailBody` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/program-pitches.mdx`)

Waits for an email that matches and hands back its text.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: "staff ask for changes…" and "a decline emails the note…"
- Calls:
  - `tests/e2e/helpers.js#waitForMail`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `newContext`

- Id: `tests/e2e/specs/28-expo-program.spec.js#newContext`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/schedule/#fn-newContext` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/schedule.mdx`)

Opens a new browser window of its own and remembers it, so the file can close it at the end.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: through `signedIn`, once for each person a test acts as
- Called by:
  - `tests/e2e/specs/28-expo-program.spec.js#signedIn`
- Writes:
  - global `contexts`: each new browser context, closed by the file's `test.afterAll`

## `signedIn`

- Id: `tests/e2e/specs/28-expo-program.spec.js#signedIn`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/schedule/#fn-signedIn` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/schedule.mdx`)

Opens a tab in a new window and signs in as one person.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: `test.beforeAll` (as `admin`), and the tests that act as `reviewer`, `student`, `employer2`, `alum2`, `employer3` and `faculty2`
- Calls:
  - `tests/e2e/specs/28-expo-program.spec.js#newContext`
  - `tests/e2e/helpers.js#login`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `api`

- Id: `tests/e2e/specs/28-expo-program.spec.js#api`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/schedule/#fn-api` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/schedule.mdx`)

Sends a request to one of the plugin's `ci/v1` routes as the tab's signed-in person, and hands back the status and the JSON answer.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: most tests that act as a Reviewer, student, partner, alum or faculty member, and through `mySession`
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by:
  - `tests/e2e/specs/28-expo-program.spec.js#mySession`
- Sends:
  - http `<method> /wp-json/ci/v1/<path>`: from `page.request`, with `X-WP-Nonce`

## `submit`

- Id: `tests/e2e/specs/28-expo-program.spec.js#submit`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/schedule/#fn-submit` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/schedule.mdx`)

Clicks a button that sends a form and waits for the screen the plugin goes back to.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: every staff test, for each button on the Expo screen that sends a form
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `the clicked button`: a click that sends the form
- Assumes:
  - The click loads a new page; if it doesn't, the wait for navigation times out.

## `schedule`

- Id: `tests/e2e/specs/28-expo-program.spec.js#schedule`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/schedule/#fn-schedule` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/schedule.mdx`)

Reads an Expo's Spaces and Schedule Entries from the test site's `expo-schedule` route.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: most tests of the schedule and Program Items parts, "after the Pitches close date…", and the last test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/expo-schedule?expo=<id>`: without `?expo=` for the current Expo

## `expoReview`

- Id: `tests/e2e/specs/28-expo-program.spec.js#expoReview`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/schedule/#fn-expoReview` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/schedule.mdx`)

Reads the Expo's own Review Event row from the test site's `expo-review` route.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: "the Review Event follows its entry" (twice) and the last test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/expo-review`

## `flushQueue`

- Id: `tests/e2e/specs/28-expo-program.spec.js#flushQueue`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/schedule/#fn-flushQueue` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/schedule.mdx`)

Runs the plugin's mail queue now, so the emails waiting in it are sent.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: before and after each step whose emails go through the mail queue
- Calls:
  - `tests/e2e/helpers.js#runCron`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/cron/cic_acct_mailq`: through `runCron`: runs the mail queue's cron task now

## `chicago`

- Id: `tests/e2e/specs/28-expo-program.spec.js#chicago`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/schedule/#fn-chicago` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/schedule.mdx`)

Says what date and clock time a timestamp is in Chicago, as two pieces of text.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: "moving the Expo by 7 days…", "New Expo copies Spaces and entries" and "after the Pitches close date…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The runtime's `Intl` knows the `America/Chicago` time zone.

## `addDays`

- Id: `tests/e2e/specs/28-expo-program.spec.js#addDays`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/schedule/#fn-addDays` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/schedule.mdx`)

Adds a number of days to a date written as year-month-day.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: "moving the Expo by 7 days…", "New Expo copies Spaces and entries", "moving the Expo to a new date…" and "after the Pitches close date…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `row`

- Id: `tests/e2e/specs/28-expo-program.spec.js#row`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/schedule/#fn-row` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/schedule.mdx`)

Finds a Schedule Entry's row on the Expo screen by its title.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: the first four tests of the file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#expo-entries tbody tr`: the row whose `input[name=title]` holds exactly the title
- Assumes:
  - The title holds no `"`.

## `mySession`

- Id: `tests/e2e/specs/28-expo-program.spec.js#mySession`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/28-expo-programspec/schedule/#fn-mySession` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/28-expo-program.spec/schedule.mdx`)

Finds the student's portfolio review on their My Expo.

- Runs when:
  - test `tests/e2e/specs/28-expo-program.spec.js`: "the Review Event follows its entry", three times
- Calls:
  - `tests/e2e/specs/28-expo-program.spec.js#api`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `stu`: the student's tab, from the test around it
- Sends:
  - http `GET /wp-json/ci/v1/expo/my`: through `api`
- Assumes:
  - The student takes part in the Expo, so the answer has `entries`.
