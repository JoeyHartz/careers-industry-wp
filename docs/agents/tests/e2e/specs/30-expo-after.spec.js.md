# tests/e2e/specs/30-expo-after.spec.js

The fifth part of 30-expo-after.spec.js. The Expo Survey's signed link and what it answers, bad links and the limit on tries, required questions, one answer only, a presenter's averages from three ratings, the 30-day close, and the results and CSV staff see.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/answering-the-survey/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/answering-the-survey.mdx`)

Documented: 30. With facts: 30.

## `surveyData`

- Id: `tests/e2e/specs/30-expo-after.spec.js#surveyData`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/answering-the-survey/#fn-surveyData` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/answering-the-survey.mdx`)

Reads the current Expo's survey rows and every stored answer from the test site's `expo-surveys` route.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: through `answersOf`
- Called by:
  - `tests/e2e/specs/30-expo-after.spec.js#answersOf`
- Reads:
  - global `PK`: the current Expo's ID
  - global `E2E`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/expo-surveys?expo=<id>`

## `rowOf`

- Id: `tests/e2e/specs/30-expo-after.spec.js#rowOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/answering-the-survey/#fn-rowOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/answering-the-survey.mdx`)

Finds one person's survey row by their address.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: almost every test of the answering and My Expo parts
- Calls:
  - `tests/e2e/specs/30-expo-after.spec.js#surveyRows`
- Called by:
  - `tests/e2e/specs/30-expo-after.spec.js#rate`

## `surveyUrl`

- Id: `tests/e2e/specs/30-expo-after.spec.js#surveyUrl`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/answering-the-survey/#fn-surveyUrl` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/answering-the-survey.mdx`)

Builds the REST address a survey link opens: the row's ID and its signature as query values.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: every test that opens or answers a survey through the REST API
- Called by:
  - `tests/e2e/specs/30-expo-after.spec.js#rate.send`
- Reads:
  - global `REST`

Known quirks:

- **question, open** (`spec30-bad-survey-link-post-skips-row`, found batch 8b (Checking & shipping: the end-to-end test specs)): The bad-link test only ever sends GET to Al Umna's row with the student's signature, so its check that that row has no answers can't catch anything.

  A GET never stores answers, so the check that Al Umna's row has no answers passes whether or not `cic_expo_survey_find` (inc/expo/survey.php line 548) lets a mismatched signature through on POST. Posting to every link, or stepping through the links so each gets a POST, would make the check mean something.

  Evidence: tests/e2e/specs/30-expo-after.spec.js lines 760-772: `i % 2 ? request.post(bad[i % bad.length], ...) : request.get(bad[i % bad.length])` over 4 links. POST goes only to odd i, where i % 4 is 1 or 3, so `bad[0]` (alum.id with st.sig) and `bad[2]` are only ever sent as GET. Line 771 `expect(await answersOf(request, alum.id)).toEqual([])` follows.

## `answersOf`

- Id: `tests/e2e/specs/30-expo-after.spec.js#answersOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/answering-the-survey/#fn-answersOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/answering-the-survey.mdx`)

Reads the answers stored for one survey row.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the answering tests and the first My Expo test
- Calls:
  - `tests/e2e/specs/30-expo-after.spec.js#surveyData`
- Called by:
  - `tests/e2e/specs/30-expo-after.spec.js#rate`

## `rate`

- Id: `tests/e2e/specs/30-expo-after.spec.js#rate`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/answering-the-survey/#fn-rate` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/answering-the-survey.mdx`)

Adds a survey row for a new person who went to the Talk, and answers it with a rating of the Talk, optionally failing the first try.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: twice in "faculty2 sees the Talk's average only from three ratings"
- Calls:
  - `tests/e2e/specs/30-expo-after.spec.js#rowOf`
  - `tests/e2e/specs/30-expo-after.spec.js#rate.send`
  - `tests/e2e/specs/30-expo-after.spec.js#answersOf`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PK`
  - global `TALK_ID`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/expo-surveys?expo=<id>&make=<email>&items=<TALK_ID>`: adds the rater's survey row
  - http `POST /wp-json/ci-e2e/v1/expo-survey-fail?nth=2`: only with `failFirst`
  - http `POST /wp-json/ci-e2e/v1/expo-survey-fail?nth=0`: only with `failFirst`, in `finally`
- Assumes:
  - The survey has gone out and is still open.

## `rate.send`

