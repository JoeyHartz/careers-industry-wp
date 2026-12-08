# careers-industry-core/inc/relationships/plans.php

Plan templates, the reusable lists of steps an Event plan is copied from. The private post type, the checks a step can tick itself by, the rules that clean a template's name and steps, the date sums a plan's due dates use, the functions that read, list, save and delete templates, the event day of an Event or Expo, which upcoming Events and Expos have a plan from a template, starting an Event's or an Expo's plan, and applying a changed template to the open steps of upcoming Events' and Expos' plans.

A Plan template is the reusable list of steps an Event plan is copied from: "Book the room 14 days before", "Send the invitation 7 days before", "Thank the speakers". Each step has a title and can have a number of days from the event, a staff member it goes to, notes, a checklist, links, and a check it ticks itself by. Templates are staff-only: never on a public page, in a feed, in search or in a public REST answer.

Page: `/codebase/careers-industry-core/inc/relationships/plans/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Documented: 24. With facts: 24.

## `cic_plan_register`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_register`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_register` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Registers the post type `ci_plan_tpl`: private, with no screens, and only for people with the Contacts capability.

- Runs when:
  - hook `init`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Every capability of the post type, `read` included, maps to `cic_manage_relationships`, which only `cic_contact_grant_cap` grants.
  - Not public, not queryable, not in search, REST, menus or sitemaps, no rewrite or query variable, and no screens (`show_ui` false).
  - `delete_with_user` false and `can_export` false: deleting a staff account keeps its templates, and Tools › Export leaves them out.

## `cic_plan_clean_title`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_clean_title`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_clean_title` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Cleans a template's name: kept as written, trimmed and cut to 120 characters. An empty name is refused with "Give the template a name."

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: plan templates" checks
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_text`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_step`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_save`
- Assumes:
  - Every place that shows the name escapes it: nothing but invalid UTF-8 is taken out.

## `cic_plan_clean_steps`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_clean_steps`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_clean_steps` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Cleans a template's steps in the order sent: each keeps its key or gets a new one, and has its title, days from the event, owner, notes, checklist, links and check cleaned. A step with no title, a bad number of days, a link that isn't a web address, or more than 100 steps, is refused under `steps`.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: plan templates" checks
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_text`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_clean_checklist`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_clean_links`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_step`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_save`
- Assumes:
  - The caller checks each step's owner: this function doesn't.
  - Every place that shows a step's title, notes, checklist item or link label escapes it, and every place that links a link escapes its address.

## `cic_plan_ymd`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_ymd`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_ymd` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Reads a `Y-m-d` date as midnight in UTC, a time zone with no daylight-saving change, or gives `null` when it isn't a real date.

- Runs when:
  - test `dev/checks.php`: lifted for `cic_plan_shift` and `cic_plan_day_delta` by the "Relationships: plan templates" checks
- Called by:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_day_delta`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_shift`

## `cic_plan_due`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_due`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_due` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

A step's due date: the event day plus the step's days from the event. No event day, or no days, is no due date.

- Runs when:
  - call `careers-industry-core/inc/relationships/plans.php`: cic_plan_start, for each step
  - test `dev/checks.php`: lifted and run by the "Relationships: plan templates" checks
- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_shift`
- Called by:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_moved`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_add_step`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_diff`

## `cic_plan_shift`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_shift`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_shift` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Moves a `Y-m-d` date by a number of days, earlier for a negative number. Anything that isn't a date gives `''`.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: plan templates" checks
- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_ymd`
- Called by:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_moved`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_due`

## `cic_plan_day_delta`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_day_delta`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_day_delta` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Counts the days from one `Y-m-d` date to another, negative when the second is earlier. Either not a date gives 0.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: plan templates" checks; nothing in the plugin calls it yet
- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_ymd`
- Called by:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_moved`

## `cic_plan_new_owners`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_new_owners`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_new_owners` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Lists the step owners a save has to check are staff: the owner of a new step, or of a step whose owner changed. An owner the stored step already has is left out.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: plan templates" checks
- Called by:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_save`

## `cic_plan_template`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_template`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_template` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Reads one template as the routes answer it: its ID, name and steps. Anything that isn't a template there now gives an empty list.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the helper route `plan-tpl` (GET)
- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_box`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_box_save`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_expo_created`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_step_find`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write_step`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_apply`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_save`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_templates`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_template_answer`
- Reads:
  - post-meta `cic_tpl_steps`

## `cic_plan_templates`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_templates`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_templates` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Lists every template, by name, each as `cic_plan_template` reads it.

- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_template`
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_new_expo_field`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_select`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_ids`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_step_lookups`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write_step`
  - `careers-industry-core/inc/relationships/page.php#cic_rel_page_config`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_templates`
- Reads:
  - post `ci_plan_tpl`: every published one, by title, then ID
- Assumes:
  - Reads every template's post and post meta into the cache before reading each.

## `cic_plan_event_day`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_event_day`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_event_day` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

The day an Event or an Expo is on, as `Y-m-d` in the Events' time zone. One with no date, or that isn't there, gives `''`.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_lines`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_apply`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_upcoming`
- Reads:
  - post-meta `cic_ev_start`
  - table `cic_expo_expos`: `start_ts`, through `cic_expo_get()`

