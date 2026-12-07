# careers-industry-core/inc/relationships/admin.php

The Relationships module's staff screens, the switch on Settings › Relationships, the Manage relationships section on Settings › Permissions, the Relationship box on the Organization screen, the Tasks box on the Event screen, and the forms that save them.

This file draws and saves the three places staff control Relationships:

Page: `/codebase/careers-industry-core/inc/relationships/admin/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Documented: 10. With facts: 10.

## `cic_rel_settings_save`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_rel_settings_save`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_rel_settings_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Saves the switch on Settings › Relationships, logs a change, and sends staff back with "Saved."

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

Saves the Manage relationships boxes on Settings › Permissions: gives it to every Administrator who is ticked and takes it from every one who isn't.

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

Draws Settings › Relationships: the "Turn on relationships" checkbox, its hint and a Save button.

- Runs when:
  - admin `Careers & Industry › Settings, Relationships tab`: the `relationships` tab of `cic_settings_hub` in admin-menu.php
  - test `tests/e2e/specs/41-relationships.spec.js`
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_on`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_settings_hub`
- Reads:
  - option `cic_rel_on`
- Sends:
  - output `the Relationships tab`: one checkbox, "Turn on relationships", its hint, the `cic_rel_settings` nonce and a Save button
- Assumes:
  - Its caller, `cic_hub`, has checked `manage_options`.

## `cic_rel_perm_section`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_rel_perm_section`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_rel_perm_section` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Draws the Manage relationships section at the end of Settings › Permissions: a box for each Administrator, ticked for those who have it. Draws nothing while the module is off.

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

Adds the Tasks box to the Event edit screen, for people with Manage relationships only.

- Runs when:
  - hook `add_meta_boxes_ci_event`
  - test `tests/e2e/specs/45-staff-tasks.spec.js`: the box is there with the permission and gone without it
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the Tasks box`: id cic-tasks, in the side column of the Event screen, drawn by cic_task_event_box

## `cic_task_event_box`

- Id: `careers-industry-core/inc/relationships/admin.php#cic_task_event_box`
- Page: `/codebase/careers-industry-core/inc/relationships/admin/#fn-cic_task_event_box` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/admin.mdx`)

Prints the Tasks box: the Event's open tasks, or "No tasks for this Event yet.", and a link to My tasks for this Event.

- Runs when:
  - hook `the Event edit screen's boxes`: the callback of the cic-tasks box
  - test `tests/e2e/specs/45-staff-tasks.spec.js`: empty box, then a task added from the link
- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_list`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_due_line`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `the Event's open tasks`: every owner; through cic_task_list
- Sends:
  - output `the Event's open tasks, or "No tasks for this Event yet."`: each title, due line and owner escaped
  - output `the link "Add and change tasks in My tasks"`: to admin.php?page=cic-relationships&tab=tasks&event={id}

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
