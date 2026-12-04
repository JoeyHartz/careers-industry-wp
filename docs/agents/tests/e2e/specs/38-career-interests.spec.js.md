# tests/e2e/specs/38-career-interests.spec.js

The end-to-end tests of Career Interests. A student ticks Pathways and Industries on the Pathways page, after setting up and in My interests; each tick is saved on its own; faculty, partners and alumni see them only when the student shares them; staff see them on the account screen, in a report, and before trashing a Pathway someone ticked.

A student's Career Interests are the Pathways and Industries they tick as work they want to go into. This file holds the end-to-end tests of that feature, from the saving route to every screen that shows the ticks. Its first comment says the same in one line: students tick, staff see every student's, and faculty, partners and alumni see them only when the student shares them. It also names the design note the feature was built from, step 2 of the Pathways and Career Interests design.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/38-career-interestsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/38-career-interests.spec.mdx`)

Documented: 12. With facts: 12.

## `person`

- Id: `tests/e2e/specs/38-career-interests.spec.js#person`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/38-career-interestsspec/#fn-person` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/38-career-interests.spec.mdx`)

Asks the test site what it holds for one person: their kind of account, their stored and shown ticks, whether they were asked, what they share, and the choices on offer.

- Runs when:
  - test `tests/e2e/specs/38-career-interests.spec.js`: most tests, to check what a save did, often inside `expect.poll`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ id, login, kind, stored, shown, asked, share, options }`: the answer; not checked for an error status
- Sends:
  - http `GET /wp-json/ci-e2e/v1/ci-person?who=<login>`

## `setPerson`

- Id: `tests/e2e/specs/38-career-interests.spec.js#setPerson`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/38-career-interestsspec/#fn-setPerson` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/38-career-interests.spec.mdx`)

Makes a person, or changes one, the way a test needs: their kind of account, major, class, ticks and sharing.

- Runs when:
  - test `tests/e2e/specs/38-career-interests.spec.js`: most tests, to set a person up before checking
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ id, login, password }`: the password only for an account the route made or converted
- Sends:
  - http `POST /wp-json/ci-e2e/v1/ci-person`: JSON `{ who, as?, major?, year?, picks?, share? }`
- Assumes:
  - The route writes `picks` and `share` straight onto the account, replacing what was there.

Known quirks:

- **question, open** (`spec38-student-major-not-restored`, found batch 8b (Checking & shipping: the end-to-end test specs)): The spec changes the fixture `student`'s major from Industrial Design (`id`) to Graphic Design (`gd`) and never changes it back. `ci-reset` and the afterAll clear only ticks, sharing and the asked mark.

  Spec 39 is the only file after 38 in name order, and none of its tests depends on `student`'s major, so nothing fails today. A later spec that relied on the fixture `student` being Industrial Design would pass on its own and fail after spec 38 on the same site.

  Evidence: tests/e2e/setup.sh:39 gives `student` `cic_major` = `id` (student2 and student3 are `gd`, :47); tests/e2e/specs/38-career-interests.spec.js:188 and :500 call `setPerson` with `major: 'gd'` for `student`. The class years set at :500-502 equal the fixtures' own (this year + 1). The afterAll at :32-36 and its comment at :31 promise only "nothing ticked and nothing shared, no throwaway accounts, and the 20 Pathways". tests/e2e/mu-plugins/ci-e2e.php:2811-2817 (`ci-reset`) deletes only `cic_career_interests`, `cic_ci_asked` and `cic_share`.
- **question, open** (`spec38-older-consent-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "someone already sharing does not start sharing Career Interests" sets up its sharing through `ci-person`, which stamps today's consent version. So it never tries a consent given before the fifth item existed, which is the case its name describes.

  The test shows that opening the profile neither ticks the new box nor saves anything. It does not cover whether an account with an older consent record is treated differently.

  Evidence: tests/e2e/specs/38-career-interests.spec.js:162-169; tests/e2e/mu-plugins/ci-e2e.php:2763-2772 writes `cic_share` with `'version' => CIC_CONSENT_VERSION` (2026-11-24, careers-industry-core/inc/accounts/policies.php:208).

## `signInAs`

- Id: `tests/e2e/specs/38-career-interests.spec.js#signInAs`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/38-career-interestsspec/#fn-signInAs` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/38-career-interests.spec.mdx`)

