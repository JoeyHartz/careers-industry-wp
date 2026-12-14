# tests/e2e/specs/46-event-plans.spec.js

The end-to-end tests of Event plans and templates. So far, a test of tasks about an Expo with a checklist and links, and three of Plan templates, through the staff routes. A new task about an Expo names the Expo, its day and its screen, and has its checklist items unticked and its link; a ticked item saves; text with a backslash and markup is kept as written; a javascript link is refused under links; the task list filters by Expo; emptying the checklist and links removes them; an Expo that isn't there answers 404; and the Relationships app knows the Expos a task can be about. The template routes refuse anyone without Manage relationships; a template is made, reordered with its step keys kept, renamed, refused an owner who isn't staff, listed by name and deleted, with the delete logged; and no template's name, step or checklist item is in search, a feed, /wp/v2 or a sitemap. Starting a plan copies a template's steps into open tasks about one Event, due from its date, assigned to the step's staff member or the person starting it, and copies a step's notes and links, and refuses a second plan, a gone template, a gone Event and a template with no steps; a new Event starts its plan from the Plan box when saved, which then lists the steps and the Event's other tasks, and a duplicate's box preselects the original's template until "No plan" is saved over it; an Expo starts its plan from the new Expo form or "Start plan"; and no step is on the Event's or the Expo's page, the Site calendar, a feed or search, or in anyone's Monday email but its owner's. Moving an Event or Expo, once or twice, moves its open steps by each difference and leaves finished steps and other tasks; steps with a check tick themselves when the Event is published (not when its publish is refused), a Table Registration is confirmed or a Reviewer approved, once each, and in the daily sweep. Applying a changed template changes only the open steps of upcoming Events' plans, adds its new steps, leaves finished steps, removed steps' tasks and past Events as they were, deletes nothing, is logged, and changes nothing the second time; a due date staff set on a step with no days is taken away. In My tasks, a plan step shows "Step in the E2E Plan Tasks plan" and its link opens in a new tab with `rel="noopener noreferrer"`; ticking a checklist item saves at once and survives a reload; `&expo=` shows "Showing tasks for \{Expo\}." and only that Expo's tasks, pre-selects the Expo in the add form and clears with "Show tasks for every Expo"; and the task form edits the checklist and links, keeps a ticked item ticked, and refuses a javascript link. A step deleted from one plan stays deleted when you Apply, and starting that plan again brings every step back. A plan step stays with its Event; the routes refuse another Event, no Event or an Expo with "This step belongs to a plan, so it stays with its Event or Expo.", and the task form shows its Event and Expo disabled with that line. A duplicate's Plan box preselects the template of the Event it was copied from, over an earlier Event of the Series with another template.

This file holds the end-to-end test of Event plans: Staff tasks about an Event or an Expo, made from a plan template. For now it has twenty-three tests. The first is of the ground the plans are built on: a task can be about an Expo, and any task can carry a checklist and links. The next three are of Plan templates: who may use their routes, making, changing and deleting one, and that they are never public. The next four are of starting an Event plan: through `POST rel/plans`, from the Plan box on an Event's edit screen, on an Expo, and that a plan is never public. Five are of a plan following its Event or Expo: moving an Event's date and an Expo's moves their open steps, steps with a check tick themselves, moving an Event twice moves its steps by each difference, and an Event already Published ticks at start. The last three are of the plan in My tasks: a plan step shows its plan line, its checklist ticks and saves at once, and its link opens in a new tab; `&expo=` shows only that Expo's tasks and pre-selects it in the add form; and the task form edits a checklist and links. It calls the `ci/v1/rel/tasks`, `ci/v1/rel/templates` and `ci/v1/rel/plans` routes as staff, uses the Event editor and the Expo screens, reads the Relationships app's settings on Organizations, reads public addresses signed out, and runs the Monday email. Its first comment says what it cleans up. The file is serial, with a clean-up before and after.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Documented: 19. With facts: 19.

## `givePermission`

- Id: `tests/e2e/specs/46-event-plans.spec.js#givePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-givePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Gives the signed-in `admin` Manage relationships through Settings › Team and access, as spec 45 does.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the test, after admin signs in
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-settings&tab=team`: the Manage relationships form on Settings › Team and access

## `rel`

- Id: `tests/e2e/specs/46-event-plans.spec.js#rel`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-rel` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Calls a `ci/v1/rel/` route as whoever the page is signed in as, and hands back the response.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the answers the test expects to be refused
- Called by:
  - `tests/e2e/specs/46-event-plans.spec.js#relOk`
- Sends:
  - http `/wp-json/ci/v1/rel/…`: with the page's REST nonce as `X-WP-Nonce`

## `relOk`

- Id: `tests/e2e/specs/46-event-plans.spec.js#relOk`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-relOk` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Calls a route with `rel`, checks the status is the one expected, and hands back the answer as JSON.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the answers the test expects to succeed
- Calls:
  - `tests/e2e/specs/46-event-plans.spec.js#rel`
