# tests/e2e/helpers.js

The shared helpers of the end-to-end tests. They sign the test people in, read the email and the analytics events and deletions the test site caught, wait for a page to stop moving, open another tab of an admin page, run background tasks, and make dates and names.

The end-to-end tests in `tests/e2e/specs/` do the same few jobs again and again: sign someone in, check what was emailed, wait for a page to settle. This file does each of those jobs once, so every spec can borrow it. It is JavaScript, run by Node.js inside Playwright, the tool that drives the browser in these tests.

Page: `/codebase/checking-and-shipping/tests/e2e/helpers/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Documented: 24. With facts: 24.

## `formLogin`

- Id: `tests/e2e/helpers.js#formLogin`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-formLogin` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Signs a test person in by typing their username and password into WordPress's sign-in form, as a person would.

- Runs when:
  - test `tests/e2e/specs/08-security.spec.js`: for a sign-in session of its own
- Called by:
  - `tests/e2e/helpers.js#login`
  - `tests/e2e/helpers.js#saveLogins`
- Reads:
  - global `USERS`: the person's username and password
  - dom `#user_login, #user_pass`: read back to check the boxes hold what was typed
  - dom `#login_error`: must not be on the page after the sign-in
- Writes:
  - dom `#user_login, #user_pass`: typed into, up to three times
  - cookie `wordpress_*`: the sign-in cookies WordPress sets in the page's browser context
- Sends:
  - http `GET /wp-login.php`: then the form's own POST, by clicking `#wp-submit`
  - other `Error: The sign-in form for <who> wouldn’t hold the username and password`: thrown after three tries
- Assumes:
  - `who` is a key of `USERS`; an unknown one throws a JavaScript error when the pair is unpacked.
  - The test site turns off wp-login.php's own focus on the username box (`ci-e2e.php`), so a fill is not interrupted.

## `login`

