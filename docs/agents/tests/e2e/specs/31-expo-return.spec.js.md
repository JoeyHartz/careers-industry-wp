# tests/e2e/specs/31-expo-return.spec.js

End-to-end tests of Return Invitations and the early window. Who staff see to invite, sending once even from three tabs, a failed send that leaves nothing behind, the opt-out link, the account checkbox and the opt-out on My Expo, and only invited organizations registering early.

This file's end-to-end tests check Return Invitations: the emails staff send, once a year, to the people who took part in last year's Expo, asking them back. Then they check the early window, a few days in which only the Partner Organizations that were invited can register a table. The file's comment names the rules, R11 to R13.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

Documented: 17. With facts: 17.

## `as`

- Id: `tests/e2e/specs/31-expo-return.spec.js#as`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-as` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

Hands back a tab signed in as one person, making it the first time and reusing it after that.

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: `test.beforeAll` and the tests that act as a student or a partner
- Calls:
  - `tests/e2e/helpers.js#login`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `pages`
- Writes:
  - global `pages`: the new tab, under the login
- Assumes:
  - `test.afterAll` closes every tab kept in `pages`.

## `api`

- Id: `tests/e2e/specs/31-expo-return.spec.js#api`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-api` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

Sends a request to one of the plugin's `ci/v1` routes as the tab's signed-in person, and hands back the status and the JSON answer.

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: `test.beforeAll`, the account tests and the early-window tests
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `REST`
- Sends:
  - http `<method> /wp-json/ci/v1/<path>`: from `page.request`, with `X-WP-Nonce`

## `submit`

- Id: `tests/e2e/specs/31-expo-return.spec.js#submit`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-submit` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

Clicks something that sends a form, and waits for the page that comes back.

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: through `setEarly` and `send`, and the failed Send test
- Called by:
  - `tests/e2e/specs/31-expo-return.spec.js#send`
  - `tests/e2e/specs/31-expo-return.spec.js#setEarly`

## `chicagoDay`

- Id: `tests/e2e/specs/31-expo-return.spec.js#chicagoDay`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-chicagoDay` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

A calendar day some number of days from today in Chicago, as noon UTC on that date.

- Called by:
  - `tests/e2e/specs/31-expo-return.spec.js#monthDay`
  - `tests/e2e/specs/31-expo-return.spec.js#ymd`
- Reads:
  - global `TZ`

## `ymd`

- Id: `tests/e2e/specs/31-expo-return.spec.js#ymd`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-ymd` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

A day some number of days from today in Chicago, written as the date fields take it.

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: the early-window tests
- Calls:
  - `tests/e2e/specs/31-expo-return.spec.js#chicagoDay`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `monthDay`

- Id: `tests/e2e/specs/31-expo-return.spec.js#monthDay`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-monthDay` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

A day some number of days from today in Chicago, written as the site writes it, like "November 20".

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: "while the early window is on, only invited organizations can register"
- Calls:
  - `tests/e2e/specs/31-expo-return.spec.js#chicagoDay`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `flushQueue`

- Id: `tests/e2e/specs/31-expo-return.spec.js#flushQueue`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-flushQueue` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

Runs the plugin's mail queue now, so the emails waiting in it are sent to the test mailbox.

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: `test.beforeAll`, `test.afterAll` and before each mailbox check
- Calls:
  - `tests/e2e/helpers.js#runCron`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/cron/cic_acct_mailq`: through `runCron`

## `invites`

- Id: `tests/e2e/specs/31-expo-return.spec.js#invites`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-invites` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

Reads the Return Invitations in the test mailbox.

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: the Send tests and the opt-out tests
- Calls:
  - `tests/e2e/helpers.js#mail`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `SUBJECT`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/mail`: through `mail`

## `reg`

- Id: `tests/e2e/specs/31-expo-return.spec.js#reg`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-reg` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

Builds the data for a table registration with one Representative.

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: `test.beforeAll` and the early-window tests, for each table registered
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `setEarly`

- Id: `tests/e2e/specs/31-expo-return.spec.js#setEarly`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-setEarly` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

