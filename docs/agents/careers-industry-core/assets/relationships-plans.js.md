# careers-industry-core/assets/relationships-plans.js

Events › Plan templates, drawn by the Relationships app. It lists the Plan templates, and lets staff make, change, reorder, delete and apply them. A template is an ordered list of steps, and Apply changes the open steps of the plans already made from it.

Under Events, the "Plan templates" tab (`admin.php?page=cic-events&tab=plans`), which only staff with Manage relationships see, is where staff with Manage relationships keep the Plan templates that Events and Expos start their plans from. A template is a name and an ordered list of steps; starting a plan from it makes one open staff task for each step. This file draws the tab and talks to the template routes behind it. The tab, top to bottom:

Page: `/codebase/careers-industry-core/assets/relationships-plans-js/` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Documented: 37. With facts: 37.

## `relPlanUse`

- Id: `careers-industry-core/assets/relationships-plans.js#relPlanUse`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-relPlanUse` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Words the line under a template’s name in the list: how many steps it has and how many upcoming Events and Expos use it.

- Runs when:
  - test `dev/checks.php`: lifted and run on 0, 1 and several uses
- Called by:
  - `careers-industry-core/assets/relationships-plans.js#drawList`

## `relPlanResult`

- Id: `careers-industry-core/assets/relationships-plans.js#relPlanResult`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-relPlanResult` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Words what Apply to upcoming Events did: steps changed and added, and on how many Events and Expos.

- Runs when:
  - test `dev/checks.php`: lifted and run
- Called by:
  - `careers-industry-core/assets/relationships-plans.js#apply`

## `$`

- Id: `careers-industry-core/assets/relationships-plans.js#$`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Finds the first element inside the tab (or inside another element) that matches a selector.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `$$`

- Id: `careers-industry-core/assets/relationships-plans.js#$$`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-$$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Finds every element inside the tab that matches a selector, as a list.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `say`

- Id: `careers-industry-core/assets/relationships-plans.js#say`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-say` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Writes a line into the tab’s status line, which a screen reader also announces.

- Called by:
  - `careers-industry-core/assets/relationships-plans.js#delete`
  - `careers-industry-core/assets/relationships-plans.js#load`
  - `careers-industry-core/assets/relationships-plans.js#move`
  - `careers-industry-core/assets/relationships-plans.js#remove`
  - `careers-industry-core/assets/relationships-plans.js#send`
- Writes:
  - other `#cic-rel-pl-status`: its text

## `frame`

- Id: `careers-industry-core/assets/relationships-plans.js#frame`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-frame` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Draws the tab’s frame once: the heading, the New template button, the status line, the list’s place and the editor’s place.

- Runs when:
  - js-event `the Plan templates tab opening for the first time`: through show
- Called by:
  - `careers-industry-core/assets/relationships-plans.js#show`
- Sends:
  - output `the tab’s controls and empty list`: into #cic-rel-plans

## `toEditor`

- Id: `careers-industry-core/assets/relationships-plans.js#toEditor`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-toEditor` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Turns a step from the route into the form the editor keeps it in: every field as text.

- Called by:
  - `careers-industry-core/assets/relationships-plans.js#add`
  - `careers-industry-core/assets/relationships-plans.js#edit`
- Facts: checked, nothing to record.

## `toBody`

- Id: `careers-industry-core/assets/relationships-plans.js#toBody`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-toBody` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Turns a step from the editor into what the template routes take.

- Calls:
  - `careers-industry-core/assets/relationships-panel.js#relPlanLines`
  - `careers-industry-core/assets/relationships-panel.js#relPlanLinks`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `keep`

- Id: `careers-industry-core/assets/relationships-plans.js#keep`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-keep` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Puts a saved template into the list of templates, by name.

- Calls:
  - `careers-industry-core/assets/relationships-plans.js#sync`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other `the tab’s list of templates (S.tpls)`

## `sync`

- Id: `careers-industry-core/assets/relationships-plans.js#sync`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-sync` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Tells `cicRel.plans.templates` what the tab knows, so other screens that choose a template see the current names.

- Called by:
  - `careers-industry-core/assets/relationships-plans.js#delete`
  - `careers-industry-core/assets/relationships-plans.js#keep`
  - `careers-industry-core/assets/relationships-plans.js#load`
