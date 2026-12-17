# tests/e2e/specs/57-bulk-actions.spec.js

The end-to-end tests of Bulk actions on the Organizations list. Each action, Move to Trash from a row, the panel and the bar with Undo, the Members guard on every screen, the Trash kept, selecting a long list, the keyboard, WCAG 2 AA at 320px, and the routes' doors.

This file holds the end-to-end tests of Bulk actions on Partners › Organizations, added on 17 December 2026 (phase 1, Organizations). It checks the browser side, `relationships-bulk.js`, the routes in `bulk.php`, and the Trash rules in `trash.php`, as staff meet them.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actionsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actions.spec.mdx`)

Documented: 13. With facts: 13.

## `permission`

- Id: `tests/e2e/specs/57-bulk-actions.spec.js#permission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actionsspec/#fn-permission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actions.spec.mdx`)

Gives or takes Manage relationships for `admin`, on Settings › Administration, as spec 43 does.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - user-meta `cic_rel_manage`: through Settings › Administration

## `seed`

- Id: `tests/e2e/specs/57-bulk-actions.spec.js#seed`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actionsspec/#fn-seed` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actions.spec.mdx`)

Makes the test's Organizations through the `bulk-seed` helper route.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/bulk-seed`

## `org`

- Id: `tests/e2e/specs/57-bulk-actions.spec.js#org`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actionsspec/#fn-org` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actions.spec.mdx`)

What an Organization holds now, from the `bulk-org` helper route.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/bulk-org`

## `find`

- Id: `tests/e2e/specs/57-bulk-actions.spec.js#find`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actionsspec/#fn-find` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actions.spec.mdx`)

Opens the Organizations list and searches it.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `row`

- Id: `tests/e2e/specs/57-bulk-actions.spec.js#row`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actionsspec/#fn-row` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actions.spec.mdx`)

An Organization's row in the list, by its exact name.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `lines`

- Id: `tests/e2e/specs/57-bulk-actions.spec.js#lines`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actionsspec/#fn-lines` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actions.spec.mdx`)

The notice's lines, without its Undo button.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `apply`

- Id: `tests/e2e/specs/57-bulk-actions.spec.js#apply`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actionsspec/#fn-apply` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actions.spec.mdx`)

Chooses a Bulk action by its words and presses Apply.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `confirmNext`

- Id: `tests/e2e/specs/57-bulk-actions.spec.js#confirmNext`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actionsspec/#fn-confirmNext` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actions.spec.mdx`)

Accepts the next confirm, after checking its question.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `openPanel`

- Id: `tests/e2e/specs/57-bulk-actions.spec.js#openPanel`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actionsspec/#fn-openPanel` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actions.spec.mdx`)

Opens an Organization's panel from its name, with its Details fold open, where Move to Trash is.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `bulk`

- Id: `tests/e2e/specs/57-bulk-actions.spec.js#bulk`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actionsspec/#fn-bulk` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actions.spec.mdx`)

Posts to `ci/v1/rel/bulk` (or another `rel/` route) as the signed-in page, with its REST nonce.

- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/rel/bulk`: or another `rel/` route, with X-WP-Nonce

## `hold`

- Id: `tests/e2e/specs/57-bulk-actions.spec.js#hold`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actionsspec/#fn-hold` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actions.spec.mdx`)

Holds every `rel/bulk` request back until the test lets it go, so the test can see the page while the route runs.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `focused`

- Id: `tests/e2e/specs/57-bulk-actions.spec.js#focused`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actionsspec/#fn-focused` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actions.spec.mdx`)

The ID of the element that has the focus.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `axe`

- Id: `tests/e2e/specs/57-bulk-actions.spec.js#axe`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actionsspec/#fn-axe` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/57-bulk-actions.spec.mdx`)

Runs axe on the app for WCAG 2 A and AA, and lists the problems.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.
