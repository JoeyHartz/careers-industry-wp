# tests/e2e/specs/51-home.spec.js

The end-to-end tests of Home and of Site Content's Edit the site. Home has a card for each list that waits for staff, each opening its list, Coming up, My tasks only with Manage relationships, and no map of the menus. Is everything working? lists each check while one fails, and is one line while every check works. Coming up lists a Published Event with its people and not a Draft; My tasks lists your tasks overdue or due today, not later ones. Home meets WCAG 2 AA in light and dark mode with all of it showing. Site Content has Edit the site and Recently changed, and an editor's Home links there.

This file holds the end-to-end tests of Home, the first screen staff see in the admin, as step 4 of the admin redesign drew it, and of the two parts that moved from Home to Site Content. It has six tests.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/51-homespec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/51-home.spec.mdx`)

Documented: 4. With facts: 4.

## `givePermission`

- Id: `tests/e2e/specs/51-home.spec.js#givePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/51-homespec/#fn-givePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/51-home.spec.mdx`)

Gives the signed-in `admin` Manage relationships through Settings › Team and access, as specs 43 and 45 do.

- Runs when:
  - test `tests/e2e/specs/51-home.spec.js`: the My tasks and accessibility tests, after admin signs in
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-settings&tab=team`: the Manage relationships form on Settings › Team and access

## `card`

- Id: `tests/e2e/specs/51-home.spec.js#card`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/51-homespec/#fn-card` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/51-home.spec.mdx`)

Finds one of Home's cards by its label, exactly, so "To review" never matches another card that holds the words.

- Runs when:
  - test `tests/e2e/specs/51-home.spec.js`: the first test, for each card it checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `event`

- Id: `tests/e2e/specs/51-home.spec.js#event`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/51-homespec/#fn-event` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/51-home.spec.mdx`)

Makes an Event through the helper route `event`, remembers it to delete at the end, and marks it as a test record.

- Runs when:
  - test `tests/e2e/specs/51-home.spec.js`: the Coming up test, for its two Events
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/event`
  - http `POST /wp-json/ci-e2e/v1/relp-mark`

## `make`

- Id: `tests/e2e/specs/51-home.spec.js#make`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/51-homespec/#fn-make` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/51-home.spec.mdx`)

Makes a Staff task through the helper route `task-make`, which saves it the way the site does, owned by `admin`.

- Runs when:
  - test `tests/e2e/specs/51-home.spec.js`: the My tasks test, for its four tasks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/task-make`