- Id: `tests/e2e/helpers.js#login`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-login` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Signs a page in as a test person, using the sign-in saved before the specs when it still works, and ends on the page the form would have ended on.

- Runs when:
  - test `tests/e2e/specs/*.spec.js`: most specs sign people in with it
- Calls:
  - `tests/e2e/helpers.js#formLogin`
  - `tests/e2e/helpers.js#saveLogin`
- Called by:
  - `tests/e2e/specs/09-editing.spec.js#admin`
  - `tests/e2e/specs/12-blocks.spec.js#admin`
  - `tests/e2e/specs/13-features-in-blocks.spec.js#admin`
  - `tests/e2e/specs/14-site-parts.spec.js#admin`
  - `tests/e2e/specs/16-privacy.spec.js#register`
  - `tests/e2e/specs/19-features.spec.js#admin`
  - `tests/e2e/specs/20-patterns.spec.js#editor`
  - `tests/e2e/specs/21-motion.spec.js#admin`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#asUser`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#signUp~2`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#visit`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#who`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#who~2`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#who~3`
  - `tests/e2e/specs/24-expo-registrations.spec.js#signedIn`
  - `tests/e2e/specs/26-expo-attendees.spec.js#signedIn`
  - `tests/e2e/specs/27-expo-site.spec.js#signedIn`
  - `tests/e2e/specs/28-expo-program.spec.js#signedIn`
  - `tests/e2e/specs/29-expo-day.spec.js#as`
  - `tests/e2e/specs/30-expo-after.spec.js#as`
  - `tests/e2e/specs/31-expo-return.spec.js#as`
  - `tests/e2e/specs/32-partner-orgs.spec.js#signedIn`
  - `tests/e2e/specs/33-site-events.spec.js#as`
  - `tests/e2e/specs/34-event-sign-ups.spec.js#as`
  - `tests/e2e/specs/34-event-sign-ups.spec.js#as~2`
  - `tests/e2e/specs/35-review-events-on-events.spec.js#signedIn`
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#as`
  - `tests/e2e/specs/38-career-interests.spec.js#cards`
  - `tests/e2e/specs/50-analytics.spec.js#member`
  - `tests/e2e/specs/50-analytics.spec.js#who`
- Reads:
  - global `USERS`: only to refuse an unknown person
  - file `e2e-results/.auth/<who>.json`: the saved sign-in (the folder follows `site.results`)
- Writes:
  - cookie `wordpress_*`: every one except `wordpress_test_cookie` is cleared, then the saved ones are added
- Sends:
  - http `GET /wp-admin/admin-ajax.php?action=rest-nonce`: a 10-character nonce means the saved sign-in still works
  - redirect `the saved landing page`: `page.goto(saved.landing)`: the dashboard or the account page
  - other `Error: No test user <who>`
- Assumes:
  - Every `login()` of one person shares one WordPress session, so signing one page out signs out the others of that person.
  - A sign-in that no longer works falls back to `formLogin` and is saved in its place.

## `saveLogin`

- Id: `tests/e2e/helpers.js#saveLogin`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-saveLogin` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Saves the sign-in a page's browser context holds now, as a test person's, for `login` to reuse.

- Called by:
  - `tests/e2e/helpers.js#login`
- Reads:
  - cookie `wordpress_*`: from the page's browser context (`storageState`); other cookies are dropped
- Writes:
  - file `e2e-results/.auth/<who>.json`: `{ landing, state }`; the folder is made if missing

## `saveLogins`

- Id: `tests/e2e/helpers.js#saveLogins`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-saveLogins` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Signs every test person in once through the form, each in a fresh browser context, and saves each sign-in for `login`.

- Calls:
  - `tests/e2e/helpers.js#formLogin`
- Called by:
  - `tests/e2e/global-setup.js#module.exports`
- Reads:
  - global `USERS`: every key, in order
- Writes:
  - file `e2e-results/.auth/<who>.json`: deleted first, then written with `{ landing, state }` for each person; `state` is the whole new context's storage, not only `wordpress_` cookies
- Assumes:
  - Each person signs in in a fresh browser context, so nothing from another person's sign-in is saved.

## `mail`

- Id: `tests/e2e/helpers.js#mail`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-mail` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Reads the email the test site caught instead of sending: every message, oldest first, or only those after a given one.

- Runs when:
  - test `tests/e2e/specs/*.spec.js`: specs that check what was emailed
- Called by:
  - `tests/e2e/helpers.js#waitForMail`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#countOf~2`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#subjectCount`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#subjectCount~2`
  - `tests/e2e/specs/30-expo-after.spec.js#cancelMails`
  - `tests/e2e/specs/30-expo-after.spec.js#mailsOf`
  - `tests/e2e/specs/31-expo-return.spec.js#invites`
  - `tests/e2e/specs/34-event-sign-ups.spec.js#sent`
  - `tests/e2e/specs/34-event-sign-ups.spec.js#told`
  - `tests/e2e/specs/35-review-events-on-events.spec.js#about`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/mail`: with `?after=<i>` when `after` is given
- Assumes:
  - The answer is not checked for success; a failed request's body is still read as JSON.

## `clearMail`

- Id: `tests/e2e/helpers.js#clearMail`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-clearMail` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Empties the test site's caught email.

- Runs when:
  - test `tests/e2e/specs/*.spec.js`: before an action whose emails a test then waits for
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `DELETE /wp-json/ci-e2e/v1/mail`
- Assumes:
  - The answer is not checked.

## `waitForMail`

- Id: `tests/e2e/helpers.js#waitForMail`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-waitForMail` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Waits for an email that matches a test, checking every 300 milliseconds, and hands it back. After the time is up, it fails and lists every message it found.

- Runs when:
  - test `tests/e2e/specs/*.spec.js`
- Calls:
  - `tests/e2e/helpers.js#mail`
- Called by:
  - `tests/e2e/specs/11-admin-workflow.spec.js#readyPartner`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#signUp`
  - `tests/e2e/specs/24-expo-registrations.spec.js#bothAcme`
  - `tests/e2e/specs/28-expo-program.spec.js#mailBody`
- Sends:
  - other `Error: No matching email arrived. Got: …`: after `timeout` (10 seconds by default), with every message's recipient and subject
- Assumes:
  - The first check reads the whole mailbox, so an older matching email counts too; specs call `clearMail` first when that matters.
  - It asks every 300 milliseconds, each time only for what arrived since the last message it saw.

Known quirks:

- **comment-mismatch, open** (`waitformail-comment-says-recipient-or-subject`, found batch 9 (Learn lessons: parts 1–4 and 6)): The doc comment says waitForMail waits for an email "whose recipient or subject matches", but `match` is any predicate on the whole captured message, and specs match on the body.

  Evidence: tests/e2e/helpers.js:106 `/** Wait for an email whose recipient or subject matches, and return it. */`; line 114 `more.find((x) => match(x))` passes the whole captured object (to, subject, message, headers, attachments); tests/e2e/specs/03-forms.spec.js:34 matches on `x.message` only (`/confirm/i.test(x.message) && /cic_adv=confirm/.test(x.message)`); tests/e2e/specs/08-security.spec.js:177 and :187 also test `x.message`.

## `linkIn`

- Id: `tests/e2e/helpers.js#linkIn`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-linkIn` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Finds the first link in an email that matches a pattern, such as the confirmation link, so the test can open it.

