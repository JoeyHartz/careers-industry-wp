# tests/e2e/specs/60-account-overview.spec.js

The end-to-end tests of an Administrator's account page Overview. It shows WordPress Home's Needs attention, Coming up and My tasks from the same data, with the same numbers, rows and links; My tasks only with Manage relationships; and the Overview meets WCAG 2.2 AA in light and dark mode.

An Administrator's account page on the site opens on an Overview. Its top half shows the same three lists as Home, the first screen staff see in the WordPress admin: Needs attention, Coming up and My tasks. Both pages get them from the same functions, so they should always agree. This file's three end-to-end tests open Home, read what it shows, then open the account page and check the Overview shows the same.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/60-account-overviewspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/60-account-overview.spec.mdx`)

Documented: 7. With facts: 7.

## `givePermission`

- Id: `tests/e2e/specs/60-account-overview.spec.js#givePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/60-account-overviewspec/#fn-givePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/60-account-overview.spec.mdx`)

Gives the signed-in admin Manage relationships, on Settings › Administration, as 51-home does.

- Runs when:
  - test `tests/e2e/specs/60-account-overview.spec.js`: My tasks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - user-meta `cic_rel_manage`: the admin's, through Settings › Administration's form

## `openOverview`

- Id: `tests/e2e/specs/60-account-overview.spec.js#openOverview`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/60-account-overviewspec/#fn-openOverview` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/60-account-overview.spec.mdx`)

Opens the account page, and waits for the dashboard's data and for the Overview drawn from it.

- Runs when:
  - test `tests/e2e/specs/60-account-overview.spec.js`: every test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#ac-attn`

## `pending`

- Id: `tests/e2e/specs/60-account-overview.spec.js#pending`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/60-account-overviewspec/#fn-pending` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/60-account-overview.spec.mdx`)

Puts `employer5` back to waiting for approval, or approves it again, through the test site's `pending-account` route.

- Runs when:
  - test `tests/e2e/specs/60-account-overview.spec.js`: Needs attention, and My tasks around the accessibility check
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/pending-account`: `login=employer5`

## `texts`

- Id: `tests/e2e/specs/60-account-overview.spec.js#texts`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/60-account-overviewspec/#fn-texts` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/60-account-overview.spec.mdx`)

Reads the text of each element a locator finds, without the spaces around it.

- Runs when:
  - test `tests/e2e/specs/60-account-overview.spec.js`: every test
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `tile`

- Id: `tests/e2e/specs/60-account-overview.spec.js#tile`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/60-account-overviewspec/#fn-tile` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/60-account-overview.spec.mdx`)

Finds the Needs attention tile whose bold label is exactly the one given.

- Runs when:
  - test `tests/e2e/specs/60-account-overview.spec.js`: Needs attention
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `make`

- Id: `tests/e2e/specs/60-account-overview.spec.js#make`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/60-account-overviewspec/#fn-make` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/60-account-overview.spec.mdx`)

Makes one Staff task for the admin, titled "E2E Task Account" and a word, due on the day given, and hands back its ID.

- Runs when:
  - test `tests/e2e/specs/60-account-overview.spec.js`: My tasks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/task-make`

## `row`

- Id: `tests/e2e/specs/60-account-overview.spec.js#row`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/60-account-overviewspec/#fn-row` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/60-account-overview.spec.mdx`)

Finds the My tasks row whose link is exactly "E2E Task Account" and the word given.

- Runs when:
  - test `tests/e2e/specs/60-account-overview.spec.js`: My tasks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
