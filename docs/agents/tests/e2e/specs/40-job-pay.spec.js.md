# tests/e2e/specs/40-job-pay.spec.js

The end-to-end tests of pay on partners' jobs. A job sent without pay, its period or its benefits is refused, field by field; one sent with them is stored and, once approved, is on the job feed with its figures; a job sent before pay was required keeps its old pay line; the automated feed's jobs gain no fields; staff edit the pay in the review queue, under the same rules.

A partner who sends a job must say what it pays: the lowest pay (or the only figure), whether it is hourly or yearly, and the benefits, with an optional highest pay. This file holds the end-to-end tests of that, from the route that takes a job, through staff's review queue, to the job feed that shows it. Its first comment says the same in five lines.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/40-job-payspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/40-job-pay.spec.mdx`)

Documented: 6. With facts: 6.

## `openForm`

- Id: `tests/e2e/specs/40-job-pay.spec.js#openForm`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/40-job-payspec/#fn-openForm` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/40-job-pay.spec.mdx`)

Opens the account page's Jobs tab with the job form showing.

- Runs when:
  - test `tests/e2e/specs/40-job-pay.spec.js`: the two tests that use the form
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#ax-job`: the form, opened with the Post a job action when the tab shows the list
- Sends:
  - http `GET /account/#jobs`

## `fillJob`

- Id: `tests/e2e/specs/40-job-pay.spec.js#fillJob`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/40-job-payspec/#fn-fillJob` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/40-job-pay.spec.mdx`)

Fills the job form's fields other than the pay.

- Runs when:
  - test `tests/e2e/specs/40-job-pay.spec.js`: the two tests that use the form
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `the form's Role, Best for, Kind of job, Location, Region and Where students apply fields`: filled by label; the pay fields are left to the test

## `job`

- Id: `tests/e2e/specs/40-job-pay.spec.js#job`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/40-job-payspec/#fn-job` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/40-job-pay.spec.mdx`)

Makes a job with every field but the pay filled in, under the title it is given.

- Runs when:
  - test `tests/e2e/specs/40-job-pay.spec.js`: tests 1, 2, 4 and 5, which add the pay fields they want
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `submit`

- Id: `tests/e2e/specs/40-job-pay.spec.js#submit`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/40-job-payspec/#fn-submit` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/40-job-pay.spec.mdx`)

Sends a job to the route `POST /wp-json/ci/v1/me/jobs` as the person signed in on the page, the way the account page's script does.

- Runs when:
  - test `tests/e2e/specs/40-job-pay.spec.js`: tests 1, 2, 4 and 5
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ status, body }`: the answer; `body` is `null` when it isn't JSON
- Sends:
  - http `POST /wp-json/ci/v1/me/jobs`: with the page's sign-in and `X-WP-Nonce`
- Assumes:
  - The page is signed in as someone who may submit jobs.

## `feed`

- Id: `tests/e2e/specs/40-job-pay.spec.js#feed`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/40-job-payspec/#fn-feed` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/40-job-pay.spec.mdx`)

Reads the public job feed, `GET /wp-json/ci/v1/jobs`, both as a list and as the text the site sent.

- Runs when:
  - test `tests/e2e/specs/40-job-pay.spec.js`: tests 2 to 6
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `{ jobs, text }`: the list, and the raw text to see how numbers are written
- Sends:
  - http `GET /wp-json/ci/v1/jobs`: signed out

## `queued`

- Id: `tests/e2e/specs/40-job-pay.spec.js#queued`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/40-job-payspec/#fn-queued` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/40-job-pay.spec.mdx`)

Finds the review queue's form for one waiting job, by the job's title.

- Runs when:
  - test `tests/e2e/specs/40-job-pay.spec.js`: tests 4 to 6, on the review queue
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `form.cic-sub`: the waiting job's form, found by its `e_title` value
- Assumes:
  - The title is unique among the jobs waiting in the queue.
