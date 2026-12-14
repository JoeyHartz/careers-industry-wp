# tests/e2e/specs/45-staff-tasks.spec.js

The end-to-end test of Staff tasks, on the routes and on the Relationships page. Finishing a repeating task, reopening it and finishing it again, or finishing it in two requests at once, makes the next task once, due after today; a monthly task on the 31st keeps its day when saved again; a task is on no public page, in no feed, search or /wp/v2 answer; an Erasure of a Contact deletes the tasks about it and keeps the Organization's other ones; and deleting a Contact for good deletes the tasks about it alone. The task routes refuse anyone without Manage relationships, add, change, finish and delete a task, answer a panel with its tasks and the index with their counts, and keep the tasks of a staff member who loses the permission. On the Relationships page, staff add, finish, reopen, change and delete a task in an Organization's panel, log a touchpoint with a follow-up task from a Contact's, find the Organization in the Open tasks segment, see markup in a title as text, and use the Tasks fold on a phone. On the My tasks tab, staff see tasks grouped by due date, with another person's under Everyone, add, change and delete a task in place, add a task for an Event from the link in the Plan box on its edit screen, find a task whose owner isn't staff any more under Needs a new owner, and use the tab on a phone.

This file holds the end-to-end test of Staff tasks, staff's private to-dos about an Event, an Organization or a Contact. It finishes a repeating task over and over, and twice at once, and checks it makes one next task, saves a monthly task again and checks it keeps its day, looks for a task everywhere a visitor could see one, and erases a Contact, and deletes one for good, and checks what goes with it. It also calls the four `ci/v1/rel/tasks` routes and the calendar link's `ci/v1/rel/tasks/feed` as a signed-out visitor, as an Administrator without the permission, and as staff, and uses the My tasks tab and the Plan box (phase 6's Tasks box) on an Event's edit screen. Its first comment says what it cleans up. The file is serial, with a clean-up before and after.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

Documented: 16. With facts: 14.

## `givePermission`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#givePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-givePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

Gives the signed-in `admin` Manage relationships through Settings › Team and access, as spec 43 does.

- Runs when:
  - test `tests/e2e/specs/45-staff-tasks.spec.js`: each test, after admin signs in
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-settings&tab=team`: the Manage relationships form on Settings › Team and access

## `seed`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#seed`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-seed` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

Makes Organizations and Contacts through spec 43's helper route `relp-seed`, and hands back their IDs.

- Runs when:
  - test `tests/e2e/specs/45-staff-tasks.spec.js`: at the start of each test that needs an Organization or a Contact
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/relp-seed`

## `make`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#make`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-make` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

Makes a task through the helper route `task-make`, which saves it the way the site does, and hands back its ID.

- Runs when:
  - test `tests/e2e/specs/45-staff-tasks.spec.js`: each test, for its tasks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/task-make`

## `rel`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#rel`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-rel` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

Calls a `ci/v1/rel/` route as whoever the page is signed in as, and hands back the response.

- Facts: none recorded yet.

## `relOk`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#relOk`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-relOk` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

Calls a route with `rel`, checks the status is the one expected, and hands back the answer as JSON.

- Facts: none recorded yet.

## `ap`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#ap`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-ap` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

Writes a `Y-m-d` date as the panel does, with the year: "Dec. 9, 2026".

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `openPanel`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#openPanel`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-openPanel` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

Opens the Relationships page at a record's address and waits for the panel to show its name.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#cic-rel-panel and its heading`

## `taskRows`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#taskRows`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-taskRows` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

The Tasks fold's rows.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `addForm`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#addForm`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-addForm` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

The Tasks fold's add form.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `openTasks`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#openTasks`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-openTasks` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

Opens the My tasks tab at its address and waits until it has drawn its list.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `groupOf`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#groupOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-groupOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

Says which group a task due some days from today falls in, from today's weekday.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `box`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#box`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-box` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

Opens the Event's edit screen in the block editor and hands back its Plan box.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `comingMonday`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#comingMonday`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-comingMonday` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

Works out the coming Monday in the site's time zone, as a date, how many days away it is, and a Unix time on it.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `tick`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#tick`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-tick` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

Runs the daily task emails as at a time, then the mail queue, and hands back what was queued.

- Runs when:
  - test `tests/e2e/specs/45-staff-tasks.spec.js`: the email tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/task-tick`
  - http `POST /wp-json/ci-e2e/v1/cron/cic_acct_mailq`

## `mailsTo`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#mailsTo`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-mailsTo` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

Lists the captured emails sent to one address.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `the captured mail, GET /wp-json/ci-e2e/v1/mail`

## `feedLink`

- Id: `tests/e2e/specs/45-staff-tasks.spec.js#feedLink`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasksspec/#fn-feedLink` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/45-staff-tasks.spec.mdx`)

Opens My tasks and hands back the calendar link the page shows.

- Runs when:
  - test `the calendar link tests`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#cic-rel-feed-url`: the Calendar link field on My tasks
