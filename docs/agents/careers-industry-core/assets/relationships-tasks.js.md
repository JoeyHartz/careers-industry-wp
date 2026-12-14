# careers-industry-core/assets/relationships-tasks.js

Organizations › My tasks, a tab of the Relationships app. It lists staff tasks in groups by due date for one person or everyone, adds, changes, finishes, reopens and deletes them in place, and can be filtered to one Event, from the link on the Event's edit screen.

Under Organizations, the "My tasks" tab, third after the Organizations list and Contacts, is where staff with Manage relationships keep up with their staff tasks: private to-dos about an Event, an Organization or a Contact. This file draws that tab and talks to the task routes behind it. The tab, top to bottom:

Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Documented: 35. With facts: 35.

## `relTaskGroup`

- Id: `careers-industry-core/assets/relationships-tasks.js#relTaskGroup`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-relTaskGroup` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Says which group an open task belongs under: Overdue, Today, This week, Later or No due date.

- Runs when:
  - test `dev/checks.php`: lifted and run on the days around a Sunday
- Calls:
  - `careers-industry-core/assets/relationships.js#relDays`
- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#drawList`

## `relTaskDetail`

- Id: `careers-industry-core/assets/relationships-tasks.js#relTaskDetail`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-relTaskDetail` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Writes the plan and extras of a task's row: the plan line, the check line, "Ticked by the site", the checklist as checkboxes and the links.

- Runs when:
  - test `dev/checks.php`: lifted and run with markup in an item and a javascript: link
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `$`

- Id: `careers-industry-core/assets/relationships-tasks.js#$`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Finds the first element inside the tab (or inside another element) that matches a selector.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `$$`

- Id: `careers-industry-core/assets/relationships-tasks.js#$$`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-$$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Finds every element inside the tab that matches a selector, as a list.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `say`

- Id: `careers-industry-core/assets/relationships-tasks.js#say`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-say` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Writes a line into the tab's live region, which a screen reader announces.

- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#delete`
  - `careers-industry-core/assets/relationships-tasks.js#done`
  - `careers-industry-core/assets/relationships-tasks.js#load`
  - `careers-industry-core/assets/relationships-tasks.js#reopen`
  - `careers-industry-core/assets/relationships-tasks.js#send`
  - `careers-industry-core/assets/relationships-tasks.js#tick`
- Sends:
  - output `#cic-rel-t-status`: role="status"

## `eventById`

- Id: `careers-industry-core/assets/relationships-tasks.js#eventById`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-eventById` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Finds an Event in the page's list of Events by its ID.

- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#drawAdd`
- Reads:
  - global `window.cicRel.events`

## `expoById`

- Id: `careers-industry-core/assets/relationships-tasks.js#expoById`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-expoById` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Finds an Expo in the page's list of Expos by its ID.

- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#drawAdd`
  - `careers-industry-core/assets/relationships-tasks.js#drawControls`
- Reads:
  - global `window.cicRel.expos`

## `frame`

- Id: `careers-industry-core/assets/relationships-tasks.js#frame`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-frame` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Draws the tab's frame once: the heading, the Assigned to select, the Add task button and the places the form, the status and the list go.

- Runs when:
  - js-event `the My tasks tab opening for the first time`: through show
- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#show`
- Reads:
  - global `window.cicRel.staff`
- Sends:
  - output `the tab's controls and empty list`: into #cic-rel-tasks-main

## `drawControls`

- Id: `careers-industry-core/assets/relationships-tasks.js#drawControls`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-drawControls` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Puts the chosen person into the Assigned to select, and shows or hides the lines that name the Event and the Expo the tab is filtered to.

- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#expoById`
- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#all-expos`
  - `careers-industry-core/assets/relationships-tasks.js#show`
- Sends:
  - output `#cic-rel-t-event`: the Event filter line
  - output `#cic-rel-t-expo`: the Expo filter line

## `drawAdd`

- Id: `careers-industry-core/assets/relationships-tasks.js#drawAdd`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-drawAdd` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Shows or hides the add form, which is the shared task form with the Event and Expo selects and the filtered Event and Expo chosen.

- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#eventById`
  - `careers-industry-core/assets/relationships-tasks.js#expoById`
- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#all-expos`
- Reads:
  - global `window.cicRel.events`
  - global `window.cicRel.staff`
  - global `window.cicRel.expos`
- Sends:
  - output `#cic-rel-t-form`: the add form

## `about`

- Id: `careers-industry-core/assets/relationships-tasks.js#about`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-about` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Writes what a task is about: the Event and the Expo as links to their edit screens, the Organization and the Contact as buttons that open their panels.

- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#row`
- Sends:
  - output `links and buttons to the task's Event, Organization and Contact`

## `row`

- Id: `careers-industry-core/assets/relationships-tasks.js#row`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-row` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Writes one task's row, or its edit form while it is being changed.

- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#about`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the task's row or edit form`: every value through relEsc