## `cic_plan_upcoming`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_upcoming`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_upcoming` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Whether an Event or an Expo is upcoming, for a template's uses: an Event not in the Trash and not Cancelled, with no date yet or a day from today on; an Expo not past or cancelled, on a day from today on.

- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_event_day`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_tick`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_uses`
- Reads:
  - post-meta `cic_ev_cancelled`
  - post-meta `cic_ev_start`
  - table `cic_expo_expos`: `status`, through `cic_expo_get()`

## `cic_plan_uses`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_uses`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_uses` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Lists the upcoming Events and Expos with a plan from a template: those with a task from one of its steps.

- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_upcoming`
- Called by:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_apply`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_template_answer`
- Reads:
  - post-meta `cic_task_tpl`: the tasks whose template is this one
  - post-meta `cic_task_event`
  - post-meta `cic_task_expo`
- Assumes:
  - Reads every task's post meta into the cache in one query before the loop.

## `cic_plan_save`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_save`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Makes a template (ID 0) or changes one as a staff member: its name and steps, each changed only when sent. Refuses a new or changed step owner who isn't staff, keeps an owner a step already had, and writes nothing while anything is refused.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the helper route `plan-tpl` (POST)
- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_template`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_clean_title`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_clean_steps`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_new_owners`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_owner_ok`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_insert`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write_step`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_save`
- Writes:
  - post `ci_plan_tpl`: published, the name as title, `$by` as author of a new one; a change writes only the title
  - post-meta `cic_tpl_steps`: the cleaned steps, slashed for the meta writer, only when steps were sent (always for a new template)

## `cic_plan_delete`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_delete`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Deletes a template for good, a staff action after a confirm, then logs it. The plans made from it keep their tasks.

- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_not_deleted`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_delete`
- Writes:
  - post `ci_plan_tpl`: deleted for good
- Sends:
  - log `plan_template_deleted`: the name as detail, against 0

## `cic_plan_of`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_of`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_of` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Which template an Event's or an Expo's plan came from: the `cic_task_tpl` of any task about it that has one. 0 means it has no plan.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: a second plan on an Event and on an Expo is refused
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_box`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_box_save`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_expo_section`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_lines`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
- Reads:
  - post-meta `cic_task_tpl`: of the oldest published task about the Event (cic_task_event) or Expo (cic_task_expo) that has one

## `cic_plan_gone`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_gone`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_gone` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

The refusal for a template that isn't there: a 404 with "That template isn't there any more." under `fields.template`.

- Runs when:
  - call `careers-industry-core/inc/relationships/plans.php`: cic_plan_start and cic_plan_apply, for a template that isn’t there
- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
- Called by:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_apply`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
- Assumes:
  - The 404 carries fields.template "That template isn’t there any more.", so a form can show it by the select or the Apply button.

## `cic_plan_dropped`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_dropped`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_dropped` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

The keys of the steps staff deleted from one plan of a template, so Apply doesn't add them back.

- Runs when:
  - call `careers-industry-core/inc/relationships/plans.php`: cic_plan_apply, for each upcoming Event and Expo
- Called by:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_apply`
- Reads:
  - post-meta `cic_tpl_dropped`: the template's, under "{kind}:{id}"
- Assumes:
  - Keys come back as text in the order the steps were deleted; [] for none, or no template.

## `cic_plan_drop`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_drop`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_drop` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Remembers that a step was deleted from one plan of a template, or forgets every step deleted from it. Kept on the template, so it goes when the template does.

- Runs when:
  - call `careers-industry-core/inc/relationships/tasks.php`: cic_task_delete, once a plan step's task is deleted
  - call `careers-industry-core/inc/relationships/plans.php`: cic_plan_start, with no key
  - test `tests/e2e/specs/46-event-plans.spec.js`: "a step deleted from one plan stays deleted when you Apply" reads `dropped` from plan-tpl
- Called by:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_delete`
- Reads:
  - post-meta `cic_tpl_dropped`
- Writes:
  - post-meta `cic_tpl_dropped`: [ "event:{id}" => [ key, … ], "expo:{id}" => [ … ] ] on the template; removed when empty
- Assumes:
  - Nothing for a template that isn't a ci_plan_tpl, an ID below 1 or a kind other than event or expo.
  - Each key is listed once per plan.
  - Step keys are [a-z0-9]{8}, so the value is written without wp_slash.

## `cic_plan_add_step`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_add_step`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_add_step` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Adds one step of a template to an Event's or an Expo's plan: an open task about it, due on the event day plus the step's days, with the plan meta that ties it to its step.

- Runs when:
  - call `careers-industry-core/inc/relationships/plans.php`: cic_plan_start for each step, cic_plan_apply for each step a plan lacks
- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_due`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_owner_ok`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_add`
- Called by:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_apply`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
- Writes:
  - post `ci_task`: one open task about the Event or Expo only, through cic_task_add
  - post-meta `cic_task_tpl, cic_task_step`: always
  - post-meta `cic_task_offset`: only for a step with days
  - post-meta `cic_task_check`: only for a step with a check
- Assumes:
  - The owner is the step’s only when cic_task_owner_ok says they are staff, else $by.
  - The plan meta is written straight with update_post_meta, never through cic_task_update.

## `cic_plan_start`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_start` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Starts an Event's or an Expo's plan from a template: every step becomes an open task about it, in step order, due on the event day plus the step's days. Refuses a template or record that's gone, a template with no steps, and a second plan.

