# tests/e2e/specs/16-privacy.spec.js

The end-to-end tests of personal data. WordPress's export and erase tools find everything the plugin keeps about a person by email, deleting an account removes what held its email, a busy Review Event or Expo is waited for, deleting the plugin keeps its data unless that is turned on, and the privacy notice says what PostHog collects.

Anyone may ask the careers office for a copy of the personal data the site keeps about them, or ask for it to be erased. Staff answer with WordPress's own tools, Tools › Export Personal Data and Erase Personal Data, which work by email address. The plugin hands those tools one exporter and one eraser for each kind of record it keeps. This file holds nineteen end-to-end tests of them. They check that an export finds every record and no secret, that erasing removes the personal data but keeps the account working, that deleting an account removes the records tied to it, that people who share a Review Session or a Table Registration are told when one side is erased, that deleting the plugin keeps its data unless staff turned that on, and that the privacy notice says what the analytics service PostHog collects.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/16-privacyspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/16-privacy.spec.mdx`)

Documented: 9. With facts: 9.

## `setup`

- Id: `tests/e2e/specs/16-privacy.spec.js#setup`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/16-privacyspec/#fn-setup` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/16-privacy.spec.mdx`)

Asks the test site for a throwaway student with a record of every kind, or, with `kind`, another kind of person, and hands back their email and account id.

- Runs when:
  - test `tests/e2e/specs/16-privacy.spec.js`: most tests, once per throwaway person
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/privacy/setup`: `?kind=` when a kind is given

## `run`

- Id: `tests/e2e/specs/16-privacy.spec.js#run`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/16-privacyspec/#fn-run` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/16-privacy.spec.mdx`)

Asks the test site to run one personal-data job for an email address: export, erase, delete the account, report what's left, or try the plugin's removal.

- Runs when:
  - test `tests/e2e/specs/16-privacy.spec.js`: almost every test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/privacy/run?what=<what>&email=<email>`: `export`, `erase`, `delete`, `state`, `uninstall-dry` or `uninstall-off`

## `ans`

- Id: `tests/e2e/specs/16-privacy.spec.js#ans`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/16-privacyspec/#fn-ans` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/16-privacy.spec.mdx`)

Saves one Session Survey answer for the past session, from the student's or the Reviewer's side, and checks the test site made it.

- Runs when:
  - test `tests/e2e/specs/16-privacy.spec.js`: the test "Portfolio review sessions are exported and erased for the student…", three times
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/rev-answer`: with the past session, `who`, `q`, `label` and `value`
- Assumes:
  - `past` (the session that already happened) is set in the test before it is called.

## `register`

- Id: `tests/e2e/specs/16-privacy.spec.js#register`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/16-privacyspec/#fn-register` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/16-privacy.spec.mdx`)

Signs a test partner in, in a browser context of their own, and gives back a way to call the plugin's REST API as them. With a body, it registers a table at the Expo first.

- Runs when:
  - test `tests/e2e/specs/16-privacy.spec.js`: the first, second and fourth tests of the "Illinois Design Expo Table Registrations" block
- Calls:
  - `tests/e2e/helpers.js#login`
  - `tests/e2e/helpers.js#restNonce`
  - `tests/e2e/specs/16-privacy.spec.js#register.call`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `contexts`: each new browser context, closed by the block's `test.afterAll`
- Sends:
  - http `POST /wp-json/ci/v1/expo/registration`: only when a body is given

Known quirks:

- **question, open** (`spec16-erase-unlinks-registrant-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test title says erasing the only Representative "unlinks who registered", but nothing in the test checks that, and the person erased is a Representative, not employer4 who registered.

  Evidence: tests/e2e/specs/16-privacy.spec.js:337 title; line 341 registers as employer4 with the throwaway person as the only Representative; lines 344-353 check items_removed, the staff alert's subject and message, and that a second erase removes nothing and sends no alert. The comment at lines 277-279 says erasing "unlinks the registrations" a person made, which this test never exercises.

## `register.call`

- Id: `tests/e2e/specs/16-privacy.spec.js#register.call`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/16-privacyspec/#fn-register-call` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/16-privacy.spec.mdx`)

Sends one request to the plugin's REST API as the signed-in partner, and hands back its status code and its body.

- Called by:
  - `tests/e2e/specs/16-privacy.spec.js#register`
- Sends:
  - http `<method> /wp-json/ci/v1/<path>`: as the signed-in partner, with `X-WP-Nonce`

## `at`

- Id: `tests/e2e/specs/16-privacy.spec.js#at`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/16-privacyspec/#fn-at` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/16-privacy.spec.mdx`)

Makes the throwaway person an Expo Attendee, or reads whether they are one, through the test site's route.

- Runs when:
  - test `tests/e2e/specs/16-privacy.spec.js`: the test "an Expo Attendee is exported, erased, and removed with the account"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST or GET /wp-json/ci-e2e/v1/expo-attendee?id=<expo>&email=<email>`

## `held`

- Id: `tests/e2e/specs/16-privacy.spec.js#held`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/16-privacyspec/#fn-held` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/16-privacy.spec.mdx`)

Waits until the test Expo's lock is held, asking again and again for up to 5 seconds.

- Runs when:
  - test `tests/e2e/specs/16-privacy.spec.js`: the test "erasing while the Expo is busy…", after each hold is asked for
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/expo-hold/<id>`: again and again for up to 5 seconds

## `st`

- Id: `tests/e2e/specs/16-privacy.spec.js#st`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/16-privacyspec/#fn-st` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/16-privacy.spec.mdx`)

Reads what is left of the throwaway person's Program records: their pitches, roles and choices, whether the waiting person has the Workshop Place, and the other pitch's co-presenters.

- Runs when:
  - test `tests/e2e/specs/16-privacy.spec.js`: the test "Program Pitches, Program roles and choices are exported and erased…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/expo-priv-state`: with `uid`, `item`, `waiting` and `foreign`

## `st~2`

- Id: `tests/e2e/specs/16-privacy.spec.js#st~2`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/16-privacyspec/#fn-st~2` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/16-privacy.spec.mdx`)

Reads what is left of the throwaway person's Expo Survey records: their surveys, answers and Return Invitations, other people's rows, their opt-out, and the survey's results.

- Runs when:
  - test `tests/e2e/specs/16-privacy.spec.js`: the test "Expo Survey answers, Return Invitations and the opt-out are exported and erased…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/expo-priv-state`: with `uid`, `item` and `waiting`