## `rows`

- Id: `careers-industry-core/assets/relationships-tasks.js#rows`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-rows` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Writes a list of tasks as the markup of their rows.

- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#drawList`
- Facts: checked, nothing to record.

## `drawList`

- Id: `careers-industry-core/assets/relationships-tasks.js#drawList`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-drawList` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Draws the open tasks in their groups, or the empty line, and the "Done in the last 30 days" fold.

- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#relTaskGroup`
  - `careers-industry-core/assets/relationships-tasks.js#rows`
  - `careers-industry-core/assets/relationships-panel.js#relFormValues`
- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#load`
- Sends:
  - output `#cic-rel-t-list`: the groups and the Done fold

## `feedSay`

- Id: `careers-industry-core/assets/relationships-tasks.js#feedSay`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-feedSay` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Says a line in the calendar section's live region, for a screen reader.

- Runs when:
  - js-event `the copy and reset buttons, and a failed fetch of the link`: through feedTell and drawFeed
- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#drawFeed`
  - `careers-industry-core/assets/relationships-tasks.js#feedTell`
- Sends:
  - output `a line in the calendar section's live region`: #cic-rel-feed-say

## `drawFeed`

- Id: `careers-industry-core/assets/relationships-tasks.js#drawFeed`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-drawFeed` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Shows or hides the calendar section for the chosen person, and the first time it shows, draws it and fetches the link.

- Runs when:
  - js-event `the My tasks tab opening, or the Assigned to select changing`: through show
- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#feedUrl`
  - `careers-industry-core/assets/relationships-tasks.js#feedSay`
- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#show`
- Reads:
  - global `window.cicRel.feed`
  - request `GET ci/v1/rel/tasks/feed`: { url }, the first time the section shows
- Sends:
  - output `the calendar section`: into #cic-rel-feed, shown only for Assigned to Me

## `feedUrl`

- Id: `careers-industry-core/assets/relationships-tasks.js#feedUrl`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-feedUrl` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Puts the calendar link in its field and turns the two buttons on.

- Runs when:
  - js-event `the link arriving, or a reset`: through drawFeed and the reset action
- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#drawFeed`
  - `careers-industry-core/assets/relationships-tasks.js#feed-reset`
- Sends:
  - output `the link in the Calendar link field, and the buttons turned on`

## `feedTell`

- Id: `careers-industry-core/assets/relationships-tasks.js#feedTell`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-feedTell` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Says a line about the calendar link twice: to a screen reader, and on the screen under the buttons.

- Runs when:
  - js-event `Copy link or Reset the link`: through the copy and reset actions
- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#feedSay`
- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#feed-copy`
  - `careers-industry-core/assets/relationships-tasks.js#feed-reset`
- Sends:
  - output `a line under the buttons, and in the live region`

## `load`

- Id: `careers-industry-core/assets/relationships-tasks.js#load`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-load` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Asks the site for the tasks of the chosen person, Event and Expo, and draws them.

- Runs when:
  - js-event `the tab opening, the Assigned to select changing, or a task saved, finished, reopened or deleted`
- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#drawList`
  - `careers-industry-core/assets/relationships-tasks.js#say`
- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#all-expos`
  - `careers-industry-core/assets/relationships-tasks.js#delete`
  - `careers-industry-core/assets/relationships-tasks.js#done`
  - `careers-industry-core/assets/relationships-tasks.js#reopen`
  - `careers-industry-core/assets/relationships-tasks.js#send`
  - `careers-industry-core/assets/relationships-tasks.js#show`
  - `careers-industry-core/assets/relationships-tasks.js#tick`
- Reads:
  - request `GET ci/v1/rel/tasks`: who and event; { open, done }

## `tick`

- Id: `careers-industry-core/assets/relationships-tasks.js#tick`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-tick` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Saves a checklist item as soon as its checkbox is ticked or cleared.

- Runs when:
  - js-event `a checklist checkbox changing`: through the change listener
- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#send`
  - `careers-industry-core/assets/relationships-tasks.js#say`
  - `careers-industry-core/assets/relationships-tasks.js#load`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST ci/v1/rel/tasks/{id}`: the whole checklist

## `send`

- Id: `careers-industry-core/assets/relationships-tasks.js#send`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-send` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Sends a change to a task route, with the form's buttons off until it is answered, and says what went wrong.

- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#say`
  - `careers-industry-core/assets/relationships-tasks.js#load`
  - `careers-industry-core/assets/relationships-panel.js#relShowErrors`
  - `careers-industry-core/assets/relationships-panel.js#relClearErrors`
- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#delete`
  - `careers-industry-core/assets/relationships-tasks.js#done`
  - `careers-industry-core/assets/relationships-tasks.js#reopen`
  - `careers-industry-core/assets/relationships-tasks.js#tick`
- Sends:
  - http `POST ci/v1/rel/tasks, POST or DELETE ci/v1/rel/tasks/{id}`: through cicRel.api

