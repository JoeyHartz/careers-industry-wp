# tests/e2e/specs/08-security.spec.js

The security spec. Who can reach which REST route, cross-site requests, private resumes, partner sign-up and two-step verification, lockouts, acting on someone's behalf, and hostile text in an Event, an inquiry and a section's wording.

This file attacks the test site the way a stranger, a curious student or a careless staff member might, and checks that each attempt fails. Its thirteen end-to-end tests are in six groups:

Page: `/codebase/checking-and-shipping/tests/e2e/specs/08-securityspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/08-security.spec.mdx`)

Documented: 6. With facts: 6.

## `json`

- Id: `tests/e2e/specs/08-security.spec.js#json`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/08-securityspec/#fn-json` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/08-security.spec.mdx`)

Reads an answer as JSON, or hands back an empty object when the answer isn't JSON.

- Runs when:
  - test `tests/e2e/specs/08-security.spec.js`: the advising, private files and sign-in tests, and the second acting test, to read an answer's body
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE apart from reading the answer: a body that isn't JSON becomes `{}` instead of an error.

## `nonceFor`

- Id: `tests/e2e/specs/08-security.spec.js#nonceFor`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/08-securityspec/#fn-nonceFor` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/08-security.spec.mdx`)

Opens the dashboard in a signed-in tab, then hands back the REST nonce for that person.

- Runs when:
  - test `tests/e2e/specs/08-security.spec.js`: most tests in "who can reach which route", "private files" and "section wording", after `login`
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-admin/`: a student is sent on to their account page by signin.php; the nonce request still works
- Assumes:
  - The page is already signed in; signed out, the nonce comes back as `0`.

Known quirks:

- **text-mismatch, open** (`e2e-readme-spec08-resume-admins`, found batch 8b (Checking & shipping: the end-to-end test specs)): tests/e2e/README.md says spec 08 checks that a resume opens for "its owner and Administrators". The spec never opens one as an Administrator.

  "a resume opens only for its owner, through a signed link, and must be a real PDF" tries the owner, a signed-out visitor, the Contributor, a tampered signature and a later expiry. cic_file_can_view does allow manage_options, but no test checks it. The note is anchored to nonceFor, the named helper that test uses, because the test itself has no unit.

  Evidence: tests/e2e/README.md:18 (`08-security` row); tests/e2e/specs/08-security.spec.js:123-160; careers-industry-core/inc/accounts/files.php:165-176

## `isPublic`

- Id: `tests/e2e/specs/08-security.spec.js#isPublic`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/08-securityspec/#fn-isPublic` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/08-security.spec.mdx`)

Says whether anyone may call a route: it is in `PUBLIC`, or it is a sign-in route under `/ci/v1/auth/`.

- Runs when:
  - test `tests/e2e/specs/08-security.spec.js`: "anonymous visitors are refused everywhere but the public routes", once per route
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `PUBLIC`: the routes anyone may call, in the same `test.describe`
- Assumes:
  - PURE. Every route under `/ci/v1/auth/` counts as public, so none of them is checked.

## `tries`

- Id: `tests/e2e/specs/08-security.spec.js#tries`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/08-securityspec/#fn-tries` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/08-security.spec.mdx`)

Signs in six times in a row with the same wrong password, and lists the six answers' status codes.

- Runs when:
  - test `tests/e2e/specs/08-security.spec.js`: "wrong passwords lock an account", for the real account and for the unknown address
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/auth/signin`: six times in a row, with the password `Wrong-pass-123!`
- Assumes:
  - The rate limits were cleared before it runs, so the per-connection limit doesn't cut the six tries short.

## `attrs`

- Id: `tests/e2e/specs/08-security.spec.js#attrs`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/08-securityspec/#fn-attrs` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/08-security.spec.mdx`)

Writes a text section's block attributes, with the wording `t`, the way WordPress writes them in a page's content.

- Runs when:
  - test `tests/e2e/specs/08-security.spec.js`: "encoded markup in plain wording is drawn as text", through `sec`
- Called by:
  - `tests/e2e/specs/08-security.spec.js#sec`
- Assumes:
  - PURE. Writes `--`, `<`, `>` and `&` as `\u` codes, as WordPress writes block attributes, so a payload can't end the block comment.

## `sec`

- Id: `tests/e2e/specs/08-security.spec.js#sec`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/08-securityspec/#fn-sec` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/08-security.spec.mdx`)

Writes a whole text section block, with the wording `t`, as it would sit in a page's content.

- Runs when:
  - test `tests/e2e/specs/08-security.spec.js`: "encoded markup in plain wording is drawn as text": two pages and one post
- Calls:
  - `tests/e2e/specs/08-security.spec.js#attrs`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. Always the section `any.text`.