- Id: `tests/e2e/specs/30-expo-after.spec.js#rate.send`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/answering-the-survey/#fn-rate-send` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/answering-the-survey.mdx`)

Posts one rater's answer: "How useful…" and a rating of the Talk.

- Calls:
  - `tests/e2e/specs/30-expo-after.spec.js#surveyUrl`
- Called by:
  - `tests/e2e/specs/30-expo-after.spec.js#rate`
- Reads:
  - global `TALK_ID`
  - global `id, row, useful, stars`: `rate`'s row ID, row and answers
- Sends:
  - http `POST /wp-json/ci/v1/expo/survey?survey=<id>&sig=<sig>`: `answers.useful` and a rating of the Talk

## `ratings`

- Id: `tests/e2e/specs/30-expo-after.spec.js#ratings`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/answering-the-survey/#fn-ratings` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/answering-the-survey.mdx`)

Reads, as Fay Culty, how people rated what Fay Culty presents.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: three times in "faculty2 sees the Talk's average only from three ratings"
- Calls:
  - `tests/e2e/specs/30-expo-after.spec.js#api`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `f2`: Fay Culty's tab, from the test
- Sends:
  - http `GET /wp-json/ci/v1/expo/survey/ratings`: as Fay Culty, through `api`

## `q`

- Id: `tests/e2e/specs/30-expo-after.spec.js#q`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/answering-the-survey/#fn-q` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/answering-the-survey.mdx`)

Finds one question's row in the results staff see.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the staff results test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#expo-survey-questions tr`

Known quirks:

- **question, open** (`spec30-signed-out-csv-checks-status-only`, found batch 8b (Checking & shipping: the end-to-end test specs)): The signed-out checks of the report CSV and the survey CSV only assert the answer isn't 200; they don't check the body holds no data.

  A signed-out download that answered 302 or 500 with the CSV in the body would pass. In the code as it is now, both admin_post handlers (inc/expo/day.php `admin_post_cic_expo_report_csv`, inc/expo/survey.php `admin_post_cic_expo_survey_csv`) `wp_die` with 403 before the nonce, so nothing leaks; the test is only weaker than its student twin.

  Evidence: tests/e2e/specs/30-expo-after.spec.js line 354 `expect((await request.get(href, { maxRedirects: 0 })).status()).not.toBe(200);` and line 887 the same for the survey CSV. The student checks after each (403, and the body without a name or address) are stricter.

## `as`

- Id: `tests/e2e/specs/30-expo-after.spec.js#as`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/cancelling/#fn-as` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/cancelling.mdx`)

Hands back a tab signed in as one person, making it the first time and reusing it after that.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: `test.beforeAll` and most tests that act as a student, a partner, faculty or a Reviewer
- Calls:
  - `tests/e2e/helpers.js#login`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `pages`: the tabs already made, by login
- Writes:
  - global `pages`: the new tab, under the login
- Assumes:
  - `test.afterAll` closes every tab kept in `pages`.

Known quirks:

- **comment-mismatch, open** (`spec30-header-says-later-tasks`, found batch 8b (Checking & shipping: the end-to-end test specs)): The file's header comment says the rest of the day and after it come "in later tasks", and doesn't mention the answering, results and My Expo parts the file now holds.

  Evidence: tests/e2e/specs/30-expo-after.spec.js lines 1-8: "cancelling an Expo, check-in and the report, and (in later tasks) the rest of the day and after it", ending with the hourly job. The file goes on to test answering the survey and its results (section heading at line 736, R6, R8, R9) and the survey on My Expo (line 894, R15).

## `api`

- Id: `tests/e2e/specs/30-expo-after.spec.js#api`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/cancelling/#fn-api` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/cancelling.mdx`)

Sends a request to one of the plugin's `ci/v1` routes as the tab's signed-in person, and hands back the status and the JSON answer.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: tests that sign up, register, choose a Program Item, volunteer or read ratings
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by:
  - `tests/e2e/specs/30-expo-after.spec.js#ratings`
- Reads:
  - global `REST`
- Sends:
  - http `<method> /wp-json/ci/v1/<path>`: from `page.request`, with `X-WP-Nonce`

## `submit`

- Id: `tests/e2e/specs/30-expo-after.spec.js#submit`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/cancelling/#fn-submit` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/cancelling.mdx`)

Clicks something that sends a form or opens a page, and waits for the page that comes back.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: every staff test, for buttons and links that load a new page
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `flushQueue`

- Id: `tests/e2e/specs/30-expo-after.spec.js#flushQueue`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/cancelling/#fn-flushQueue` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/cancelling.mdx`)