Signs a throwaway account in through WordPress's sign-in form, with the login and password `setPerson` handed back.

- Runs when:
  - test `tests/e2e/specs/38-career-interests.spec.js`: the tests that sign in a throwaway account
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#login_error`: must be absent
- Writes:
  - cookie `wordpress_*`: the sign-in cookies are removed, `wordpress_test_cookie` kept, then the form sets new ones
  - dom `#user_login, #user_pass`: the login and the password typed into the sign-in form
- Sends:
  - http `GET /wp-login.php`
  - http `POST /wp-login.php`: the form, with the login and password

Known quirks:

- **question, open** (`spec38-refused-save-any-failure-passes`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "a student awaiting approval can save; a declined or suspended account cannot" checks only that the declined and suspended saves did not succeed. Any failure (401, 403, 500) passes, not only the plugin's refusal.

  Checking that `r.status()` is 400 and checking the message, as the test for staff does, would prove that the refusal comes from `cic_ci_can_edit` and not from an error somewhere else. The stored list is also checked, so a save that wrongly went through would still be caught.

  Evidence: tests/e2e/specs/38-career-interests.spec.js:74 `expect(r.ok(), as).toBe(ok)`. Compare :60-61, which checks for status 400 and the message "Career interests are for student accounts." that the route returns at careers-industry-core/inc/accounts/career-interests.php:335 through `cic_bad` (careers-industry-core/inc/accounts/rest.php:330).

## `me`

- Id: `tests/e2e/specs/38-career-interests.spec.js#me`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/38-career-interestsspec/#fn-me` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/38-career-interests.spec.mdx`)

Reads the signed-in person's own account data, as the account page does.

- Runs when:
  - test `tests/e2e/specs/38-career-interests.spec.js`: "a student saves Career Interests…", "only students can save" and "after conversion to alumni…"
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `the account data`: the tests read `careerInterests` and `ciOptions`
- Sends:
  - http `GET /wp-json/ci/v1/me`: with the `X-WP-Nonce` header

## `save`

- Id: `tests/e2e/specs/38-career-interests.spec.js#save`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/38-career-interestsspec/#fn-save` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/38-career-interests.spec.mdx`)

Sends a Career Interests save as the signed-in person, with whatever body the test gives.

- Runs when:
  - test `tests/e2e/specs/38-career-interests.spec.js`: the storing tests, the conversion test and "a save must say what it changes"
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/me/career-interests`: with the `X-WP-Nonce` header and the test's body as JSON

## `set`

- Id: `tests/e2e/specs/38-career-interests.spec.js#set`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/38-career-interestsspec/#fn-set` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/38-career-interests.spec.mdx`)

Changes the test's Pathway "Passing fancy" through WordPress's REST API, and checks the change was accepted.

- Runs when:
  - test `tests/e2e/specs/38-career-interests.spec.js`: twice in "a Pathway set to draft or trashed…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/wp/v2/ci_pathway/<id>`: staff's nonce and the fields to change; the answer must be a success

## `cards`

- Id: `tests/e2e/specs/38-career-interests.spec.js#cards`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/38-career-interestsspec/#fn-cards` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/38-career-interests.spec.mdx`)

Signs one viewer in and reads `student2`'s directory card twice: from the directory list and from the card's own address.

- Runs when:
  - test `tests/e2e/specs/38-career-interests.spec.js`: "Career Interests reach faculty, partners and alumni only when the student shares them", once per viewer
- Calls:
  - `tests/e2e/helpers.js#login`
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request ``student2`'s card in the list and the full card`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/dir-terms?login=<who>&on=1`
  - http `GET /wp-json/ci/v1/directory`
  - http `GET /wp-json/ci/v1/directory/<id>`

## `tick`

- Id: `tests/e2e/specs/38-career-interests.spec.js#tick`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/38-career-interestsspec/#fn-tick` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/38-career-interests.spec.mdx`)

Finds a tick box on the page by the name it is labeled with.

- Runs when:
  - test `tests/e2e/specs/38-career-interests.spec.js`: the tests of ticking on the Pathways page
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `checkbox named exactly `name``: by its accessible name

Known quirks:

- **bug, open** (`spec38-ci-live-not-reset-in-finally`, found batch 8b (Checking & shipping: the end-to-end test specs)): The test "signed out, the page asks you to sign in; faculty, partners, alumni and staff see no ticks" turns accounts live with `ci-live?on=1`. It turns them off again only in its last line, which is not in a `finally`, so a failure in between leaves accounts live on that site for every test that follows.

  The test itself has no name, so the note is filed under `tick`, the nearest named function: it sits in the "Ticking on the Pathways page" group that `tick` serves. Effects: (1) In a full local run (workers: 1, files in name order), spec 39 runs next, and its check at 39-pathway-pages.spec.js:351 that a signed-out visitor gets no `[data-ci-tick]` fails. (2) In CI (retries: 1), Playwright runs a serial file again from the start, and the beforeAll's `ci-reset` does not turn accounts back off, so the retry fails at :312 too. Moving the `?on=0` into a `finally`, as spec 39's snapshot and page-move tests do, or into the afterAll would keep the change inside this test.

  Evidence: tests/e2e/specs/38-career-interests.spec.js:313 posts `ci-live?on=1`; :326 posts `ci-live?on=0` as the test's last line; the afterAll at :32-36 does not reset it; tests/e2e/mu-plugins/ci-e2e.php:2786-2800 (`ci-live`) writes `cic_acct['live']`, and `ci-reset` (:2804-2830) does not touch it. The only other spec that posts `ci-live` is spec 39 (:352 and :355, inside one test). setup.sh and global-setup.js never set `live`. While accounts are live, a signed-out page gets the sign-in link inside `[data-ci-tick]` (careers-industry/assets/js/site.js:493-494).

## `item`

- Id: `tests/e2e/specs/38-career-interests.spec.js#item`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/38-career-interestsspec/#fn-item` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/38-career-interests.spec.mdx`)

Finds a student's card in the students directory by the name in its heading.

- Runs when:
  - test `tests/e2e/specs/38-career-interests.spec.js`: "the directory shows shared Career Interests and filters by Pathway and Industry"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#ax-dir .ac-item`: the card with a heading of that name

## `acctUrl`

- Id: `tests/e2e/specs/38-career-interests.spec.js#acctUrl`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/38-career-interestsspec/#fn-acctUrl` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/38-career-interests.spec.mdx`)

Builds the address of one person's staff account screen.

- Runs when:
  - test `tests/e2e/specs/38-career-interests.spec.js`: the conversion test and "the staff account screen shows a student's Career Interests…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `count`

- Id: `tests/e2e/specs/38-career-interests.spec.js#count`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/38-career-interestsspec/#fn-count` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/38-career-interests.spec.mdx`)

Finds the Students cell of one row of the Career Interests report: the row for a kind, a name, Graphic Design and a class year.

- Runs when:
  - test `tests/e2e/specs/38-career-interests.spec.js`: six times in "the Career Interests report counts approved students and past classes…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `table.widefat tbody tr td:nth-child(5)`: of the row matching kind, name, Graphic Design and year
- Assumes:
  - The name holds no regular-expression character other than `&`: only `&` is escaped.

Known quirks:

- **question, open** (`spec38-count-escapes-only-ampersand`, found batch 8b (Checking & shipping: the end-to-end test specs)): `count` builds regular expressions from the kind and the Pathway's name but escapes only `&`. `&` has no special meaning in a regular expression, so a name with `(`, `+`, `.` or a similar character would be read as part of the pattern.

  The names the test passes (Brand & identity, Type & lettering, and the empty name) contain none of those characters, so it works today. The escape changes nothing.

  Evidence: tests/e2e/specs/38-career-interests.spec.js:510, `name.replace(/[&]/g, '\\&')`; spec 39 escapes every special character for the same job at tests/e2e/specs/39-pathway-pages.spec.js:195.

## `status`

- Id: `tests/e2e/specs/38-career-interests.spec.js#status`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/38-career-interestsspec/#fn-status` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/38-career-interests.spec.mdx`)

Reads the current status of the test's Pathway "Soon gone": `publish`, `draft` or `trash`.

- Runs when:
  - test `tests/e2e/specs/38-career-interests.spec.js`: twice in "trashing a Pathway or Industry students ticked asks first…"
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `pathways[].status`: of the test's Pathway, found by ID
- Sends:
  - http `GET /wp-json/ci-e2e/v1/pathways-state`