- Runs when:
  - test `tests/e2e/specs/*.spec.js`: to follow a link an email carries
- Called by:
  - `tests/e2e/specs/11-admin-workflow.spec.js#readyPartner`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#signUp`
- Sends:
  - other `Error: No link matching <pattern> in: …`
- Assumes:
  - PURE. Only `href="…"` in double quotes counts; `&#038;`, `&#38;` and `&amp;` become `&`.

## `watchQuiet`

- Id: `tests/e2e/helpers.js#watchQuiet`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-watchQuiet` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Starts watching a page's requests and hands back a function, `quiet`, that waits until the page has stopped changing, instead of waiting a fixed time.

- Runs when:
  - test `tests/e2e/specs/07-accessibility.spec.js`: once per test, before the pages load
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - It calls neither inner function itself: it adds `watchQuiet.end` as the page's `requestfinished` and `requestfailed` listener, and hands back `watchQuiet.quiet` for the spec to call.
  - The listeners it adds to the page are never removed, so it is called once per page.

## `watchQuiet.end`

- Id: `tests/e2e/helpers.js#watchQuiet.end`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-watchQuiet-end` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Notes that one of the page's requests has ended.

- Runs when:
  - js-event `requestfinished, requestfailed`: Playwright's events on the page, for every request it made
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `watchQuiet.quiet`

- Id: `tests/e2e/helpers.js#watchQuiet.quiet`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-watchQuiet-quiet` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Waits until, for a quarter of a second, the page has had no request under way, no change to what it shows, and no animation running that will end. It gives up after `max` milliseconds.

- Runs when:
  - test `tests/e2e/specs/07-accessibility.spec.js`: after each `goto` and after scrolling, as `quiet(1200)` and `quiet(900)`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `document.getAnimations()`: running animations and transitions that have an end
  - global `window.ciE2eQuiet`: in the page: when it last changed
  - other `open, net`: `watchQuiet`'s requests under way and the time one was last under way; a request still open sets `net` to now
- Writes:
  - global `window.ciE2eQuiet`: made on the first ask after each page load, with a `MutationObserver` on the whole page that watches added, removed and changed nodes, text, and the `class`, `style` and `hidden` attributes
- Assumes:
  - A page that never goes quiet returns after `max` milliseconds without an error, as a fixed pause would.

## `runCron`

- Id: `tests/e2e/helpers.js#runCron`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-runCron` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Runs one of the site's background tasks now, such as the hourly Portfolio reviews run, and fails the test if it didn't work.