Sets the early window's two dates on the new Expo's details form, as staff do, and saves.

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: the two early-window tests
- Calls:
  - `tests/e2e/specs/31-expo-return.spec.js#submit`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `NEXT`: the new Expo's ID
  - global `EXPO_ADMIN`
- Writes:
  - dom `#expo-early-from and #expo-early-to`
- Sends:
  - http `POST /wp-admin/admin.php`: the details form, by pressing "Save details"

## `names`

- Id: `tests/e2e/specs/31-expo-return.spec.js#names`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-names` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

Finds the names listed in one group of the Return Invitations box.

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: "staff see who gets a Return Invitation…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#expo-returns [data-grp] label.cic-ret__who`

## `state`

- Id: `tests/e2e/specs/31-expo-return.spec.js#state`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-state` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

Reads the new Expo's recorded Return Invitations and whether they count as sent.

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: "a Send that can't be recorded…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `NEXT`
  - global `E2E`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/expo-returns-fail?expo=<id>`

## `state~2`

- Id: `tests/e2e/specs/31-expo-return.spec.js#state~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-state~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

The same reading as `state`, in the test of refused Sends.

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: "Send is refused with another form's nonce…", before and after
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `NEXT`
  - global `E2E`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/expo-returns-fail?expo=<id>`

## `send`

- Id: `tests/e2e/specs/31-expo-return.spec.js#send`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-send` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

Presses Send in one tab's Return Invitations box and waits for the screen that comes back.

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: "Send: once, to the ticked people only…", three times
- Calls:
  - `tests/e2e/specs/31-expo-return.spec.js#submit`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#expo-returns`: its Send button
- Sends:
  - http `POST /wp-admin/admin.php`: the Return Invitations form, by pressing Send

## `to`

- Id: `tests/e2e/specs/31-expo-return.spec.js#to`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-to` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

Finds the text of the Return Invitation sent to one address.

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: "Send: once, to the ticked people only…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `ms`: the test's Return Invitations

Known quirks:

- **comment-mismatch, open** (`spec31-send-later-comment-sends-nothing`, found batch 8b (Checking & shipping: the end-to-end test specs)): The comment "a Send later still sends nothing" is followed by no Send: the test only runs the mail queue again and counts the same four invitations.

  What the lines prove is that nothing more was left queued. A Send after the invitations went out is not tried there; the screen has no Send button by then (line 271), and the stale-tab Send at line 248 is the closest the test comes.

  Evidence: tests/e2e/specs/31-expo-return.spec.js lines 275-278: the tabs are closed, then `// a Send later still sends nothing`, `await flushQueue(request);`, `expect((await invites(request)).length).toBe(4);`. The stale tab's Send was at line 248, before the first flush.

## `optoutParts`

- Id: `tests/e2e/specs/31-expo-return.spec.js#optoutParts`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-optoutParts` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

Reads the person's number and the signature from the opt-out link in an email.

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: the opt-out link test and the My Expo opt-out test
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `out`

- Id: `tests/e2e/specs/31-expo-return.spec.js#out`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/31-expo-returnspec/#fn-out` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/31-expo-return.spec.mdx`)

Reads, through the opt-out link's REST address, whether Ada Student is opted out.

- Runs when:
  - test `tests/e2e/specs/31-expo-return.spec.js`: the My Expo opt-out test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `u`
  - global `sig`
  - global `REST`
- Sends:
  - http `GET /wp-json/ci/v1/expo/optout?u=<id>&sig=<sig>`

Known quirks:

- **question, open** (`spec31-opt-out-once-checks-answers-only`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "the account opt-out is saved once however often it is sent" checks only the answers, so it can't tell whether a repeat writes again.

  If the early return were removed, both answers would be the same and the test would still pass, while the opt-out time moved and a second log line was written. Checking the meta's time or the log count would make the test's name true.

  Evidence: tests/e2e/specs/31-expo-return.spec.js lines 348-355: two `POST me/expo-invites { out: true }` and `expoInvites` false. `cic_expo_set_invites` (careers-industry-core/inc/expo/returns.php lines 82-92) returns early when nothing changes, else rewrites the user meta `cic_expo_no_invites` with `time()` and logs `expo_optout`.