Runs the plugin's mail queue now, so the emails waiting in it are sent to the test mailbox.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: `test.beforeAll`, `test.afterAll` and most tests that check an email
- Calls:
  - `tests/e2e/helpers.js#runCron`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/cron/cic_acct_mailq`: through `runCron`

## `cancelMails`

- Id: `tests/e2e/specs/30-expo-after.spec.js#cancelMails`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/cancelling/#fn-cancelMails` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/cancelling.mdx`)

Reads the test mailbox and keeps only the Expo's cancel emails.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the cancelling tests
- Calls:
  - `tests/e2e/helpers.js#mail`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CANCELLED`: the cancel email's subject
- Sends:
  - http `GET /wp-json/ci-e2e/v1/mail`: through `mail`

## `schedule`

- Id: `tests/e2e/specs/30-expo-after.spec.js#schedule`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/cancelling/#fn-schedule` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/cancelling.mdx`)

Reads the current test Expo, with its settings, from the test site's `expo-schedule` route.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: tests that read the current Expo's row and settings
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PK`: the current Expo's ID
  - global `E2E`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/expo-schedule?expo=<id>`

## `to`

- Id: `tests/e2e/specs/30-expo-after.spec.js#to`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/cancelling/#fn-to` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/cancelling.mdx`)

Finds the cancel email sent to one address.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the cancelling test that checks each person's email
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `ms`: the test's cancel emails

## `checkinUrl`

- Id: `tests/e2e/specs/30-expo-after.spec.js#checkinUrl`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/check-in-and-report/#fn-checkinUrl` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/check-in-and-report.mdx`)

Builds the address of the current Expo's check-in screen.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the check-in tests and the later tests that check someone in
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `EXPO_ADMIN`
  - global `PK`: the current Expo's ID

## `findRow`

- Id: `tests/e2e/specs/30-expo-after.spec.js#findRow`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/check-in-and-report/#fn-findRow` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/check-in-and-report.mdx`)

Finds the row on the check-in screen that holds some text: a person's name or address, or an organization's name.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: every check-in test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `tr[data-find]`: the check-in screen's rows

## `tick`

- Id: `tests/e2e/specs/30-expo-after.spec.js#tick`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/day-before-and-survey/#fn-tick` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/day-before-and-survey.mdx`)

Runs the Expo's hourly job now, as if the time were the one given, and hands back what it sent.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the hourly job tests and the never-surveyed and cancelled tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `E2E`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/expo-tick`: with `?at=` when a time is given

## `sum`

- Id: `tests/e2e/specs/30-expo-after.spec.js#sum`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/day-before-and-survey/#fn-sum` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/day-before-and-survey.mdx`)

Adds up one count across several answers from the hourly job.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the tests that run two hourly runs at once, and the reminder test
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `mailsOf`

- Id: `tests/e2e/specs/30-expo-after.spec.js#mailsOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/day-before-and-survey/#fn-mailsOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/day-before-and-survey.mdx`)

Reads the test mailbox and keeps the emails with one exact subject.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the day-before, survey and reminder tests
- Calls:
  - `tests/e2e/helpers.js#mail`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/mail`: through `mail`

## `surveyRows`

- Id: `tests/e2e/specs/30-expo-after.spec.js#surveyRows`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/day-before-and-survey/#fn-surveyRows` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/day-before-and-survey.mdx`)

Reads the current Expo's survey rows, one per person sent the survey, from the test site's `expo-surveys` route.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the survey tests, and through `rowOf`
- Called by:
  - `tests/e2e/specs/30-expo-after.spec.js#rowOf`
- Reads:
  - global `PK`: the current Expo's ID
  - global `E2E`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/expo-surveys?expo=<id>`

## `dayBefore`

- Id: `tests/e2e/specs/30-expo-after.spec.js#dayBefore`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/day-before-and-survey/#fn-dayBefore` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/day-before-and-survey.mdx`)

Works out 9:00 am Chicago time on the calendar day before the Expo starts, plus some minutes.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the day-before email tests and the cancelled Expo test
- Calls:
  - `tests/e2e/specs/30-expo-after.spec.js#dayBefore.hour`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `dayBefore.hour`

- Id: `tests/e2e/specs/30-expo-after.spec.js#dayBefore.hour`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/day-before-and-survey/#fn-dayBefore-hour` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/day-before-and-survey.mdx`)