- Writes:
  - global `window.cicRel.plans.templates`

## `drawList`

- Id: `careers-industry-core/assets/relationships-plans.js#drawList`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-drawList` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Draws the list of templates: each name as a button that opens it, with its list line.

- Calls:
  - `careers-industry-core/assets/relationships-plans.js#relPlanUse`
- Called by:
  - `careers-industry-core/assets/relationships-plans.js#delete`
  - `careers-industry-core/assets/relationships-plans.js#edit`
  - `careers-industry-core/assets/relationships-plans.js#load`
- Sends:
  - output `#cic-rel-pl-list`: the templates, each name through relEsc

## `stepField`

- Id: `careers-industry-core/assets/relationships-plans.js#stepField`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-stepField` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Draws one field of a step: its label, its control and its hint.

- Called by:
  - `careers-industry-core/assets/relationships-plans.js#stepHtml`
- Facts: checked, nothing to record.

## `stepHtml`

- Id: `careers-industry-core/assets/relationships-plans.js#stepHtml`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-stepHtml` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Draws one step as a fieldset: its seven fields and the buttons that move and remove it.

- Calls:
  - `careers-industry-core/assets/relationships-plans.js#stepField`
- Called by:
  - `careers-industry-core/assets/relationships-plans.js#drawEditor`
- Reads:
  - global `window.cicRel.staff and window.cicRel.plans.checks`
- Sends:
  - output `one step’s fieldset`: every value through relEsc

## `stepHtml.id`

- Id: `careers-industry-core/assets/relationships-plans.js#stepHtml.id`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-stepHtml-id` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Makes the id of one of this step’s fields.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `drawEditor`

- Id: `careers-industry-core/assets/relationships-plans.js#drawEditor`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-drawEditor` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Draws the editor for the open template: its name, its steps and the buttons.

- Calls:
  - `careers-industry-core/assets/relationships-plans.js#stepHtml`
  - `careers-industry-core/assets/relationships-plans.js#syncApply`
- Called by:
  - `careers-industry-core/assets/relationships-plans.js#add`
  - `careers-industry-core/assets/relationships-plans.js#delete`
  - `careers-industry-core/assets/relationships-plans.js#edit`
  - `careers-industry-core/assets/relationships-plans.js#load`
  - `careers-industry-core/assets/relationships-plans.js#move`
  - `careers-industry-core/assets/relationships-plans.js#remove`
- Sends:
  - output `#cic-rel-pl-edit`: the template form

## `syncApply`

- Id: `careers-industry-core/assets/relationships-plans.js#syncApply`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-syncApply` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Turns "Apply to upcoming Events" on only while the editor holds a saved template with nothing changed.

- Called by:
  - `careers-industry-core/assets/relationships-plans.js#drawEditor`
  - `careers-industry-core/assets/relationships-plans.js#send`
- Facts: checked, nothing to record.

## `readForm`

- Id: `careers-industry-core/assets/relationships-plans.js#readForm`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-readForm` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Reads what the editor’s form holds into the open template, so a redraw or a save uses what was typed.

- Called by:
  - `careers-industry-core/assets/relationships-plans.js#add`
  - `careers-industry-core/assets/relationships-plans.js#move`
  - `careers-industry-core/assets/relationships-plans.js#remove`
- Reads:
  - other `the editor’s form`

## `readForm.get`

- Id: `careers-industry-core/assets/relationships-plans.js#readForm.get`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-readForm-get` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Reads one named field inside a step’s fieldset as text.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `leave`

- Id: `careers-industry-core/assets/relationships-plans.js#leave`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-leave` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Says whether it is fine to put the open template away: nothing changed, or staff agree to lose the changes.

- Called by:
  - `careers-industry-core/assets/relationships-plans.js#new`
  - `careers-industry-core/assets/relationships-plans.js#open`
- Facts: checked, nothing to record.

## `edit`

