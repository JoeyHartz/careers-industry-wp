# careers-industry-core/assets/relationships-panel.js

The Relationships app's side panel, an Organization's or a Contact's page. It shows one record beside the list, with folds for logging a touchpoint, the tasks, the touchpoints, an Organization's saved jobs, notes, an Organization's Contacts, Members, jobs and proposals and Events, and Details, and saves each change through the staff routes.

In the Organizations list (and the Contacts list), pressing a name opens a panel on the right for that record: an Organization or a Contact. The panel is the record's page in the admin: other screens, such as an account's page, link to an Organization's as `admin.php?page=cic-orgs#org-12`. This file draws that panel and does everything in it. It is the screen staff use most: logging a touchpoint should take a few seconds, a refusal should say exactly what to fix, and it has to work on a phone.

Page: `/codebase/careers-industry-core/assets/relationships-panel-js/` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Documented: 94. With facts: 58.

## `relFoldOpen`

- Id: `careers-industry-core/assets/relationships-panel.js#relFoldOpen`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relFoldOpen` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Says whether a fold starts open: what staff last chose for this kind of record, or else the fold's default.

- Runs when:
  - test `dev/checks.php`: lifted with js_fn_src() and run with js_run() by the rel panel checks
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#open`
- Assumes:
  - Only a stored true or false counts as a choice; anything else gives the default.

## `relTpLine`

- Id: `careers-industry-core/assets/relationships-panel.js#relTpLine`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relTpLine` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

A touchpoint's line on a panel: "Email with Dana Lee" on an Organization, "Email at Acme Studio" on a Contact, else just "Email".

- Runs when:
  - test `dev/checks.php`: lifted and run by the rel panel checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `relFoldSummary`

- Id: `careers-industry-core/assets/relationships-panel.js#relFoldSummary`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relFoldSummary` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The text a closed fold shows on its right.

- Runs when:
  - test `dev/checks.php`: lifted and run by the rel panel checks
- Calls:
  - `careers-industry-core/assets/relationships.js#relDate`
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#subs`
- Assumes:
  - Dates are Y-m-d, so the latest is found by comparing them as text.

## `relFoldSummary.list`

- Id: `careers-industry-core/assets/relationships-panel.js#relFoldSummary.list`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relFoldSummary-list` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

One of the panel's lists, or an empty list when it isn't one.

- Facts: none recorded yet.

## `relConnected`

- Id: `careers-industry-core/assets/relationships-panel.js#relConnected`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relConnected` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The line a connected Contact's Details open with, naming only the fields its account owns.

- Runs when:
  - test `dev/checks.php`: lifted and run by the rel panel checks
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#contactDetails`
- Assumes:
  - `locked` is cic_contact_locked(): name, email, phone and title always; org when the account has an Organization; class_year and degree for an alumni account.
  - The caller escapes what it hands back.

## `relTaskForm`

- Id: `careers-industry-core/assets/relationships-panel.js#relTaskForm`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relTaskForm` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

A task's form as markup: Task, Due, Assigned to, Repeats with Every and Counted from, Notes, Checklist, Links and, when asked, an Event select and an Expo select, which a plan step can't change.

- Runs when:
  - test `dev/checks.php`: lifted and run by the rel tasks checks
- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
  - `careers-industry-core/assets/relationships.js#relDate`
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#taskRow`
  - `careers-industry-core/assets/relationships-panel.js#tasks`
- Assumes:
  - `opts.extra` is markup the caller made; everything else is escaped.
  - A plan step (`task.plan`) gets its Event and Expo selects disabled, described by "This step belongs to a plan, so it stays with its Event or Expo."; the task routes refuse the change anyway.

## `relTaskForm.opt`

- Id: `careers-industry-core/assets/relationships-panel.js#relTaskForm.opt`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relTaskForm-opt` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

One `<option>` of one of the task form's selects.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#relTaskForm.sel`
- Facts: checked, nothing to record.

## `relTaskForm.sel`

- Id: `careers-industry-core/assets/relationships-panel.js#relTaskForm.sel`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relTaskForm-sel` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

One `<select>` of the task form from value and label pairs, with one chosen.

- Calls:
  - `careers-industry-core/assets/relationships-panel.js#relTaskForm.opt`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `relTaskForm.field`

- Id: `careers-industry-core/assets/relationships-panel.js#relTaskForm.field`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relTaskForm-field` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

A labelled field of the task form, in a box its refusal is added to.

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `relTaskForm.input`

- Id: `careers-industry-core/assets/relationships-panel.js#relTaskForm.input`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relTaskForm-input` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

One `<input>` of the task form.

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `relTaskBody`

- Id: `careers-industry-core/assets/relationships-panel.js#relTaskBody`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relTaskBody` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

What a task form holds, as the task routes take it.

- Runs when:
  - test `dev/checks.php`: lifted by the rel tasks checks
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#relTaskBody.g`
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#task`
  - `careers-industry-core/assets/relationships-panel.js#task-edit`
- Reads:
  - dom `the task form's controls`