- Runs when:
  - test `tests/e2e/specs/*.spec.js`: the site's WP-Cron is off (`DISABLE_WP_CRON`), so background tasks run only when a test asks
- Called by:
  - `tests/e2e/helpers.js#phDeletes`
  - `tests/e2e/helpers.js#phEvents`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#signUp`
  - `tests/e2e/specs/24-expo-registrations.spec.js#bothAcme`
  - `tests/e2e/specs/26-expo-attendees.spec.js#flushQueue`
  - `tests/e2e/specs/28-expo-program.spec.js#flushQueue`
  - `tests/e2e/specs/29-expo-day.spec.js#flushQueue`
  - `tests/e2e/specs/30-expo-after.spec.js#flushQueue`
  - `tests/e2e/specs/31-expo-return.spec.js#flushQueue`
  - `tests/e2e/specs/34-event-sign-ups.spec.js#sent`
  - `tests/e2e/specs/34-event-sign-ups.spec.js#told`
  - `tests/e2e/specs/35-review-events-on-events.spec.js#flushQueue`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/cron/<hook>`
- Assumes:
  - A failed answer fails the test (`expect(r.ok()).toBeTruthy()`).
  - The route runs only `cic_acct_mailq`, `cic_cron_feeds`, `cic_cron_advising`, `cic_acct_daily`, `cic_rev_hourly`, `cic_expo_daily`, `cic_analytics_flush` and `cic_analytics_erase`; any other hook answers 400, which fails the test.

## `phEvents`

- Id: `tests/e2e/helpers.js#phEvents`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-phEvents` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Sends the server's queued analytics events now, and hands back every event PostHog would have got, oldest first. The test site keeps those requests instead of sending them.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `Server events`
- Calls:
  - `tests/e2e/helpers.js#runCron`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/cron/cic_analytics_flush`: through `runCron`
  - http `GET /wp-json/ci-e2e/v1/posthog`
- Assumes:
  - Only requests with `ok` true count: one caught while PostHog was down (`phDown`) gives no events.

## `phClear`

- Id: `tests/e2e/helpers.js#phClear`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-phClear` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Forgets the PostHog requests the test site caught, the server events still waiting to be sent and the deletions still waiting, so a test starts from none.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `Server events` and `Erasure and Account Deletion`, before each test and after the last
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `DELETE /wp-json/ci-e2e/v1/posthog`: forgets the caught requests, the queued `cic_analytics_q_` options and the pending `cic_analytics_del_` deletions, and unschedules `cic_analytics_erase`
- Assumes:
  - A failed answer fails the test.

## `phDown`

- Id: `tests/e2e/helpers.js#phDown`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-phDown` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Makes PostHog unreachable for the test site (`true`), or reachable again (`false`).

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `Server events` and `Erasure and Account Deletion`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/posthog`: `{ down }`
- Assumes:
  - A failed answer fails the test. The switch stays as set until set again.

## `phDeletes`

- Id: `tests/e2e/helpers.js#phDeletes`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-phDeletes` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Sends the deletions an Erasure or Account Deletion queued now, and hands back every request the test site caught for PostHog's delete endpoint, failed ones too, oldest first.

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `Erasure and Account Deletion`
- Calls:
  - `tests/e2e/helpers.js#runCron`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/cron/cic_analytics_erase`: through `runCron`
  - http `GET /wp-json/ci-e2e/v1/posthog`
- Assumes:
  - Keeps only requests whose `url` contains `/persons/bulk_delete/`, failed ones (`ok` false) too, oldest first.
  - Each call runs the erase task once more, so a call after a failed one is the next try.

## `phPersonal`

