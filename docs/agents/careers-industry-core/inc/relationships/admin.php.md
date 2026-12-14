# careers-industry-core/inc/relationships/admin.php

The Relationships module's staff screens, the switch on Organizations › Settings, the Manage relationships section on Settings › Team and access, the Relationship box on the Organization screen, the Plan box on the Event screen, the Plan section of an Expo's screen and the new Expo form's Plan template, and the forms that save them.

This file draws and saves the places staff control Relationships:

Page: `/codebase/careers-industry-core/inc/relationships/admin/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Documented: 22. With facts: 22.

## `cic_rel_settings_save`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_rel_settings_save`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_rel_settings_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Saves the switch on Organizations › Settings, logs a change, and sends staff back with "Saved."

- Runs when:
  - hook `admin_init`
  - test `tests/e2e/specs/41-relationships.spec.js`: turns the switch off
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_on`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/helpers.php#cic_flash`
  - `careers-industry-core/inc/helpers.php#cic_flash_back`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `cic_rel_settings_do`: the marker field; without it nothing happens
  - request `cic_rel_on`: the checkbox; unticked sends nothing, which means off
- Writes:
  - option `cic_rel_on`: `'1'` or `'0'`, only when it changed
- Sends:
  - log `rel_switch`: subject 0, detail `on` or `off`, only when it changed
  - redirect `back to the referring page`: with a one-time "Saved." notice
- Assumes:
  - Checks `manage_options` and the `cic_rel_settings` nonce before it writes.

## `cic_rel_perm_save`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_rel_perm_save`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_rel_perm_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Saves the Manage relationships boxes on Settings › Team and access: gives it to every Administrator who is ticked and takes it from every one who isn't.

- Runs when:
  - hook `admin_init`
  - test `tests/e2e/specs/41-relationships.spec.js`: ticks the admin and saves
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_on`
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_admins`
  - `careers-industry-core/inc/relationships/core.php#cic_rel_set_permission`
  - `careers-industry-core/inc/helpers.php#cic_flash`
  - `careers-industry-core/inc/helpers.php#cic_flash_back`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `cic_rel_perm_do`: the marker field; without it nothing happens
  - request `cic_rel_manage`: the IDs of the ticked Administrators
- Writes:
  - user-meta `cic_rel_manage`: through `cic_rel_set_permission`, for every Administrator: ticked given, unticked taken away
- Sends:
  - redirect `back to the referring page`: with a one-time "Saved." notice
- Assumes:
  - Checks `manage_options` and the `cic_rel_perm` nonce before it writes.
  - With the module off it writes nothing and doesn't redirect, since the section isn't shown.

## `cic_rel_admins`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_rel_admins`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_rel_admins` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Lists every Administrator, by display name.

- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_perm_save`
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_perm_section`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_staff`
- Reads:
  - user-meta `wp_capabilities`: through `get_users` with the capability `manage_options`

## `cic_rel_settings_page`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_rel_settings_page`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_rel_settings_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Draws Organizations › Settings: the "Turn on relationships" checkbox, its hint and a Save button.

- Runs when:
  - admin `Organizations › Settings`: the `settings` tab of `cic_orgs_hub` in admin-menu.php (Organizations › Settings)
  - test `tests/e2e/specs/41-relationships.spec.js`
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_on`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_rel_on`
- Sends:
  - output `the Relationships tab`: one checkbox, "Turn on relationships", its hint, the `cic_rel_settings` nonce and a Save button
- Assumes:
  - Its caller, `cic_hub`, has checked `manage_options`.

## `cic_rel_perm_section`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_rel_perm_section`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_rel_perm_section` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Draws the Manage relationships section at the end of Settings › Team and access: a box for each Administrator, ticked for those who have it. Draws nothing while the module is off.

- Runs when:
  - call `careers-industry-core/inc/accounts/perms.php`: the end of `cic_accounts_perms`
  - test `tests/e2e/specs/41-relationships.spec.js`
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_on`
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_admins`
- Called by:
  - `careers-industry-core/inc/accounts/perms.php#cic_accounts_perms`
- Reads:
  - user-meta `cic_rel_manage`
- Sends:
  - output `the Manage relationships section`: one checkbox per Administrator (display name and email), the `cic_rel_perm` nonce and a Save button; nothing at all while the module is off

## `cic_task_event_box_add`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_task_event_box_add`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_task_event_box_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Adds the Plan box to the Event edit screen, for people with Manage relationships only.

- Runs when:
  - hook `add_meta_boxes_ci_event`
  - test `tests/e2e/specs/45-staff-tasks.spec.js`: the box is there with the permission and gone without it
  - test `tests/e2e/specs/46-event-plans.spec.js`: titled Plan; gone without the permission
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the Plan box`: id cic-tasks (kept from phase 6), in the side column of the Event screen, drawn by cic_plan_box

## `cic_plan_step_rows`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_plan_step_rows`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_plan_step_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