- Assumes:
  - A disabled Event or Expo select (a plan step's) is left out of the body.

## `relTaskBody.g`

- Id: `careers-industry-core/assets/relationships-panel.js#relTaskBody.g`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relTaskBody-g` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The text of one control of a form, or `''`.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#relTaskBody`
- Facts: checked, nothing to record.

## `relTaskRepeat`

- Id: `careers-industry-core/assets/relationships-panel.js#relTaskRepeat`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relTaskRepeat` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Shows a task form's Every and Counted from when Repeats is Weekly or Monthly, and says "weeks" or "months" after Every.

- Runs when:
  - js-event `change of a task form's Repeats select`
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#drawBody`
- Reads:
  - dom `the Repeats select`
- Writes:
  - dom `the repeat box's hidden and the unit text`

## `relClearErrors`

- Id: `careers-industry-core/assets/relationships-panel.js#relClearErrors`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relClearErrors` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Takes away the refusals shown in a form or field box, and their marks on the fields.

- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#save`
  - `careers-industry-core/assets/relationships-plans.js#send`
  - `careers-industry-core/assets/relationships-tasks.js#send`
- Facts: checked, nothing to record.

## `relClearErrors.all`

- Id: `careers-industry-core/assets/relationships-panel.js#relClearErrors.all`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relClearErrors-all` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Lists every element in the scope that matches a selector.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `relShowErrors`

- Id: `careers-industry-core/assets/relationships-panel.js#relShowErrors`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relShowErrors` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Puts each refusal under its field and marks the field, then puts the focus on the first.

- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#save`
  - `careers-industry-core/assets/relationships-plans.js#showRefusals`
  - `careers-industry-core/assets/relationships-tasks.js#send`
- Facts: checked, nothing to record.

## `relPlanLines`

- Id: `careers-industry-core/assets/relationships-panel.js#relPlanLines`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relPlanLines` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Reads a box of text as its lines: each trimmed, the empty ones left out.

- Runs when:
  - test `dev/checks.php`: lifted and run
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#relPlanLinks`
  - `careers-industry-core/assets/relationships-plans.js#toBody`

## `relPlanLinks`

- Id: `careers-industry-core/assets/relationships-panel.js#relPlanLinks`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relPlanLinks` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Reads a box of text as links: one per line, the web address and then a label if there is one.

- Runs when:
  - test `dev/checks.php`: lifted and run
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#relPlanLines`
- Called by:
  - `careers-industry-core/assets/relationships-plans.js#showRefusals`
  - `careers-industry-core/assets/relationships-plans.js#toBody`

## `relFormValues`

- Id: `careers-industry-core/assets/relationships-panel.js#relFormValues`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-relFormValues` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Reads what a form holds, field by field, so a redraw can put it back.

- Called by:
  - `careers-industry-core/assets/relationships-tasks.js#drawList`
- Facts: checked, nothing to record.

## `$`

- Id: `careers-industry-core/assets/relationships-panel.js#$`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Finds the first element that matches a selector, in the panel unless told where.

- Facts: none recorded yet.

## `$$`

- Id: `careers-industry-core/assets/relationships-panel.js#$$`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-$$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Finds every element that matches a selector, as a plain list.

- Facts: none recorded yet.

## `path`

- Id: `careers-industry-core/assets/relationships-panel.js#path`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-path` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Builds a route's path from its parts: `path('org', 12)` is `rel/org/12`.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#removeTask`
  - `careers-industry-core/assets/relationships-panel.js#setTaskStatus`
  - `careers-industry-core/assets/relationships-panel.js#task`
  - `careers-industry-core/assets/relationships-panel.js#task-edit`
- Facts: none recorded yet.

## `isOpen`

- Id: `careers-industry-core/assets/relationships-panel.js#isOpen`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-isOpen` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Says whether the panel is showing.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#still`
- Facts: none recorded yet.

## `motion`

- Id: `careers-industry-core/assets/relationships-panel.js#motion`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-motion` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

How to scroll: smoothly, or at once when the person asked their computer for reduced motion.

- Facts: none recorded yet.

## `attr`

- Id: `careers-industry-core/assets/relationships-panel.js#attr`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-attr` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Writes one HTML attribute with its value escaped: ` name="value"`.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#contactDetails`
  - `careers-industry-core/assets/relationships-panel.js#events`
  - `careers-industry-core/assets/relationships-panel.js#knowledge`
  - `careers-industry-core/assets/relationships-panel.js#orgDetails`
  - `careers-industry-core/assets/relationships-panel.js#orgFacts`
  - `careers-industry-core/assets/relationships-panel.js#subs`
  - `careers-industry-core/assets/relationships-panel.js#taskRow`
- Facts: none recorded yet.

## `items`

- Id: `careers-industry-core/assets/relationships-panel.js#items`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-items` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Builds a list of rows, each drawn by a function.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#events`
  - `careers-industry-core/assets/relationships-panel.js#knowledge`
  - `careers-industry-core/assets/relationships-panel.js#tasks`
- Facts: none recorded yet.

## `plain`

- Id: `careers-industry-core/assets/relationships-panel.js#plain`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-plain` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Says whether a panel is the plain one: an Organization's, sent to someone without Manage relationships.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#foldsOf`
- Reads:
  - other `the panel's full`: false only on the panel of an Administrator without Manage relationships, from cic_rel_org_panel()

## `foldsOf`

- Id: `careers-industry-core/assets/relationships-panel.js#foldsOf`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-foldsOf` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Gives a panel's folds, in order: the plain panel's four, or those of an Organization or a Contact.

- Calls:
  - `careers-industry-core/assets/relationships-panel.js#plain`
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#drawBody`
  - `careers-industry-core/assets/relationships-panel.js#open`

## `link`

- Id: `careers-industry-core/assets/relationships-panel.js#link`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-link` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

A link to a record's panel, `#org-12`, with its name as the text.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#contactDetails`
- Facts: none recorded yet.

## `saved`

- Id: `careers-industry-core/assets/relationships-panel.js#saved`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-saved` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Reads the remembered folds from `localStorage`.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#open`
  - `careers-industry-core/assets/relationships-panel.js#remember`
- Reads:
  - other `localStorage cicRelFolds`

## `remember`

- Id: `careers-industry-core/assets/relationships-panel.js#remember`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-remember` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Keeps a fold's open or closed state staff chose, for every record of this kind.

- Runs when:
  - js-event `click on a fold's button`
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#saved`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other `localStorage cicRelFolds`

## `dflt`

- Id: `careers-industry-core/assets/relationships-panel.js#dflt`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-dflt` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Each fold's default when staff haven't chosen.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#open`
- Facts: none recorded yet.

## `opt`

- Id: `careers-industry-core/assets/relationships-panel.js#opt`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-opt` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

One `<option>` of a select.

- Facts: none recorded yet.

## `inp`

- Id: `careers-industry-core/assets/relationships-panel.js#inp`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-inp` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

One `<input>`, with its ID, name, value and type.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#contactDetails`
  - `careers-industry-core/assets/relationships-panel.js#orgDetails`
- Facts: none recorded yet.

## `area`

- Id: `careers-industry-core/assets/relationships-panel.js#area`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-area` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

One `<textarea>`, with its ID, name, text, placeholder and height.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#orgDetails`
- Facts: none recorded yet.

## `sel`

- Id: `careers-industry-core/assets/relationships-panel.js#sel`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-sel` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

One `<select>` from a list of value and label pairs, with one chosen.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#contactDetails`
- Facts: none recorded yet.

## `fld`

- Id: `careers-industry-core/assets/relationships-panel.js#fld`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-fld` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

A labelled field: its label, its control and any help, in a box its refusals are added to.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#contactDetails`
  - `careers-industry-core/assets/relationships-panel.js#orgDetails`
- Facts: none recorded yet.

## `locked`

- Id: `careers-industry-core/assets/relationships-panel.js#locked`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-locked` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

A field its account owns: its label and its value as text, not an input.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#contactDetails`
  - `careers-industry-core/assets/relationships-panel.js#orgFacts`
- Facts: none recorded yet.

## `btn`

- Id: `careers-industry-core/assets/relationships-panel.js#btn`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-btn` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

A button the click listener acts on: its text, its `data-p` action and, when given, a record's `data-id`.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#taskRow`
- Facts: none recorded yet.

## `bar`

- Id: `careers-industry-core/assets/relationships-panel.js#bar`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-bar` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The top bar (the kind of record, the status line and Close) and the empty place for everything else.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#open`
- Facts: none recorded yet.

## `head`

- Id: `careers-industry-core/assets/relationships-panel.js#head`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-head` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The header: the name, the sub line, how an Organization shows on the site, then (except on the plain panel) the Relationship, the last touchpoint and the three main buttons.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#drawBody`
- Facts: none recorded yet.

## `fold`

- Id: `careers-industry-core/assets/relationships-panel.js#fold`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-fold` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

One fold: a button with its title and summary, and its body, hidden while closed.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#drawBody`
- Facts: none recorded yet.

## `formEnd`

- Id: `careers-industry-core/assets/relationships-panel.js#formEnd`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-formEnd` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The end of a form: a place for a refusal that belongs to no field, then the buttons.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#contactDetails`
  - `careers-industry-core/assets/relationships-panel.js#orgDetails`
- Facts: none recorded yet.

## `submit`

- Id: `careers-industry-core/assets/relationships-panel.js#submit`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-submit` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

A form's main button, the one that sends it.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#contactDetails`
  - `careers-industry-core/assets/relationships-panel.js#orgDetails`
- Facts: none recorded yet.

## `log`

- Id: `careers-industry-core/assets/relationships-panel.js#log`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-log` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The body of "Log a touchpoint": Date, Type, With (an Organization with Contacts), What happened, the follow-up task's button and fields, and the button.

- Facts: none recorded yet.

## `tasks`

- Id: `careers-industry-core/assets/relationships-panel.js#tasks`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-tasks` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The body of the Tasks fold: the open tasks, the ones done in the last 30 days, and the form to add one.

- Calls:
  - `careers-industry-core/assets/relationships-panel.js#taskRow`
  - `careers-industry-core/assets/relationships-panel.js#relTaskForm`
  - `careers-industry-core/assets/relationships-panel.js#items`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `window.cicRel.me and window.cicRel.staff`

## `touchpoints`

- Id: `careers-industry-core/assets/relationships-panel.js#touchpoints`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-touchpoints` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The body of "Touchpoints": each one's date, line, what happened, who logged it and Delete; or "Nothing logged yet."

- Facts: none recorded yet.

## `notes`

- Id: `careers-industry-core/assets/relationships-panel.js#notes`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-notes` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The body of "Notes": "To review" on a Contact with kept values, the New note box, and each note with Edit and Delete.

- Facts: none recorded yet.

## `contacts`

- Id: `careers-industry-core/assets/relationships-panel.js#contacts`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-contacts` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The body of an Organization's "Contacts": each Contact with Edit and Remove, the open form in place, and "Add a contact".

- Facts: none recorded yet.

## `saved~2`

- Id: `careers-industry-core/assets/relationships-panel.js#saved~2`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-saved~2` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The body of an Organization's "Saved jobs": how many students saved how many of its postings, then each posting, opening to the students who saved it.

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
  - `careers-industry-core/assets/relationships-saved.js#relSjPostings`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the Saved jobs fold's body`: the line through relEsc, then the postings from relSjPostings, every value escaped
- Assumes:
  - `relationships-saved.js` has loaded before a panel is drawn, so `relSjPostings` is there; without it only the line shows.

## `knowledge`

- Id: `careers-industry-core/assets/relationships-panel.js#knowledge`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-knowledge` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The body of an Organization's "Knowledge pages": each knowledge page linked to it, a link to the page in Knowledge with its kind and updated line, then "Add a page".

- Calls:
  - `careers-industry-core/assets/relationships-panel.js#items`
  - `careers-industry-core/assets/relationships-panel.js#attr`
  - `careers-industry-core/assets/relationships.js#relEsc`
  - `careers-industry-core/assets/relationships.js#relDate`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `cicRel.kp.kinds`: the kinds' names, from cic_rel_page_config()
- Sends:
  - output `the Knowledge pages fold's body`: each title a link to admin.php?page=cic-knowledge#kn-{id}, then Add a page to admin.php?page=cic-knowledge&kp_org={id}; every value through relEsc

## `members`

- Id: `careers-industry-core/assets/relationships-panel.js#members`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-members` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The body of an Organization's "Members": each account's name (a link to its account page), job title, email and status, read-only.

- Facts: none recorded yet.

## `subs`

- Id: `careers-industry-core/assets/relationships-panel.js#subs`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-subs` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The body of an Organization's "Proposals": how many it has submitted, and a link to them in Partners › Proposals.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#relFoldSummary`
  - `careers-industry-core/assets/relationships.js#relEsc`
  - `careers-industry-core/assets/relationships-panel.js#attr`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the Proposals fold's body`: the counts, then a link to admin.php?page=cic-orgs&tab=subs&org={id}

## `events`

- Id: `careers-industry-core/assets/relationships-panel.js#events`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-events` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The body of an Organization's "Events": its Table Registrations at the Illinois Design Expo, each a link to it, with its status and date.

- Calls:
  - `careers-industry-core/assets/relationships-panel.js#items`
  - `careers-industry-core/assets/relationships-panel.js#attr`
  - `careers-industry-core/assets/relationships.js#relEsc`
  - `careers-industry-core/assets/relationships.js#relDate`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the Events fold's body`: each Table Registration at the Illinois Design Expo, its title a link, with its status and date

## `details`

- Id: `careers-industry-core/assets/relationships-panel.js#details`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-details` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The body of "Details": the Organization's form, its details as text on the plain panel, or the Contact's form.

- Facts: none recorded yet.

## `contactForm`

- Id: `careers-industry-core/assets/relationships-panel.js#contactForm`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-contactForm` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The Contacts fold's form, editing a Contact in place or adding one: Name, Job title, Email and Phone.

- Facts: none recorded yet.

## `taskRow`

- Id: `careers-industry-core/assets/relationships-panel.js#taskRow`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-taskRow` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

One task in the Tasks fold: its title, due line, chips and buttons, or its form while staff are changing it.

- Calls:
  - `careers-industry-core/assets/relationships-panel.js#relTaskForm`
  - `careers-industry-core/assets/relationships-panel.js#btn`
  - `careers-industry-core/assets/relationships-panel.js#attr`
  - `careers-industry-core/assets/relationships.js#relDueLine`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#tasks`
- Reads:
  - global `P.tedit and window.cicRel.me`

## `orgDetails`

- Id: `careers-industry-core/assets/relationships-panel.js#orgDetails`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-orgDetails` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

An Organization's Details: Name, Website, Location and Email domains, Save details, the link to the full edit screen, and Move to Trash.

- Calls:
  - `careers-industry-core/assets/relationships-panel.js#fld`
  - `careers-industry-core/assets/relationships-panel.js#inp`
  - `careers-industry-core/assets/relationships-panel.js#area`
  - `careers-industry-core/assets/relationships-panel.js#formEnd`
  - `careers-industry-core/assets/relationships-panel.js#submit`
  - `careers-industry-core/assets/relationships-panel.js#attr`
  - `careers-industry-core/assets/relationships-panel.js#trashBtn`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the full panel's Details form`: Name, Website, Location, Email domains, Save details, Open the full edit screen and Move to Trash

## `orgFacts`

- Id: `careers-industry-core/assets/relationships-panel.js#orgFacts`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-orgFacts` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

An Organization's Details as text, for the plain panel: Website, Location and Email domains, an "Edit details" button to its edit screen, and Move to Trash.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#locked`
  - `careers-industry-core/assets/relationships-panel.js#attr`
  - `careers-industry-core/assets/relationships-panel.js#trashBtn`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the plain panel's Details`: Website, Location and Email domains as text, then Edit details, a link to the Organization's edit screen, and Move to Trash

## `trashBtn`

- Id: `careers-industry-core/assets/relationships-panel.js#trashBtn`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-trashBtn` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

An Organization's or a Contact's "Move to Trash" button in its Details.

- Runs when:
  - test `dev/checks.php`: the rel panel checks read its markup
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#contactDetails`
  - `careers-industry-core/assets/relationships-panel.js#orgDetails`
  - `careers-industry-core/assets/relationships-panel.js#orgFacts`
- Sends:
  - output `<button type="button" class="button button-delete" data-p="trash">Move to Trash</button>`

## `orgOptions`

- Id: `careers-industry-core/assets/relationships-panel.js#orgOptions`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-orgOptions` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The choices of a Contact's "Organization" select: "None", then every Organization, by name, from the same list the Bulk actions bar uses.

- Runs when:
  - test `dev/checks.php`: cut out with js_fn_src() and run with `relBulkOptions` by the `rel panel (fix wave)` checks
- Calls:
  - `careers-industry-core/assets/relationships-bulk.js#relBulkOptions`
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#contactDetails`
- Reads:
  - global `window.cicRel.data`: its `orgs`
- Assumes:
  - `relationships-bulk.js`, which declares `relBulkOptions` outside any function, has loaded before this file (page.php enqueues it first).

## `contactDetails`

- Id: `careers-industry-core/assets/relationships-panel.js#contactDetails`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-contactDetails` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

A Contact's Details: the connected sentence, every field (as text where its account owns it), the past Organizations, Save details, the edit screen link and Move to Trash.

- Calls:
  - `careers-industry-core/assets/relationships-panel.js#relConnected`
  - `careers-industry-core/assets/relationships-panel.js#orgOptions`
  - `careers-industry-core/assets/relationships-panel.js#locked`
  - `careers-industry-core/assets/relationships-panel.js#fld`
  - `careers-industry-core/assets/relationships-panel.js#sel`
  - `careers-industry-core/assets/relationships-panel.js#inp`
  - `careers-industry-core/assets/relationships-panel.js#link`
  - `careers-industry-core/assets/relationships-panel.js#formEnd`
  - `careers-industry-core/assets/relationships-panel.js#submit`
  - `careers-industry-core/assets/relationships-panel.js#attr`
  - `careers-industry-core/assets/relationships-panel.js#trashBtn`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `window.cicRel.data`: the Organizations, for past Organizations' links

## `focusKey`

- Id: `careers-industry-core/assets/relationships-panel.js#focusKey`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-focusKey` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Describes what has the focus in the panel, as a selector to find it again after a redraw.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#drawBody`
- Facts: none recorded yet.

## `drawBody`

- Id: `careers-industry-core/assets/relationships-panel.js#drawBody`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-drawBody` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Draws the header and the folds from `P.data`, keeping what staff typed (except in the form just saved), the scroll and the focus.

- Calls:
  - `careers-industry-core/assets/relationships-panel.js#head`
  - `careers-industry-core/assets/relationships-panel.js#foldsOf`
  - `careers-industry-core/assets/relationships-panel.js#fold`
  - `careers-industry-core/assets/relationships-panel.js#focusKey`
  - `careers-industry-core/assets/relationships-panel.js#relTaskRepeat`
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#note-edit`
  - `careers-industry-core/assets/relationships-panel.js#open`
  - `careers-industry-core/assets/relationships-panel.js#redraw`
  - `careers-industry-core/assets/relationships-panel.js#reload`
  - `careers-industry-core/assets/relationships-panel.js#took`
- Writes:
  - dom `#cic-rel-p-scroll`
- Assumes:
  - Fields keep their values across a redraw by their IDs, so every field the panel draws has one.

## `say`

- Id: `careers-industry-core/assets/relationships-panel.js#say`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-say` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Puts a message in the status line.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#send`
  - `careers-industry-core/assets/relationships-panel.js#setTaskStatus`
- Writes:
  - dom `#cic-rel-p-status`: the panel's only live region

## `sorry`

- Id: `careers-industry-core/assets/relationships-panel.js#sorry`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-sorry` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Shows a message instead of the record: "That record isn’t there any more." or "Something went wrong. Reload the page and try again."

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#open`
  - `careers-industry-core/assets/relationships-panel.js#reload`
- Writes:
  - dom `#cic-rel-p-scroll`: the message as the heading #cic-rel-p-name

## `setFold`

- Id: `careers-industry-core/assets/relationships-panel.js#setFold`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-setFold` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Opens or closes a fold without drawing anything again.

- Facts: none recorded yet.

## `reveal`

- Id: `careers-industry-core/assets/relationships-panel.js#reveal`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-reveal` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Opens a fold, scrolls it into view and puts the focus in one of its fields.

- Facts: none recorded yet.

## `clearErrors`

- Id: `careers-industry-core/assets/relationships-panel.js#clearErrors`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-clearErrors` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Takes away the refusals shown in part of the panel, and their marks on the fields.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#send`
- Facts: none recorded yet.

## `showErrors`

- Id: `careers-industry-core/assets/relationships-panel.js#showErrors`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-showErrors` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Puts each refusal under its field and marks the field, then puts the focus on the first.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#send`
- Writes:
  - dom `.cic-rel-p__err under the field, aria-invalid and aria-describedby`

## `send`

- Id: `careers-industry-core/assets/relationships-panel.js#send`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-send` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Sends a save and handles a failure: "Saving…", the part's buttons off until the answer, then the refusals under their fields, the record gone, or "Something went wrong".

- Calls:
  - `careers-industry-core/assets/relationships.js#R.api`
  - `careers-industry-core/assets/relationships-panel.js#clearErrors`
  - `careers-industry-core/assets/relationships-panel.js#showErrors`
  - `careers-industry-core/assets/relationships-panel.js#say`
  - `careers-industry-core/assets/relationships-panel.js#reload`
  - `careers-industry-core/assets/relationships.js#R.refresh`
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#contact`
  - `careers-industry-core/assets/relationships-panel.js#details~2`
  - `careers-industry-core/assets/relationships-panel.js#log~2`
  - `careers-industry-core/assets/relationships-panel.js#note`
  - `careers-industry-core/assets/relationships-panel.js#note-edit`
  - `careers-industry-core/assets/relationships-panel.js#remove`
  - `careers-industry-core/assets/relationships-panel.js#removeTask`
  - `careers-industry-core/assets/relationships-panel.js#setTaskStatus`
  - `careers-industry-core/assets/relationships-panel.js#task`
  - `careers-industry-core/assets/relationships-panel.js#task-edit`
- Writes:
  - other `P.busy`: counts saves still out, for redraw
- Assumes:
  - A 400 from cic_bad carries data.fields; a 404 is cic_rel_missing.
  - A save answered after staff opened another record still happened, so the lists are refreshed, but its answer isn’t drawn.

## `reload`

- Id: `careers-industry-core/assets/relationships-panel.js#reload`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-reload` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Fetches the open record's panel again and draws it, keeping what staff typed.

- Calls:
  - `careers-industry-core/assets/relationships.js#R.api`
  - `careers-industry-core/assets/relationships-panel.js#drawBody`
  - `careers-industry-core/assets/relationships-panel.js#sorry`
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#contact`
  - `careers-industry-core/assets/relationships-panel.js#remove`
  - `careers-industry-core/assets/relationships-panel.js#send`
  - `careers-industry-core/assets/relationships-panel.js#took`
- Sends:
  - http `GET /wp-json/ci/v1/rel/{kind}/{id}`

## `took`

- Id: `careers-industry-core/assets/relationships-panel.js#took`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-took` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Uses a panel a save answered with when it is the record on screen; otherwise fetches the one on screen.

- Calls:
  - `careers-industry-core/assets/relationships-panel.js#drawBody`
  - `careers-industry-core/assets/relationships-panel.js#reload`
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#details~2`
  - `careers-industry-core/assets/relationships-panel.js#log~2`
  - `careers-industry-core/assets/relationships-panel.js#note`
  - `careers-industry-core/assets/relationships-panel.js#removeTask`
  - `careers-industry-core/assets/relationships-panel.js#setTaskStatus`
  - `careers-industry-core/assets/relationships-panel.js#task`
  - `careers-industry-core/assets/relationships-panel.js#task-edit`

## `about`

- Id: `careers-industry-core/assets/relationships-panel.js#about`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-about` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Fills in what a new touchpoint or note is about: this record, as `org` or `contact`, and the panel it came from.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#log~2`
  - `careers-industry-core/assets/relationships-panel.js#note`
  - `careers-industry-core/assets/relationships-panel.js#task`
- Facts: none recorded yet.

## `val`

- Id: `careers-industry-core/assets/relationships-panel.js#val`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-val` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The value of one of a form's fields, as text, or `''` when the form has no such field.

- Facts: none recorded yet.

## `log~2`

- Id: `careers-industry-core/assets/relationships-panel.js#log~2`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-log~2` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Logs a touchpoint from "Log a touchpoint", with a follow-up task when one is asked for, or says "Add a line about what happened." without sending.

- Runs when:
  - js-event `submit of the Log a touchpoint form`
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#about`
  - `careers-industry-core/assets/relationships-panel.js#send`
  - `careers-industry-core/assets/relationships-panel.js#took`
  - `careers-industry-core/assets/relationships.js#R.refresh`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/rel/touchpoints`

## `note`

- Id: `careers-industry-core/assets/relationships-panel.js#note`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-note` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Adds a note from "New note", or says "Write the note first." without sending.

- Runs when:
  - js-event `submit of the New note form`
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#about`
  - `careers-industry-core/assets/relationships-panel.js#send`
  - `careers-industry-core/assets/relationships-panel.js#took`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/rel/notes`

## `note-edit`

- Id: `careers-industry-core/assets/relationships-panel.js#note-edit`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-note-edit` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Saves a note edited in place.

- Runs when:
  - js-event `submit of a note's edit form`
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#send`
  - `careers-industry-core/assets/relationships-panel.js#drawBody`
  - `careers-industry-core/assets/relationships-panel.js#focusOn`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/rel/notes/{id}`

## `task`

- Id: `careers-industry-core/assets/relationships-panel.js#task`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-task` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Adds a task from the Tasks fold's form.

- Runs when:
  - js-event `submit of the Tasks fold's add form`
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#relTaskBody`
  - `careers-industry-core/assets/relationships-panel.js#about`
  - `careers-industry-core/assets/relationships-panel.js#send`
  - `careers-industry-core/assets/relationships-panel.js#took`
  - `careers-industry-core/assets/relationships-panel.js#path`
  - `careers-industry-core/assets/relationships.js#R.refresh`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/rel/tasks`

## `task-edit`

- Id: `careers-industry-core/assets/relationships-panel.js#task-edit`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-task-edit` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Saves a task's form, in its row.

- Runs when:
  - js-event `submit of a task's edit form`
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#relTaskBody`
  - `careers-industry-core/assets/relationships-panel.js#send`
  - `careers-industry-core/assets/relationships-panel.js#took`
  - `careers-industry-core/assets/relationships-panel.js#focusOn`
  - `careers-industry-core/assets/relationships-panel.js#path`
  - `careers-industry-core/assets/relationships.js#R.refresh`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/rel/tasks/{id}`

## `contact`

- Id: `careers-industry-core/assets/relationships-panel.js#contact`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-contact` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Saves the Contacts fold's form: edits a Contact or adds one at this Organization.

- Runs when:
  - js-event `submit of the Contacts fold's form`
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#send`
  - `careers-industry-core/assets/relationships-panel.js#reload`
  - `careers-industry-core/assets/relationships.js#R.refresh`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/rel/contact/{id}`
  - http `POST /wp-json/ci/v1/rel/contacts`

## `details~2`

- Id: `careers-industry-core/assets/relationships-panel.js#details~2`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-details~2` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Saves Details, an Organization's or a Contact's.

- Runs when:
  - js-event `submit of the Details form`
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#send`
  - `careers-industry-core/assets/relationships-panel.js#took`
  - `careers-industry-core/assets/relationships.js#R.refresh`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/rel/org/{id}`
  - http `POST /wp-json/ci/v1/rel/contact/{id}`

## `focusOn`

- Id: `careers-industry-core/assets/relationships-panel.js#focusOn`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-focusOn` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Puts the focus on the panel's element matching a selector, when there is one.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#note-edit`
  - `careers-industry-core/assets/relationships-panel.js#remove`
  - `careers-industry-core/assets/relationships-panel.js#removeTask`
  - `careers-industry-core/assets/relationships-panel.js#setTaskStatus`
  - `careers-industry-core/assets/relationships-panel.js#task-edit`
- Facts: none recorded yet.

## `afterDelete`

- Id: `careers-industry-core/assets/relationships-panel.js#afterDelete`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-afterDelete` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Works out where the focus goes once a touchpoint or note is deleted: the next row's Delete, else the previous row's, else the fold's button.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#remove`
  - `careers-industry-core/assets/relationships-panel.js#setTaskStatus`
- Assumes:
  - Each touchpoint or note row is an li in one list, with its Delete button carrying data-p and data-id.

## `remove`

- Id: `careers-industry-core/assets/relationships-panel.js#remove`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-remove` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Deletes a touchpoint or a note for good, after a confirm, and keeps the focus in the panel.

- Runs when:
  - js-event `click on Delete under a touchpoint or note`
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#afterDelete`
  - `careers-industry-core/assets/relationships-panel.js#send`
  - `careers-industry-core/assets/relationships-panel.js#reload`
  - `careers-industry-core/assets/relationships-panel.js#focusOn`
  - `careers-industry-core/assets/relationships.js#R.refresh`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `DELETE /wp-json/ci/v1/rel/{touchpoints|notes}/{id}`: after window.confirm

## `taskById`

- Id: `careers-industry-core/assets/relationships-panel.js#taskById`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-taskById` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

The panel's task with this ID, as drawn, or `null`.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#setTaskStatus`
- Reads:
  - global `P.data.tasks`

## `setTaskStatus`

- Id: `careers-industry-core/assets/relationships-panel.js#setTaskStatus`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-setTaskStatus` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Finishes or reopens a task from its row, and says when the next one is due.

- Runs when:
  - js-event `click on Mark done or Reopen`
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#taskById`
  - `careers-industry-core/assets/relationships-panel.js#afterDelete`
  - `careers-industry-core/assets/relationships-panel.js#send`
  - `careers-industry-core/assets/relationships-panel.js#took`
  - `careers-industry-core/assets/relationships-panel.js#focusOn`
  - `careers-industry-core/assets/relationships-panel.js#say`
  - `careers-industry-core/assets/relationships-panel.js#path`
  - `careers-industry-core/assets/relationships.js#relDate`
  - `careers-industry-core/assets/relationships.js#R.refresh`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/rel/tasks/{id}`: status done or open, with from and from_id
- Assumes:
  - A finished task's own `next`, in the panel the route answers with, is the ID of the task the finish made.

## `removeTask`

- Id: `careers-industry-core/assets/relationships-panel.js#removeTask`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-removeTask` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Deletes a task for good, after a confirm, and keeps the focus in the Tasks fold.

- Runs when:
  - js-event `click on Delete task`
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#send`
  - `careers-industry-core/assets/relationships-panel.js#took`
  - `careers-industry-core/assets/relationships-panel.js#focusOn`
  - `careers-industry-core/assets/relationships-panel.js#path`
  - `careers-industry-core/assets/relationships.js#R.refresh`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `DELETE /wp-json/ci/v1/rel/tasks/{id}`: after window.confirm

## `open`

- Id: `careers-industry-core/assets/relationships-panel.js#open`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-open` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Opens a record's panel: shows it, says "Loading…", fetches it and draws it with the remembered folds.

- Runs when:
  - js-event `hashchange`: through fromHash in relationships.js
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#bar`
  - `careers-industry-core/assets/relationships.js#R.api`
  - `careers-industry-core/assets/relationships-panel.js#foldsOf`
  - `careers-industry-core/assets/relationships-panel.js#saved`
  - `careers-industry-core/assets/relationships-panel.js#relFoldOpen`
  - `careers-industry-core/assets/relationships-panel.js#dflt`
  - `careers-industry-core/assets/relationships-panel.js#drawBody`
  - `careers-industry-core/assets/relationships-panel.js#sorry`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `#cic-rel-panel and #cic-rel-scrim shown`
  - other `html.cic-rel-locked`
- Sends:
  - http `GET /wp-json/ci/v1/rel/{kind}/{id}`

## `close`

- Id: `careers-industry-core/assets/relationships-panel.js#close`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-close` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Closes the panel, takes the record off the address (putting back the open knowledge page) and gives the focus back to the row that opened it.

- Runs when:
  - js-event `hashchange`: to an address naming no record
  - test `dev/checks.php`: checks that it gives the focus back to the opener
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#hash`
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#leave`
- Writes:
  - dom `#cic-rel-panel and #cic-rel-scrim hidden`
  - other `location.hash removed with history.replaceState`: replaced by cicRel.kp.hash(), the Knowledge screen's #kn-{id} when a page is open there
  - global `window.cicRel.opener`

## `typed`

- Id: `careers-industry-core/assets/relationships-panel.js#typed`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-typed` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Says whether a form in the panel holds something typed and not saved.

- Called by:
  - `careers-industry-core/assets/relationships-panel.js#leave`
- Reads:
  - dom `the panel's form fields`: value against defaultValue or the option drawn selected

## `leave`

- Id: `careers-industry-core/assets/relationships-panel.js#leave`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-leave` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Closes the panel for Escape, the × and the scrim, but with something typed and not saved, asks first.

- Runs when:
  - js-event `keydown Escape`
  - js-event `click on Close or the scrim`
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#typed`
  - `careers-industry-core/assets/relationships-panel.js#close`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - other `window.confirm “Close without saving? What you typed will be lost.”`: only when something is typed

## `redraw`

- Id: `careers-industry-core/assets/relationships-panel.js#redraw`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-redraw` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Draws the open record again from the data it has, keeping what staff typed, unless a save is still out.

- Calls:
  - `careers-industry-core/assets/relationships-panel.js#drawBody`
- Called by:
  - `careers-industry-core/assets/relationships.js#R.load`
- Assumes:
  - Not while a save is out (P.busy): its answer draws the panel, and a refusal’s messages go in the form on screen.

## `still`

- Id: `careers-industry-core/assets/relationships-panel.js#still`
- Page: `/codebase/careers-industry-core/assets/relationships-panel-js/#fn-still` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-panel-js.mdx`)

Says whether the panel still shows the record whose Move to Trash was pressed.

- Runs when:
  - js-event `the answer to a panel's Move to Trash`: through `cicRel.bulk.trash()`
- Calls:
  - `careers-industry-core/assets/relationships-panel.js#isOpen`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