- Id: `careers-industry-core/assets/relationships-plans.js#edit`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-edit` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Opens a template (or a new, empty one) in the editor.

- Calls:
  - `careers-industry-core/assets/relationships-plans.js#toEditor`
  - `careers-industry-core/assets/relationships-plans.js#drawList`
  - `careers-industry-core/assets/relationships-plans.js#drawEditor`
- Called by:
  - `careers-industry-core/assets/relationships-plans.js#new`
  - `careers-industry-core/assets/relationships-plans.js#open`

## `firstStep`

- Id: `careers-industry-core/assets/relationships-plans.js#firstStep`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-firstStep` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Finds the first step whose field fits a test, for a refusal that is about one step.

- Called by:
  - `careers-industry-core/assets/relationships-plans.js#showRefusals`
- Facts: checked, nothing to record.

## `showRefusals`

- Id: `careers-industry-core/assets/relationships-plans.js#showRefusals`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-showRefusals` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Puts a save’s refusals under their fields: the name’s under "Template name", and a step’s under the step it is about when that can be told.

- Calls:
  - `careers-industry-core/assets/relationships-plans.js#firstStep`
  - `careers-industry-core/assets/relationships-panel.js#relShowErrors`
  - `careers-industry-core/assets/relationships-panel.js#relPlanLinks`
- Called by:
  - `careers-industry-core/assets/relationships-plans.js#send`

## `send`

- Id: `careers-industry-core/assets/relationships-plans.js#send`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-send` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Sends a change to a template route with the form’s buttons off until it answers, and shows a refusal where it belongs.

- Calls:
  - `careers-industry-core/assets/relationships-plans.js#say`
  - `careers-industry-core/assets/relationships-plans.js#showRefusals`
  - `careers-industry-core/assets/relationships-plans.js#syncApply`
  - `careers-industry-core/assets/relationships-plans.js#load`
  - `careers-industry-core/assets/relationships-panel.js#relClearErrors`
- Called by:
  - `careers-industry-core/assets/relationships-plans.js#apply`
  - `careers-industry-core/assets/relationships-plans.js#delete`
- Sends:
  - http `POST ci/v1/rel/templates, POST or DELETE ci/v1/rel/templates/{id}, POST ci/v1/rel/templates/{id}/apply`: through cicRel.api

## `send.done`

- Id: `careers-industry-core/assets/relationships-plans.js#send.done`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-send-done` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Turns the form’s buttons back on and refreshes whether Apply is allowed.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `load`

- Id: `careers-industry-core/assets/relationships-plans.js#load`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-load` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Reads the templates from the site and draws the list. Only the latest request draws.

- Runs when:
  - js-event `the tab opening, or Apply finishing`
- Calls:
  - `careers-industry-core/assets/relationships-plans.js#sync`
  - `careers-industry-core/assets/relationships-plans.js#drawList`
  - `careers-industry-core/assets/relationships-plans.js#drawEditor`
  - `careers-industry-core/assets/relationships-plans.js#say`
- Called by:
  - `careers-industry-core/assets/relationships-plans.js#apply`
  - `careers-industry-core/assets/relationships-plans.js#send`
  - `careers-industry-core/assets/relationships-plans.js#show`
- Reads:
  - request `GET ci/v1/rel/templates`: { templates }

## `focusStep`

- Id: `careers-industry-core/assets/relationships-plans.js#focusStep`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-focusStep` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Puts the focus back on a step’s button after the editor is drawn again.

- Called by:
  - `careers-industry-core/assets/relationships-plans.js#move`
- Facts: checked, nothing to record.

## `move`

- Id: `careers-industry-core/assets/relationships-plans.js#move`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-move` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Moves a step up or down one place, keeping what was typed.

- Calls:
  - `careers-industry-core/assets/relationships-plans.js#readForm`
  - `careers-industry-core/assets/relationships-plans.js#drawEditor`
  - `careers-industry-core/assets/relationships-plans.js#say`
  - `careers-industry-core/assets/relationships-plans.js#focusStep`
- Called by:
  - `careers-industry-core/assets/relationships-plans.js#down`
  - `careers-industry-core/assets/relationships-plans.js#up`

## `stepOf`