- Id: `tests/e2e/helpers.js#phPersonal`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-phPersonal` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Gives the test site a stand-in personal API key for PostHog (`true`), so Erasure can delete from it, or takes it away (`false`).

- Runs when:
  - test `tests/e2e/specs/50-analytics.spec.js`: `Erasure and Account Deletion`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/posthog`: `{ personal }`
- Assumes:
  - A failed answer fails the test. While on, the test site defines `CI_POSTHOG_PERSONAL_KEY` as `phx_e2e_personal` from the next request on, until set off again.

## `ourPhpErrors`

- Id: `tests/e2e/helpers.js#ourPhpErrors`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-ourPhpErrors` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Reads the test site's PHP debug log and hands back the lines that come from the theme or plugin, or from a fatal error.

- Runs when:
  - test `tests/e2e/specs/*.spec.js`: specs that expect no PHP problem at one moment
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `wp-content/debug.log`: through `GET /wp-json/ci-e2e/v1/debug-log`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/debug-log`
- Assumes:
  - Uses the same pattern as `global-teardown.js`: `careers-industry`, `ci-e2e`, `PHP Fatal` or `PHP Parse`.

## `restNonce`

- Id: `tests/e2e/helpers.js#restNonce`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-restNonce` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Asks the site for the REST API nonce of whoever is signed in, the code the site's own scripts send with their requests.

- Runs when:
  - test `tests/e2e/specs/*.spec.js`: for requests sent with an `X-WP-Nonce` header
- Called by:
  - `tests/e2e/specs/08-security.spec.js#nonceFor`
  - `tests/e2e/specs/09-editing.spec.js#admin`
  - `tests/e2e/specs/12-blocks.spec.js#admin`
  - `tests/e2e/specs/13-features-in-blocks.spec.js#admin`
  - `tests/e2e/specs/14-site-parts.spec.js#admin`
  - `tests/e2e/specs/16-privacy.spec.js#register`
  - `tests/e2e/specs/19-features.spec.js#admin`
  - `tests/e2e/specs/21-motion.spec.js#admin`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#nonceOf`
  - `tests/e2e/specs/22-portfolio-reviews.spec.js#signUp~2`
  - `tests/e2e/specs/23-meetings.spec.js#nonceFor`
  - `tests/e2e/specs/24-expo-registrations.spec.js#api`
  - `tests/e2e/specs/24-expo-registrations.spec.js#postLogo`
  - `tests/e2e/specs/25-expo-pages.spec.js#api`
  - `tests/e2e/specs/26-expo-attendees.spec.js#api`
  - `tests/e2e/specs/27-expo-site.spec.js#api`
  - `tests/e2e/specs/28-expo-program.spec.js#api`
  - `tests/e2e/specs/29-expo-day.spec.js#api`
  - `tests/e2e/specs/30-expo-after.spec.js#api`
  - `tests/e2e/specs/31-expo-return.spec.js#api`
  - `tests/e2e/specs/32-partner-orgs.spec.js#api`
  - `tests/e2e/specs/32-partner-orgs.spec.js#postLogo`
  - `tests/e2e/specs/34-event-sign-ups.spec.js#nonceOf`
  - `tests/e2e/specs/34-event-sign-ups.spec.js#rest`
  - `tests/e2e/specs/34-event-sign-ups.spec.js#signUp`
  - `tests/e2e/specs/35-review-events-on-events.spec.js#rest`
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#rest`
  - `tests/e2e/specs/38-career-interests.spec.js#cards`
  - `tests/e2e/specs/38-career-interests.spec.js#me`
  - `tests/e2e/specs/38-career-interests.spec.js#save`
  - `tests/e2e/specs/40-job-pay.spec.js#submit`
  - `tests/e2e/specs/42-contacts.spec.js#formNonce`
  - `tests/e2e/specs/43-relationships-page.spec.js#rel`
  - `tests/e2e/specs/50-analytics.spec.js#member`
  - `tests/e2e/specs/50-analytics.spec.js#who`
  - `tests/e2e/specs/57-bulk-actions.spec.js#bulk`
- Sends:
  - http `GET /wp-admin/admin-ajax.php?action=rest-nonce`
- Assumes:
  - `on` is a page or a browser context (both have `.request`) or a request context; signed out, the answer is `0`.

## `day`

- Id: `tests/e2e/helpers.js#day`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-day` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Gives the date a number of days from today in Chicago, written like `2027-02-09`.

- Runs when:
  - test `tests/e2e/specs/*.spec.js`: the Event specs (33 to 36) import it, to give Events dates relative to today; some other specs have a `day` of their own
- Called by:
  - `tests/e2e/specs/33-site-events.spec.js#workshop`
  - `tests/e2e/specs/34-event-sign-ups.spec.js#workshop`
  - `tests/e2e/specs/34-event-sign-ups.spec.js#workshop~2`
  - `tests/e2e/specs/34-event-sign-ups.spec.js#workshop~3`
  - `tests/e2e/specs/34-event-sign-ups.spec.js#workshop~4`
  - `tests/e2e/specs/35-review-events-on-events.spec.js#make`
  - `tests/e2e/specs/35-review-events-on-events.spec.js#reviews`
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#label`
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#series`
  - `tests/e2e/specs/36-series-and-site-calendar.spec.js#ymd`
- Assumes:
  - Today is today in Chicago; the days are counted on the calendar in UTC, so a clock change never skips or repeats one.

## `uniq`

- Id: `tests/e2e/helpers.js#uniq`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-uniq` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Makes a short word no other run has used, to put in titles and addresses so each run's are new.

- Runs when:
  - test `tests/e2e/specs/*.spec.js`: for titles, names and addresses a run hasn't used
- Called by:
  - `tests/e2e/specs/35-review-events-on-events.spec.js#make`
  - `tests/e2e/specs/35-review-events-on-events.spec.js#publicly`
- Assumes:
  - The milliseconds since 1970 in base 36, then up to four random characters: unique in practice, not guaranteed.

## `watchErrors`

- Id: `tests/e2e/helpers.js#watchErrors`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-watchErrors` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Starts collecting every JavaScript error a page throws, and hands back the list, which fills as errors happen.

- Runs when:
  - test `tests/e2e/specs/*.spec.js`: the test checks the returned list is empty
- Called by:
  - `tests/e2e/specs/27-expo-site.spec.js#open`
  - `tests/e2e/specs/27-expo-site.spec.js#shown`
- Reads:
  - other `pageerror`: Playwright's event for an error the page's own JavaScript threw and didn't catch
- Assumes:
  - It fails nothing itself: it hands back a list that fills as errors happen, and the test checks it.

## `leaveDashboard`

- Id: `tests/e2e/helpers.js#leaveDashboard`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-leaveDashboard` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Moves every open page of the browser that is in the WordPress dashboard to a blank page, so no dashboard page keeps sending requests of its own. They stay signed in.

- Runs when:
  - test `tests/e2e/specs/27-expo-site.spec.js`: before checking an upgrade that only a dashboard visit runs
  - test `tests/e2e/specs/29-expo-day.spec.js`: the same
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - redirect `about:blank`: for every open page whose address is under `/wp-admin/`, in every browser context

## `openTab`

- Id: `tests/e2e/helpers.js#openTab`
- Page: `/codebase/checking-and-shipping/tests/e2e/helpers/#fn-openTab` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx`)

Opens another tab of an admin page from the row of tabs above it, waits for the new page, and checks the row marks that tab as the current one.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: Partners › Contacts and Import and export, in two screen tests
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: Jobs › New prospects, then Jobs › Saved
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.nav-tab-wrapper .nav-tab`: the tab named `label`, and the one marked `nav-tab-active`
- Assumes:
  - The page has the tab row cic_hub_nav() prints, and its tabs are links that load a new page.