The plan steps of an Event or an Expo, as task rows, open and done however long ago, in step order.

- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_lines`
- Reads:
  - post `ci_task`: every published task about the Event or Expo with a cic_task_tpl, any status, by ID
- Assumes:
  - Reads the tasks' posts and post meta into the cache before the cic_task_row calls.

## `cic_plan_lines`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_plan_lines`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_plan_lines` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Prints an Event's or an Expo's plan and tasks: "Plan from \{template\}" and its steps, the other open tasks under "Other tasks", the line about due dates while it has no date, and a link to My tasks.

- Runs when:
  - test `tests/e2e/specs/46-event-plans.spec.js`: steps and due lines, Other tasks, the line about no date
- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_of`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_step_rows`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_list`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_due_line`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_event_day`
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_box`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_expo_section`
- Reads:
  - post `the Event's or Expo's tasks`: plan steps of any status; other open tasks of every owner
- Sends:
  - output `"Plan from {template}" and the steps`: title, due line or "Done {date}", "Ticked by the site", owner; all escaped
  - output `"Other tasks"`: the open tasks about it that are not plan steps
  - output `"Due dates are set when the Event has a date."`: with a plan and no event day; "Expo" for an Expo
  - output `the link "Change the plan in My tasks"`: or "Add and change tasks in My tasks" with no plan; to admin.php?page=cic-orgs&tab=tasks&event={id} or &expo={id}
- Assumes:
  - My tasks does not read &expo= yet, so the Expo section's link opens My tasks unfiltered until a later part of phase 7.

Known quirks:

- **bug, open** (`plan-box-esc-html-entity-in-title`, found relationships phase 10, Task 2 review): The Plan box, the Expo's Plan section and the task pickers print each task title and the template's name with `esc_html`, which doesn't encode an entity again, so a title typed as `Book A &amp; B` shows as "Book A & B", not as typed.

  Task titles and template names are kept as written (`cic_tp_text`), so `&amp;` is stored as those five characters. `esc_html` (`_wp_specialchars` with double encoding off) leaves an existing entity as it is, and the browser then reads it as `&`. My tasks draws the same title with `relEsc` (`relationships.js`), which encodes every `&`, so it shows as typed there and not in the box. Only the display is wrong: nothing unsafe gets through. `cic_kp_box_list` in `knowledge.php` had the same pattern and now uses `htmlspecialchars( …, ENT_QUOTES, 'UTF-8', true )`; doing the same in `cic_plan_lines` would close it. Two more places print a task's title in an `<option>` with `esc_html( $t['title'] )` and decode the same way: `cic_plan_select` (admin.php:185, the Plan box's task select) and `cic_plan_new_expo_field` (admin.php:286, the new Expo's task field).

  Evidence: careers-industry-core/inc/relationships/admin.php, `cic_plan_lines` (`esc_html( $t['title'] )` and `esc_html( 'Plan from ' . $steps[0]['plan']['templateName'] )`), and :185 and :286 (`esc_html( $t['title'] )` in an `<option>`); careers-industry-core/inc/relationships/tasks.php, `cic_task_clean` (`cic_tp_text`); careers-industry-core/assets/relationships-tasks.js (`relEsc( t.title )`).

## `cic_plan_select`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_plan_select`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_plan_select` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Prints the template select of a plan not yet started, "Start a plan from a template", or, with no templates, "No plan templates yet." with a link to make one. Says whether it drew the select.

- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_templates`
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_box`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_expo_section`
- Sends:
  - output `the select "Start a plan from a template"`: cic_plan_tpl, "No plan" first only when asked
  - output `"No plan templates yet. Make one under Events › Plan templates."`: with no templates; links to admin.php?page=cic-events&tab=plans

## `cic_plan_box`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_plan_box`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_plan_box` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Prints the Plan box. With no plan: the template select and "The steps are added when you save the Event.", preselecting on a draft in a Series the template of the Event it was duplicated from (else the Series' first), unless staff chose "No plan" over it before. Then the plan and the Event's other tasks.

- Runs when:
  - hook `the Event edit screen's boxes`: the callback of the cic-tasks box
  - test `tests/e2e/specs/46-event-plans.spec.js`: a new Event with a template chosen; duplicates preselecting the original's template over an earlier Event of the Series
  - test `tests/e2e/specs/45-staff-tasks.spec.js`: no plan, then a task added from the link
- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_of`
  - `careers-industry-core/inc/events/series.php#cic_event_series_members`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_template`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_select`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_lines`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `_cic_ev_dup_of`: the Event this draft was duplicated from: its plan's template is preselected first
  - post-meta `cic_ev_series`: on a draft, for the preselect: the original's Series must still be this one; else the template of the first other Event of the Series (earliest first) with a plan
  - post-meta `_cic_plan_declined`: '1' turns the preselect off: staff saved No plan over it
- Sends:
  - output `the nonce cic_plan_box`: in the field cic_plan_box_nonce, only with no plan
  - output `the hidden field cic_plan_offered`: the template preselected, or 0
  - output `"The steps are added when you save the Event."`: under the select

## `cic_plan_box_save`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_plan_box_save`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_plan_box_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Saves the Plan box: when the select names a template and the Event has no plan, starts the plan as the staff member saving. "No plan" saved over a Series' preselect is remembered, so it isn't offered again.

- Runs when:
  - hook `save_post_ci_event`: priority 20, after the Details box's save at 10
  - test `tests/e2e/specs/46-event-plans.spec.js`: Save draft of a new Event, twice
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_template`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_of`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `cic_plan_box_nonce`
  - request `cic_plan_tpl`: the template chosen, 0 for No plan
  - request `cic_plan_offered`: the template the box preselected, 0 for none
- Writes:
  - post `ci_task`: the plan's tasks, through cic_plan_start
  - post-meta `_cic_plan_declined`: '1' when No plan is saved over a preselect; never cleared
- Assumes:
  - Skips autosaves and revisions, then checks the cic_plan_box nonce and cic_rel_can() before it records a declined preselect or starts a plan.

## `cic_plan_expo_section`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_plan_expo_section`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_plan_expo_section` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Prints the Plan section of an Expo's screen, right after Details: with no plan, the template select and "Start plan"; then the plan and the Expo's other tasks. Nothing for people without Manage relationships.

- Runs when:
  - call `careers-industry-core/inc/expo/admin.php`: cic_expo_admin_expo, right after Details
  - test `tests/e2e/specs/46-event-plans.spec.js`: "Start plan", and gone without the permission
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_of`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_select`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_lines`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
- Sends:
  - output `the Plan section`: #expo-plan-h and #expo-plan; nothing without Manage relationships
  - output `the form "Start plan"`: to admin-post.php, action cic_plan_start, nonce cic_plan_start, cic_plan_expo

## `cic_plan_new_expo_field`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_plan_new_expo_field`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_plan_new_expo_field` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Prints the "Plan template" select of the new Expo form, "No plan" first, for staff when there is a template.

- Runs when:
  - hook `cic_expo_new_fields`: fired inside the new Expo form
  - test `tests/e2e/specs/46-event-plans.spec.js`: an Expo made with a template; gone without the permission
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_templates`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the select "Plan template"`: cic_plan_tpl (#expo-new-plan), "No plan" first; nothing without the permission or templates

## `cic_plan_expo_created`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_plan_expo_created`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_plan_expo_created` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

After the new Expo form makes an Expo, starts its plan from the posted "Plan template", for staff, when it names a template.

- Runs when:
  - hook `cic_expo_saved`: from cic_expo_do_new with $was []
  - test `tests/e2e/specs/46-event-plans.spec.js`: the new Expo form with a template
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_template`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `cic_plan_tpl`: the new Expo form's nonce was checked by cic_expo_admin_actions
- Writes:
  - post `ci_task`: the plan's tasks, through cic_plan_start

## `cic_plan_start_post`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_plan_start_post`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_plan_start_post` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Takes "Start plan" on an Expo's screen: starts the plan as the signed-in staff member, says what happened, and goes back to the screen.

- Runs when:
  - hook `admin_post_cic_plan_start`
  - test `tests/e2e/specs/46-event-plans.spec.js`: "Start plan" on an Expo
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
  - `careers-industry-core/inc/helpers.php#cic_flash`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `_wpnonce`: cic_plan_start
  - request `cic_plan_tpl, cic_plan_expo, cic_plan_event`
- Writes:
  - post `ci_task`: the plan's tasks, through cic_plan_start
- Sends:
  - output `a notice`: "Plan started from {template}." or the refusal
  - redirect `the Expo's screen at #expo-plan-h`: or the Event's edit screen

## `cic_rel_box_add`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_rel_box_add`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_rel_box_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Adds the Relationship box to the Organization edit screen, for people with Manage relationships only.

- Runs when:
  - hook `add_meta_boxes_ci_org`
  - test `tests/e2e/specs/41-relationships.spec.js`: with and without the permission
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the Relationship box`: side column of the Organization screen; only for people with Manage relationships

## `cic_people_section`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_people_section`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_people_section` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Draws the People who took part section of an Expo's or a Review Event's screen: what will happen before the event is over, and after it how many people wait under To link, with the button that logs who took part now.

- Runs when:
  - call `careers-industry-core/inc/relationships/admin.php`: cic_people_expo_section and cic_people_rev_section
  - test `tests/e2e/specs/47-people-known.spec.js`: the section on an Expo's and a Review Event's screen
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/people.php#cic_people_held_count`
  - `careers-industry-core/inc/relationships/people.php#cic_people_event_key`
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_people_expo_section`
  - `careers-industry-core/inc/relationships/admin.php#cic_people_rev_section`
- Sends:
  - output `the People who took part section`: #people-h and #people; nothing without Manage relationships
  - output `the form "Log who took part now"`: to admin-post.php, action cic_people_run, nonce cic_people_run, cic_people_kind and cic_people_id

## `cic_people_expo_section`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_people_expo_section`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_people_expo_section` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

The People who took part section of an Expo's screen: nothing for a Cancelled Expo, else `cic_people_section` with whether the Expo is over.

- Runs when:
  - call `careers-industry-core/inc/expo/admin.php`: cic_expo_admin_expo, right after the Plan section
  - test `tests/e2e/specs/47-people-known.spec.js`: an Expo not yet over, and one that is over
- Calls:
  - `careers-industry-core/inc/relationships/admin.php#cic_people_section`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_over`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the People who took part section`: nothing for a Cancelled Expo

## `cic_people_rev_section`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_people_rev_section`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_people_rev_section` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

The People who took part section of a Review Event's screen: nothing for the Expo's own Review Event or a Cancelled one, else `cic_people_section` with whether the event is past.

- Runs when:
  - call `careers-industry-core/inc/reviews/admin.php`: cic_rev_admin_event, right after the Reviewers
  - test `tests/e2e/specs/47-people-known.spec.js`: a Review Event that ended yesterday, and one that is coming
- Calls:
  - `careers-industry-core/inc/relationships/admin.php#cic_people_section`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_is_expo_uid`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_timing`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the People who took part section`: nothing for the Expo's own Review Event or a Cancelled one

## `cic_people_run_post`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_people_run_post`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_people_run_post` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Takes "Log who took part now": runs that one event as the signed-in staff member, says how many were linked, created and held (or that someone else is linking people right now), and goes back to the screen.

- Runs when:
  - hook `admin_post_cic_people_run`
  - test `tests/e2e/specs/47-people-known.spec.js`: "Log who took part now" on an Expo and a Review Event, and while the `people-hold` helper route holds the lock
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
  - `careers-industry-core/inc/relationships/people.php#cic_people_counts`
  - `careers-industry-core/inc/helpers.php#cic_flash`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `_wpnonce`: cic_people_run
  - request `cic_people_kind, cic_people_id`
- Writes:
  - post `ci_contact, ci_touchpoint and the options cic_people_held and cic_people_done`: through cic_people_run
  - other `the activity log: people_logged`: with the staff member as the actor
- Sends:
  - output `a notice`: "Logged who took part: {linked} linked, {created} new Contacts, {held} to link." ("1 new Contact" for one), an error notice with the busy refusal's words when the lock stayed busy, or a refusal for an event that isn't over
  - redirect `the Expo's or Review Event's screen at #people-h`

## `cic_rel_box`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_rel_box`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_rel_box` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Draws the Relationship box: a select of Prospect, Engaged and Dormant, or the Partner line when the Organization has a Partnership level.

- Runs when:
  - hook `add_meta_boxes_ci_org`: as the callback of the `cic-rel` box
  - test `tests/e2e/specs/41-relationships.spec.js`: Add organization, a level, a Member
- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_members`
  - `careers-industry-core/inc/relationships/relationship.php#cic_org_relationship`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `cic_org_level`
- Sends:
  - output `the Relationship box`: a select of Prospect, Engaged and Dormant (no Prospect with Members) or the Partner line, the `cic_rel_save` nonce and the help text

## `cic_rel_box_save`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_rel_box_save`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_rel_box_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Saves the Relationship box when the Organization is saved: only with the box's nonce and the permission, and only a choice the rules allow.

- Runs when:
  - hook `save_post_ci_org`: priority 5, before the Organization box's save at 10
  - test `tests/e2e/specs/41-relationships.spec.js`: saves and forged saves
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_members`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_clean_choice`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_set`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `cic_relationship`: the choice
  - request `cic_rel_nonce`
  - request `cic_org_level`: only with the Organization box's own nonce, to judge against the level about to be saved
  - request `cic_type`
  - post-meta `cic_org_level`
- Writes:
  - post-meta `cic_relationship`: through `cic_rel_set`, only a choice the rules allow
- Assumes:
  - Checks the `cic_rel_save` nonce, `cic_rel_can()`, autosave and revision before it stores.