- Called by:
  - `tests/e2e/specs/46-event-plans.spec.js#planToMove`
  - `tests/e2e/specs/46-event-plans.spec.js#tasksOf`

## `makeExpo`

- Id: `tests/e2e/specs/46-event-plans.spec.js#makeExpo`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-makeExpo` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Makes an Expo through the helper route `plan-expo`, which saves it the way the site does, and hands back its ID.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the test's two Expos
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/plan-expo`

## `makeTemplate`

- Id: `tests/e2e/specs/46-event-plans.spec.js#makeTemplate`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-makeTemplate` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Makes a Plan template through the helper route `plan-tpl`, which saves it with `cic_plan_save`, and hands back its ID.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the templates of the refusals test and the never-public test
- Called by:
  - `tests/e2e/specs/46-event-plans.spec.js#threeSteps`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/plan-tpl`

## `makeEvent`

- Id: `tests/e2e/specs/46-event-plans.spec.js#makeEvent`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-makeEvent` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Makes an Event through the helper route `plan-event`, which saves its facts the way the Details box does, and hands back its ID.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the tests of starting a plan
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/plan-event`

## `threeSteps`

- Id: `tests/e2e/specs/46-event-plans.spec.js#threeSteps`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-threeSteps` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Makes a Plan template of three steps through `makeTemplate`: 14 days before with notes and a link, the day before with a checklist, and with no days.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the tests of starting a plan
- Calls:
  - `tests/e2e/specs/46-event-plans.spec.js#makeTemplate`
- Called by:
  - `tests/e2e/specs/46-event-plans.spec.js#planToMove`

## `me`

- Id: `tests/e2e/specs/46-event-plans.spec.js#me`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-me` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Hands back the signed-in staff member's user ID, as the Relationships app knows it.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the tests of starting a plan
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-admin/admin.php?page=cic-orgs`

## `eventEditor`

- Id: `tests/e2e/specs/46-event-plans.spec.js#eventEditor`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-eventEditor` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Opens an Event in the block editor, a new one when no ID is given, with the boxes showing, as spec 33 does.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the tests of starting a plan
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-admin/post.php or post-new.php?post_type=ci_event`

## `saveDraft`

- Id: `tests/e2e/specs/46-event-plans.spec.js#saveDraft`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-saveDraft` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Saves the open Event as a draft, with a change so there is something to save, and waits for the post and its boxes.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the Plan box test, saving a duplicate with No plan
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `naming`

- Id: `tests/e2e/specs/46-event-plans.spec.js#naming`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-naming` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Lists, once each, the addresses of the captured emails whose subject or text holds a given text.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the tests of starting a plan
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `move`

- Id: `tests/e2e/specs/46-event-plans.spec.js#move`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-move` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Moves an Event or Expo to a day through the helper route `plan-move`, the way staff save its date, and expects the save to go through.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the tests of moving an Event’s and an Expo’s date
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/plan-move`

## `tasksOf`

- Id: `tests/e2e/specs/46-event-plans.spec.js#tasksOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-tasksOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Reads every task about an Event or Expo, open and recently done, as one object: each title with its status, due date and whether the site ticked it.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the tests of a plan following its Event or Expo
- Calls:
  - `tests/e2e/specs/46-event-plans.spec.js#relOk`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `planToMove`

- Id: `tests/e2e/specs/46-event-plans.spec.js#planToMove`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-planToMove` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Starts the three-step plan on an Event or Expo dated April 10, 2027, then makes the changes staff would: finishes the first step, moves the second's due date, and adds an ordinary task.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the tests of moving an Event’s and an Expo’s date
- Calls:
  - `tests/e2e/specs/46-event-plans.spec.js#threeSteps`
  - `tests/e2e/specs/46-event-plans.spec.js#relOk`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `taskCount`

- Id: `tests/e2e/specs/46-event-plans.spec.js#taskCount`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-taskCount` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Counts every task (`ci_task`) on the test site, in any status, for the Apply tests' "nothing is deleted".

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the tests of Apply
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/plan-task-count`

## `taskGet`

- Id: `tests/e2e/specs/46-event-plans.spec.js#taskGet`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-taskGet` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Reads a task through the helper route `task-get`: its row and every `cic_task_` meta, to compare a task before and after Apply.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the tests of Apply
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/task-get?id=`

## `templatesNow`

- Id: `tests/e2e/specs/46-event-plans.spec.js#templatesNow`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-templatesNow` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Asks the site for the Plan templates, as the signed-in staff member.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the Plan templates tab tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `GET ci/v1/rel/templates`

## `fillStep`

- Id: `tests/e2e/specs/46-event-plans.spec.js#fillStep`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-fillStep` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Fills a step’s fields in the open editor.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: the Plan templates tab tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `fillStep.set`

- Id: `tests/e2e/specs/46-event-plans.spec.js#fillStep.set`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/46-event-plansspec/#fn-fillStep-set` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/46-event-plans.spec.mdx`)

Fills one field of a step when a value is given.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.