Reads what hour of the day `t` is in Chicago, from 0 to 23.

- Called by:
  - `tests/e2e/specs/30-expo-after.spec.js#dayBefore`
- Reads:
  - global `t`: `dayBefore`'s time so far

## `ics`

- Id: `tests/e2e/specs/30-expo-after.spec.js#ics`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/day-before-and-survey/#fn-ics` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/day-before-and-survey.mdx`)

Finds the calendar file in one person's day-before email and hands back its text.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the test of the calendar file in the day-before email
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `ms`: the test's day-before emails

## `axe`

- Id: `tests/e2e/specs/30-expo-after.spec.js#axe`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/survey-on-my-expo/#fn-axe` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/survey-on-my-expo.mdx`)

Runs axe-core on the page's main area and hands back a short line for each accessibility problem found.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the first My Expo survey test, in light and dark
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `AXE`: axe-core's `axe.min.js`, read when the file loads
  - dom `main`: what axe-core checks
- Writes:
  - dom `a script tag`: adds axe-core to the page

## `withQuery`

- Id: `tests/e2e/specs/30-expo-after.spec.js#withQuery`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/survey-on-my-expo/#fn-withQuery` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/survey-on-my-expo.mdx`)

Adds query values to a page's address, the way an email's link carries them.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the My Expo survey tests that open a survey link
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `q~2`

- Id: `tests/e2e/specs/30-expo-after.spec.js#q~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/survey-on-my-expo/#fn-q~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/survey-on-my-expo.mdx`)

Finds one question on the survey form by its wording.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the first My Expo survey test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `[data-ci-sec="expo.survey"] fieldset.rev-sq`: by its legend

Known quirks:

- **comment-mismatch, open** (`spec30-eight-days-test-uses-nine`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test named "an Expo that ended eight days ago is never surveyed" ends the Expo nine days ago.

  `cic_expo_survey_due` (inc/expo/rules.php line 772) sends the survey from 9 am on the day after the Expo ends, for seven days. Nine days back is safely outside that window; eight would sit at its edge, due or not depending on the time of day the test runs. The name is what's off, not the check.

  Evidence: tests/e2e/specs/30-expo-after.spec.js line 998, the test's name; line 1012 `expo-end?id=...&on=1&days_ago=9`.
- **question, open** (`spec30-cancelled-expo-set-by-helper`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "a cancelled Expo gets none of the three emails" sets the status straight through a helper route, not the Cancel button, so it never runs the hourly job on an Expo cancelled the real way.

  A cancel through `cic_expo_do_cancel` (inc/expo/day.php line 188) also sets `cancelled_from` and `cancelled_at`, cancels the Review Event and queues the cancel emails. `cic_expo_hourly_tick` (inc/expo/survey.php line 958) checks only the status, so the result is the same today, but a change that made the job look at those other settings would not be caught.

  Evidence: tests/e2e/specs/30-expo-after.spec.js line 1046 `request.post(E2E + 'expo-status?id=' + PK.id + '&status=cancelled')`; the expo-status route (tests/e2e/mu-plugins/ci-e2e.php line 3460) calls `cic_expo_save( [ 'status' => ... ] )` directly.

## `labels`

- Id: `tests/e2e/specs/30-expo-after.spec.js#labels`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/survey-questions/#fn-labels` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/survey-questions.mdx`)

Reads the wording of every question in the survey editor on the page, in order.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: every test of the survey questions part
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `[data-cic-survey] [data-sv="label"]`: each question box's current value

## `surveyOf`

- Id: `tests/e2e/specs/30-expo-after.spec.js#surveyOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/survey-questions/#fn-surveyOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/survey-questions.mdx`)

Reads one Expo's settings, where its survey questions live, from the test site's `expo-schedule` route.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: the tests of the new Expo's questions and its rating box
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `E2E`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/expo-schedule?expo=<id>`

## `add`

- Id: `tests/e2e/specs/30-expo-after.spec.js#add`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/30-expo-afterspec/survey-questions/#fn-add` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/30-expo-after.spec/survey-questions.mdx`)

Adds a choice question for Exhibitors to the survey editor, as staff would, with the choices given.

- Runs when:
  - test `tests/e2e/specs/30-expo-after.spec.js`: twice in the test of a choice question with one choice, then two
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `NEW_Q`
  - dom `[data-cic-sv-add] and the last survey row`
- Writes:
  - dom `the last survey row`: its wording, type "choice", only the exhibitor box ticked, and the choices; left unsaved