- Runs when:
  - call `careers-industry-core/inc/relationships/admin.php`: the Plan box save, the new Expo form listener and "Start plan"
  - call `careers-industry-core/inc/relationships/rest.php`: POST rel/plans
  - test `tests/e2e/specs/46-event-plans.spec.js`: three steps at -14, -1 and none on April 10, 2027; a plan whose tasks were all deleted, started again
- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_template`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_gone`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_of`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_drop`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_event_day`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_add_step`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_verify`
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_box_save`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_expo_created`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_start_post`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_plan_start`
- Writes:
  - post `ci_task`: one open task per step, through cic_plan_add_step
  - post-meta `cic_tpl_dropped`: this plan's entry removed (cic_plan_drop with no key), since every step is back
- Assumes:
  - Refuses before it writes: a gone template (cic_plan_gone, 404 with fields.template), a template with no steps (400 fields.template), a gone Event or Expo (404), one with a plan (400 fields.plan).
  - Never calls cic_task_update, so no repeat or other side effect; calls cic_plan_verify at the end only when it is defined.
  - A refusal from cic_plan_add_step part way leaves the steps before it as a plan.

## `cic_plan_diff`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_diff`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_diff` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

Works out what applying a template's steps to one plan changes: for each open task of a step, the fields that differ, and the steps the plan doesn't have yet, leaving out any staff deleted from it. Writes nothing.

- Runs when:
  - call `careers-industry-core/inc/relationships/plans.php`: cic_plan_apply, for each upcoming Event and Expo
  - test `dev/checks.php`: lifted and run by the "Relationships: Apply to upcoming Events" checks
- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_due`
- Called by:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_apply`
- Assumes:
  - Pure: reads nothing but its arguments.
  - An update holds only the keys that differ, so an unchanged step yields no entry and a second Apply changes nothing.
  - A done task, or one whose key isn’t a step’s, yields nothing; a done task still counts as its step being there, so the step isn’t added again.
  - Owner only when the step’s owner isn’t 0; the caller passes only staff owners.
  - Due only with an event day: the day plus the new offset ('' for no offset), whenever it differs, overwriting a due staff set or moved (ruling 10).
  - A checklist item keeps done when the task had a done item with the same text.
  - A step whose key is in $dropped is never added, even though no task has it.

## `cic_plan_tasks`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_tasks`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_tasks` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

The tasks of the plan from a template about one Event or Expo, open and done, oldest first.

- Runs when:
  - call `careers-industry-core/inc/relationships/plans.php`: cic_plan_apply
- Called by:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_apply`
- Reads:
  - post `ci_task`: published, with cic_task_event or cic_task_expo the ID and cic_task_tpl the template
- Assumes:
  - Open and done tasks both, by ID.
  - Reads the tasks' posts and post meta into the cache before handing the IDs back, for the cic_task_row calls after.

## `cic_plan_apply`

- Id: `careers-industry-core/inc/relationships/plans.php#cic_plan_apply`
- Page: `/codebase/careers-industry-core/inc/relationships/plans/#fn-cic_plan_apply` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plans.mdx`)

"Apply to upcoming Events": brings the open steps of every upcoming Event's and Expo's plan from a template into line with it, and adds its new steps. Finished steps never change and nothing is deleted. Logged, even when nothing changed.

- Runs when:
  - call `careers-industry-core/inc/relationships/rest.php`: POST rel/templates/{id}/apply
  - test `tests/e2e/specs/46-event-plans.spec.js`: "Apply changes only open steps", "Apply twice changes nothing the second time" and "a step deleted from one plan stays deleted when you Apply"
- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_template`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_gone`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_owner_ok`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_uses`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_event_day`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_diff`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_tasks`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_dropped`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_add_step`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_verify`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_apply`
- Writes:
  - post `ci_task`: open plan steps changed through cic_task_update with $spawn false; new steps added through cic_plan_add_step
  - post-meta `cic_task_offset, cic_task_check`: written straight, deleted when they become none
- Sends:
  - log `plan_template_applied`: "{name}: n Events and Expos, u steps changed, a added" against 0, even when nothing changed
- Assumes:
  - Only upcoming Events and Expos (cic_plan_uses); a past or cancelled one is never touched.
  - A done task is never written, and nothing is deleted.
  - A refusal from cic_task_update skips that task without counting it.
  - A step staff deleted from a plan (cic_plan_dropped) is never added back to that plan.