## `focusTask`

- Id: `careers-industry-core/assets/relationships-tasks.js#focusTask`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-focusTask` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Moves the focus to a task's button after a redraw, or to the Add task button when it is gone.

- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#reopen`
- Facts: checked, nothing to record.

## `setUrl`

- Id: `careers-industry-core/assets/relationships-tasks.js#setUrl`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-setUrl` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Keeps the Event and Expo filters in the address (`&event=12`, `&expo=3`), so a reload stays filtered.

- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#all-expos`
- Writes:
  - other `the page's address`: event, with history.replaceState

## `add`

- Id: `careers-industry-core/assets/relationships-tasks.js#add`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-add` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Opens the add form and focuses its Task field.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `add-cancel`

- Id: `careers-industry-core/assets/relationships-tasks.js#add-cancel`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-add-cancel` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Closes the add form and puts the focus back on "Add task".

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `all-events`

- Id: `careers-industry-core/assets/relationships-tasks.js#all-events`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-all-events` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Clears the Event filter: shows the tasks of every Event again.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `all-expos`

- Id: `careers-industry-core/assets/relationships-tasks.js#all-expos`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-all-expos` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Clears the Expo filter: shows the tasks of every Expo again.

- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#setUrl`
  - `careers-industry-core/assets/relationships-tasks.js#drawControls`
  - `careers-industry-core/assets/relationships-tasks.js#drawAdd`
  - `careers-industry-core/assets/relationships-tasks.js#load`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `edit`

- Id: `careers-industry-core/assets/relationships-tasks.js#edit`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-edit` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Opens a task's edit form in place and focuses its Task field.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `cancel`

- Id: `careers-industry-core/assets/relationships-tasks.js#cancel`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-cancel` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Closes the edit form without saving, and puts the focus back on the task's title.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `done`

- Id: `careers-industry-core/assets/relationships-tasks.js#done`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-done` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Marks a task done, loads the list again, then says when the next one is due if it repeats.

- Runs when:
  - js-event `Mark done`
- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#send`
  - `careers-industry-core/assets/relationships-tasks.js#say`
  - `careers-industry-core/assets/relationships-tasks.js#load`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST ci/v1/rel/tasks/{id}`: status done

## `reopen`

- Id: `careers-industry-core/assets/relationships-tasks.js#reopen`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-reopen` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Puts a done task back to open.

- Runs when:
  - js-event `Reopen`
- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#send`
  - `careers-industry-core/assets/relationships-tasks.js#say`
  - `careers-industry-core/assets/relationships-tasks.js#load`
  - `careers-industry-core/assets/relationships-tasks.js#focusTask`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST ci/v1/rel/tasks/{id}`: status open

## `feed-copy`

- Id: `careers-industry-core/assets/relationships-tasks.js#feed-copy`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-feed-copy` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Copies the calendar link, and says "Copied."

- Runs when:
  - js-event `Copy link`
- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#feedTell`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - other `the link, to the clipboard`
- Assumes:
  - The link is only copied from its field, never written into a message or the address.

## `feed-reset`

- Id: `careers-industry-core/assets/relationships-tasks.js#feed-reset`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-feed-reset` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Replaces the calendar link, after a confirm, and says to subscribe to the new one.

- Runs when:
  - js-event `Reset the link`
- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#feedUrl`
  - `careers-industry-core/assets/relationships-tasks.js#feedTell`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST ci/v1/rel/tasks/feed`: after a confirm; { url } is the new link

## `delete`

- Id: `careers-industry-core/assets/relationships-tasks.js#delete`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-delete` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Deletes a task, after a confirm.

- Runs when:
  - js-event `Delete task`
- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#send`
  - `careers-industry-core/assets/relationships-tasks.js#say`
  - `careers-industry-core/assets/relationships-tasks.js#load`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `DELETE ci/v1/rel/tasks/{id}`

## `show`

- Id: `careers-industry-core/assets/relationships-tasks.js#show`
- Page: `/codebase/careers-industry-core/assets/relationships-tasks-js/#fn-show` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-tasks-js.mdx`)

Opens the tab: draws its frame the first time, reads the Event and Expo the address names, and loads the tasks.

- Runs when:
  - call `careers-industry-core/assets/relationships.js`: showTab, as cicRel.tasks.show, as a page opened on this tab starts
  - page-load `Organizations › My tasks (admin.php?page=cic-orgs&tab=tasks)`
- Calls:
  - `careers-industry-core/assets/relationships-tasks.js#frame`
  - `careers-industry-core/assets/relationships-tasks.js#drawControls`
  - `careers-industry-core/assets/relationships-tasks.js#drawFeed`
  - `careers-industry-core/assets/relationships-tasks.js#load`
- Called by:
  - `careers-industry-core/assets/relationships.js#showTab`
- Reads:
  - request `the address's event and #task-id`: &event=12, #task-12
