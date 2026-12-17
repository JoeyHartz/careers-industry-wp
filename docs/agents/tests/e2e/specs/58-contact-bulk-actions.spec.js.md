# tests/e2e/specs/58-contact-bulk-actions.spec.js

The end-to-end tests of Bulk actions on the Contacts list. Add tag, Remove tag and Set Organization with the account rule, the bar kept when drawn again, Move to Trash from a row, the panel and the bar with Undo, the keyboard, WCAG 2 AA at 320px, a forged action without Manage relationships, and the Help.

This file holds the end-to-end tests of Bulk actions on Partners › Contacts, added on 17 December 2026 (phase 2, Contacts). It checks the browser side, `relationships-bulk.js`, and the routes in `bulk.php` with the kind `contact`, as staff meet them. Spec 57 checks the same on the Organizations list.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

Documented: 20. With facts: 20.

## `reset`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#reset`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-reset` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

Deletes the spec's test data: `contact-reset`, then `contact-bulk-tags`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/contact-reset`
  - http `POST /wp-json/ci-e2e/v1/contact-bulk-tags`

## `permission`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#permission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-permission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

Gives or takes Manage relationships for `admin`, on Settings › Administration, as spec 57 does.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - user-meta `cic_rel_manage`: through Settings › Administration

## `make`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#make`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-make` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

Makes a Contact through spec 42's `contact-make`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/contact-make`

## `makeOrg`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#makeOrg`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-makeOrg` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

Makes a published Organization through spec 42's `contact-org`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/contact-org`

## `contact`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#contact`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-contact` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

What a Contact holds now, from spec 42's `contact` helper route.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/contact`

## `status`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#status`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-status` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

A Contact's post status, from `contact-bulk-status`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/contact-bulk-status`

## `find`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#find`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-find` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

Opens the Contacts list and searches it.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `row`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#row`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-row` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

A Contact's row in the list, by its exact name.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `lines`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#lines`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-lines` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

The notice's lines, without its Undo button.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `pick`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#pick`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-pick` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

Ticks a Contact's checkbox.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `choose`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#choose`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-choose` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

Chooses a Bulk action by its words and, when given, its Tag or Organization by its words.

- Called by:
  - `tests/e2e/specs/58-contact-bulk-actions.spec.js#apply`
- Facts: checked, nothing to record.

## `apply`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#apply`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-apply` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

Chooses a Bulk action, and its Tag or Organization, and presses Apply.

- Calls:
  - `tests/e2e/specs/58-contact-bulk-actions.spec.js#choose`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `confirmNext`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#confirmNext`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-confirmNext` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

Accepts the next confirm, after checking its question.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `openPanel`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#openPanel`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-openPanel` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

Opens a Contact's panel from its name, with its Details fold open, where Past organizations and Move to Trash are.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `closePanel`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#closePanel`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-closePanel` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

Closes the side panel.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `trashCount`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#trashCount`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-trashCount` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

The Contacts tab's "Trash (\{n\})" count in the header.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `bulk`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#bulk`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-bulk` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

Posts to `ci/v1/rel/bulk` as the signed-in page, with the REST nonce the open page was given.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `window.cicRel.nonce`
- Sends:
  - http `POST /wp-json/ci/v1/rel/bulk`: with X-WP-Nonce

## `tags`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#tags`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-tags` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

The `e2e-cbulk-` Tags on the site, from `contact-bulk-tags`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/contact-bulk-tags`

## `focused`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#focused`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-focused` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

The ID of the element that has the focus.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `axe`

- Id: `tests/e2e/specs/58-contact-bulk-actions.spec.js#axe`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actionsspec/#fn-axe` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/58-contact-bulk-actions.spec.mdx`)

Runs axe on the app for WCAG 2 A and AA, and lists the problems.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.
