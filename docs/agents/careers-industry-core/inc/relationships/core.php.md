# careers-industry-core/inc/relationships/core.php

The Relationships module's switch and the Manage relationships permission, meaning whether the module is on, whether a person has the permission, and giving or taking it away.

Relationships is staff's own record of how the School stands with each Organization. This file holds the two questions every part of it asks first: is the module on, and may this person use it? It also holds the function that gives or takes away the permission, Manage relationships, and the one that takes it away when someone stops being an Administrator.

Page: `/codebase/careers-industry-core/inc/relationships/core/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/core.mdx`)

Documented: 4. With facts: 4.

## `cic_rel_on`

- Id: `careers-industry-core/inc/relationships/core.php#cic_rel_on`
- Page: `/codebase/careers-industry-core/inc/relationships/core/#fn-cic_rel_on` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/core.mdx`)

Says whether the Relationships module's screens are on.

- Runs when:
  - test `dev/checks.php`: lifted and run by the Relationships checks
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_perm_save`
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_perm_section`
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_settings_page`
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_settings_save`
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/people.php#cic_people_tick`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_tick`
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_serve`
  - `careers-industry-core/inc/relationships/task-mail.php#cic_task_tick`
- Reads:
  - option `cic_rel_on`: `'1'` or `'0'`; a site that never saved the switch has no value, which reads as on
- Assumes:
  - Turning the module off hides its screens, not its data rules, so code that applies a data rule must not ask this.

## `cic_rel_can`

- Id: `careers-industry-core/inc/relationships/core.php#cic_rel_can`
- Page: `/codebase/careers-industry-core/inc/relationships/core/#fn-cic_rel_can` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/core.mdx`)

Says whether a person has Manage relationships: the module is on, they are an Administrator, and someone gave it to them.

- Runs when:
  - test `dev/checks.php`: lifted and run by the Relationships checks
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_on`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_account_links`
  - `careers-industry-core/inc/accounts/core.php#cic_log_detail`
  - `careers-industry-core/inc/admin-menu.php#cic_contacts_table_moved`
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_page`
  - `careers-industry-core/inc/admin-menu.php#cic_events_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_jobs_tabs`
  - `careers-industry-core/inc/admin-menu.php#cic_knowledge_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_orgs_tabs`
  - `careers-industry-core/inc/relationships/admin.php#cic_people_run_post`
  - `careers-industry-core/inc/relationships/admin.php#cic_people_section`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_box_save`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_expo_created`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_expo_section`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_new_expo_field`
  - `careers-industry-core/inc/relationships/admin.php#cic_plan_start_post`
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_box_add`
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_box_save`
  - `careers-industry-core/inc/relationships/admin.php#cic_task_event_box_add`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_route`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_told_seen_post`
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_told_notice`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_grant_cap`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_by_name`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_event_box`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_event_box_add`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_expo_section`
  - `careers-industry-core/inc/relationships/page.php#cic_rel_app_here`
  - `careers-industry-core/inc/relationships/page.php#cic_rel_page_config`
  - `careers-industry-core/inc/relationships/page.php#cic_rel_shell`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_can`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_index`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_org`
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_serve`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_owner_ok`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_staff`
- Reads:
  - user-meta `cic_rel_manage`: `'1'` when the person was given Manage relationships
- Assumes:
  - It never asks `cic_can()`, which says yes to every Administrator; being an Administrator isn't enough, so the person must also hold the meta.
  - A person who isn't signed in (0), and a person who has the meta but is no longer an Administrator, both get `false`.

## `cic_rel_set_permission`

- Id: `careers-industry-core/inc/relationships/core.php#cic_rel_set_permission`
- Page: `/codebase/careers-industry-core/inc/relationships/core/#fn-cic_rel_set_permission` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/core.mdx`)

Gives or takes away Manage relationships for one Administrator, and records it in the activity log when it changed something.

- Runs when:
  - call `careers-industry-core/inc/relationships/admin.php`: `cic_rel_perm_save` calls it once for each Administrator
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_perm_save`
- Reads:
  - user-meta `cic_rel_manage`
- Writes:
  - user-meta `cic_rel_manage`: set to `'1'` when given, deleted when taken away
- Sends:
  - log `rel_permission`: subject the person, detail `given` or `taken away`, only when the answer changed
- Assumes:
  - The caller has checked the nonce and `manage_options`.
  - A person who isn't an Administrator is refused both ways; a meta left on someone who stopped being one is taken away by `cic_rel_role_changed`, not here.

## `cic_rel_role_changed`

- Id: `careers-industry-core/inc/relationships/core.php#cic_rel_role_changed`
- Page: `/codebase/careers-industry-core/inc/relationships/core/#fn-cic_rel_role_changed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/core.mdx`)

Takes Manage relationships away from someone who has stopped being an Administrator, so making them one again doesn't hand it back.

- Runs when:
  - hook `set_user_role`: an account's role was set
  - hook `remove_user_role`: a role was removed from an account
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_rel_manage`
- Writes:
  - user-meta `cic_rel_manage`: deleted when the person can no longer `manage_options`
- Sends:
  - log `rel_permission`: subject the person, detail `taken away`, only when the meta was there
- Assumes:
  - It reads `user_can()` after WordPress has changed the role, so a demotion is seen; it deletes the meta itself because `cic_rel_set_permission` refuses anyone who isn't an Administrator.