- Id: `careers-industry-core/assets/relationships-plans.js#stepOf`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-stepOf` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Says which step a button sits in.

- Called by:
  - `careers-industry-core/assets/relationships-plans.js#remove`
- Facts: checked, nothing to record.

## `new`

- Id: `careers-industry-core/assets/relationships-plans.js#new`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-new` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

The "New template" button: opens an empty template in the editor.

- Runs when:
  - js-event `New template`
- Calls:
  - `careers-industry-core/assets/relationships-plans.js#leave`
  - `careers-industry-core/assets/relationships-plans.js#edit`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `open`

- Id: `careers-industry-core/assets/relationships-plans.js#open`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-open` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

A template’s name in the list: opens it in the editor.

- Runs when:
  - js-event `a template’s name`
- Calls:
  - `careers-industry-core/assets/relationships-plans.js#leave`
  - `careers-industry-core/assets/relationships-plans.js#edit`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `add`

- Id: `careers-industry-core/assets/relationships-plans.js#add`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-add` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

The "Add step" button: adds an empty step at the end.

- Runs when:
  - js-event `Add step`
- Calls:
  - `careers-industry-core/assets/relationships-plans.js#readForm`
  - `careers-industry-core/assets/relationships-plans.js#toEditor`
  - `careers-industry-core/assets/relationships-plans.js#drawEditor`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `up`

- Id: `careers-industry-core/assets/relationships-plans.js#up`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-up` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

The "Move up" button of a step.

- Runs when:
  - js-event `Move up`
- Calls:
  - `careers-industry-core/assets/relationships-plans.js#move`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `down`

- Id: `careers-industry-core/assets/relationships-plans.js#down`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-down` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

The "Move down" button of a step.

- Runs when:
  - js-event `Move down`
- Calls:
  - `careers-industry-core/assets/relationships-plans.js#move`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `remove`

- Id: `careers-industry-core/assets/relationships-plans.js#remove`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-remove` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

The "Remove step" button: takes the step out of the editor.

- Runs when:
  - js-event `Remove step`
- Calls:
  - `careers-industry-core/assets/relationships-plans.js#readForm`
  - `careers-industry-core/assets/relationships-plans.js#stepOf`
  - `careers-industry-core/assets/relationships-plans.js#drawEditor`
  - `careers-industry-core/assets/relationships-plans.js#say`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `delete`

- Id: `careers-industry-core/assets/relationships-plans.js#delete`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-delete` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

The "Delete template" button: asks, then deletes the template.

- Runs when:
  - js-event `Delete template`
- Calls:
  - `careers-industry-core/assets/relationships-plans.js#send`
  - `careers-industry-core/assets/relationships-plans.js#sync`
  - `careers-industry-core/assets/relationships-plans.js#drawList`
  - `careers-industry-core/assets/relationships-plans.js#drawEditor`
  - `careers-industry-core/assets/relationships-plans.js#say`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `DELETE ci/v1/rel/templates/{id}`

## `apply`

- Id: `careers-industry-core/assets/relationships-plans.js#apply`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-apply` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

The "Apply to upcoming Events" button: asks, then changes the open steps of the plans made from this template.

- Runs when:
  - js-event `Apply to upcoming Events`
- Calls:
  - `careers-industry-core/assets/relationships-plans.js#send`
  - `careers-industry-core/assets/relationships-plans.js#relPlanResult`
  - `careers-industry-core/assets/relationships-plans.js#load`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST ci/v1/rel/templates/{id}/apply`

## `show`

- Id: `careers-industry-core/assets/relationships-plans.js#show`
- Page: `/codebase/careers-industry-core/assets/relationships-plans-js/#fn-show` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-plans-js.mdx`)

Opens the tab: draws its frame the first time, and loads the templates.

- Runs when:
  - call `careers-industry-core/assets/relationships.js`: showTab, as cicRel.plans.show, as a page opened on this tab starts
  - page-load `Events › Plan templates (admin.php?page=cic-events&tab=plans)`
- Calls:
  - `careers-industry-core/assets/relationships-plans.js#frame`
  - `careers-industry-core/assets/relationships-plans.js#load`
- Called by:
  - `careers-industry-core/assets/relationships.js#showTab`
