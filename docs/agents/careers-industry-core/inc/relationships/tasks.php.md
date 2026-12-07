# careers-industry-core/inc/relationships/tasks.php

Staff tasks, the to-dos staff assign each other about an Event, an Organization or a Contact. The private post type, the rules that clean a task and work out a repeat's next due date, the words a task's due date and repeat are shown in, who counts as staff, the functions that add, change, finish, list, count and delete tasks, the one-time copy a finished repeating task makes, and what happens to a Contact's tasks when the Contact is erased or deleted for good.

A Staff task is a to-do one staff member gives another, or themselves: "Call Dana back", "Send the Expo packet". It can have a due date, can repeat every so many weeks or months, and can be about an Event, an Organization and a Contact, each optional. Tasks are staff-only: never on a public page, in a feed, in search, in a public REST answer or in a privacy export.

Page: `/codebase/careers-industry-core/inc/relationships/tasks/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Documented: 23. With facts: 23.

## `cic_task_register`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_register`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_register` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Registers the post type `ci_task`: private, with no screens, and only for people with the Contacts capability.

- Runs when:
  - hook `init`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Every capability of the post type, `read` included, maps to `cic_manage_relationships`, which only `cic_contact_grant_cap` grants.
  - Not public, not queryable, not in search, REST, menus or sitemaps, no rewrite or query variable, and no screens (`show_ui` false).
  - `delete_with_user` false and `can_export` false: deleting a staff account keeps its tasks, and Tools › Export leaves them out.

## `cic_task_clean`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_clean`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Cleans a task's title, due date, notes and repeat as the routes send them, and gives back each refusal under the name of its field.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: staff tasks" checks
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_text`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tp_add`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_add`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
- Assumes:
  - When only the repeat is sent, the caller passes the task's current due date in `$in['due']`.
  - Every place that shows the title or notes escapes them: nothing but invalid UTF-8 is taken out.

## `cic_task_next_due`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_next_due`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_next_due` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Works out the due date of the task a repeat makes: the first date after today, stepping by the repeat from the due date or from the day the task was done.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: staff tasks" checks
- Called by:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_spawn`
- Assumes:
  - `$today` is today's date as `Y-m-d` in the site's time zone.

## `cic_task_repeat_label`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_repeat_label`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_repeat_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Says a repeat in words: "Every week", "Every 2 weeks", "Every month", "Every 3 months", with ", from when it’s done" after it when it counts from then.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: staff tasks" checks
- Called by:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`

## `cic_task_repeat_cell`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_repeat_cell`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_repeat_cell` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Writes a repeat as a CSV cell: "every week", "every 2 weeks", "every month", "every 3 months", with " from completion" after it when it counts from when the task is done.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: staff tasks" checks
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`

## `cic_task_repeat_parse`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_repeat_parse`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_repeat_parse` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Reads a `repeat` cell from a CSV file: a repeat, no repeat ("none"), or nothing it can read.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: staff tasks" checks
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`
- Assumes:
  - The caller treats an empty cell as no change before it asks: an empty cell is `null` here, never "none".

## `cic_task_ap_date`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_ap_date`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_ap_date` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Writes a date the way the site writes dates for people: "Dec. 7", with the year only when it isn't this year ("March 3, 2027").

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: staff tasks" checks
- Called by:
  - `careers-industry-core/inc/relationships/task-mail.php#cic_task_tick`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_due_line`
- Assumes:
  - The month names match `relDate()` in `assets/relationships.js`.

## `cic_task_due_line`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_due_line`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_due_line` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Says when a task is due, or when it was done: "Due today", "Due tomorrow", "Due Dec. 20", "Overdue since Dec. 3", "No due date" or "Done Dec. 5".

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: staff tasks" checks; nothing in the plugin calls it yet
- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_ap_date`
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_task_event_box`
  - `careers-industry-core/inc/relationships/task-mail.php#cic_task_mail_list`

## `cic_task_staff`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_staff`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_staff` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Lists the staff a task can be assigned to: every Administrator with Manage relationships, by name.

- Calls:
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_admins`
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_task_lookups`
  - `careers-industry-core/inc/relationships/page.php#cic_rel_page_config`
  - `careers-industry-core/inc/relationships/task-mail.php#cic_task_tick`
- Assumes:
  - `admin.php` has loaded: it is called while a request runs, never as the file loads.

## `cic_task_owner_ok`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_owner_ok`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_owner_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Says whether a task can be assigned to an account: it must be staff, with Manage relationships.

- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
- Called by:
  - `careers-industry-core/inc/relationships/task-mail.php#cic_task_tick`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_add`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_update`

## `cic_task_events`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_events`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_events` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Lists the Events a task can be about: those not in the Trash that start no more than 90 days ago, or have no start yet, at most 200.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/relationships/page.php#cic_rel_page_config`
- Reads:
  - post `ci_event`: any status but the Trash and `auto-draft`
  - post-meta `cic_ev_start`

## `cic_task_about_ok`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_about_ok`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_about_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Checks that the Event, Organization and Contact a task is about are still there and not in the Trash.

- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
- Called by:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_add`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
- Reads:
  - post `ci_event`
  - post `ci_org`
  - post `ci_contact`

## `cic_task_with_day`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_with_day`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_with_day` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Adds the day of the month to a cleaned repeat, so monthly repeats keep that day: the due date's day, or the day the task already repeats on when its due date and unit aren't changing.

- Runs when:
  - test `tests/e2e/specs/45-staff-tasks.spec.js`: through the `task-update` route: a task made from a Jan. 31 one keeps day 31
- Called by:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_add`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
- Assumes:
  - `$due` is a cleaned `Y-m-d` or `''`.
  - `$old` and `$old_due` are the repeat and due date as stored, so an unchanged save keeps the stored day.

## `cic_task_add`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_add`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Adds a task: checks what it is about, cleans its fields, checks the owner is staff, and saves it, open, as its own series.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the helper route `task-make`
- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_about_ok`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_clean`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_owner_ok`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_with_day`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_insert`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write_task`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tp_add`
- Writes:
  - post `ci_task`: published, the title as title, the notes as content, `$by` as author
  - post-meta `cic_task_owner`
  - post-meta `cic_task_status`: `open`
  - post-meta `cic_task_due`: only when there is one
  - post-meta `cic_task_repeat`: only when it repeats, with `day`
  - post-meta `cic_task_event`: only when there is one
  - post-meta `cic_task_org`: only when there is one
  - post-meta `cic_task_contact`: only when there is one
  - post-meta `cic_task_series`: its own ID

## `cic_task_update`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_update` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Changes a task: any of its fields, its owner, what it is about, and its status. Finishing a repeating task makes the next one.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the helper routes `task-make` and `task-done`
- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_about_ok`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_clean`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_owner_ok`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_with_day`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_spawn`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_insert`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write_task`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_save`
- Reads:
  - post-meta `cic_task_due`
  - post-meta `cic_task_repeat`
  - post-meta `cic_task_owner`
  - post-meta `cic_task_status`
- Writes:
  - post `ci_task`: the title and notes, when sent
  - post-meta `cic_task_due`
  - post-meta `cic_task_overdue_mailed`: removed when the due date changes
  - post-meta `cic_task_repeat`
  - post-meta `cic_task_owner`
  - post-meta `cic_task_event`
  - post-meta `cic_task_org`
  - post-meta `cic_task_contact`
  - post-meta `cic_task_status`
  - post-meta `cic_task_done_on`: set on finishing, removed on reopening
  - post-meta `cic_task_done_by`: set on finishing, removed on reopening
- Assumes:
  - An Event, Organization or Contact is checked only when its ID differs from the one stored, so a task about an Event since trashed or deleted can still be edited.

## `cic_task_spawn`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_spawn`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_spawn` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Makes the next task of a repeating one, once: a copy, open, due on the repeat's next date. A second call, even at the same moment, makes nothing.

- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_next_due`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_insert`
- Called by:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
- Reads:
  - post-meta `cic_task_repeat`
  - post-meta `cic_task_due`
  - post-meta `cic_task_done_on`
  - post-meta `cic_task_series`
  - post-meta `cic_task_next`: read again from the database, under the claim: there already means no copy
- Writes:
  - option `cic_task_spawn_{id}`: the claim: added with `add_option( …, '1', '', false )` before anything else, deleted again on every path after it was taken
  - post-meta `cic_task_next`: the copy's ID, once it is saved
  - post `ci_task`: the copy: published, open, the same author, title, notes, owner, records, repeat and series
- Assumes:
  - add_option() inserts with ON DUPLICATE KEY UPDATE: a second insert of the same value reports failure, which is why the claim's value is always '1'.
  - If PHP stops between the claim and letting it go, the option stays, and that task makes no next one until it is deleted.

## `cic_task_row`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Gives a task as the screens list it: its fields, who it is assigned to and by, what it is about by name, and its repeat in words.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the helper route `task-get`
- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_repeat_label`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_by`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_name`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_owner_ok`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_delete`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_save`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_list`
- Reads:
  - post `ci_task`
  - post-meta `cic_task_due`
  - post-meta `cic_task_status`
  - post-meta `cic_task_owner`
  - post-meta `cic_task_repeat`
  - post-meta `cic_task_done_on`
  - post-meta `cic_task_next`
  - post-meta `cic_ev_start`
- Assumes:
  - Whatever shows the row escapes its title, notes and names: they are as written.

## `cic_task_list`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_list`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_list` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Lists tasks as rows, open ones by due date and those done in the last 30 days, filtered by owner, Event, Organization or Contact.

- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_task_event_box`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tasks`
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_serve`
  - `careers-industry-core/inc/relationships/task-mail.php#cic_task_tick`
- Reads:
  - post `ci_task`: published, open or done in the last 30 days

## `cic_task_open_counts`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_open_counts`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_open_counts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Counts the open tasks about each Organization and each Contact, in one database query.

- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`
- Reads:
  - table `postmeta`: `cic_task_org`, `cic_task_contact` and `cic_task_status` of published `ci_task` posts

## `cic_task_delete`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_delete`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Deletes a task for good, then writes `task_deleted` in the activity log. When WordPress couldn't delete it, it logs nothing and hands back an error.

- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_subject`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_not_deleted`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_delete`
- Writes:
  - post `ci_task`: deleted for good
- Sends:
  - log `task_deleted`: the title as detail, against the Organization, else the Contact, else 0

## `cic_task_ids_for_contact`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_ids_for_contact`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_ids_for_contact` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

Finds the tasks about a Contact, in any status; or only those about that Contact alone, with no Organization and no Event.

- Called by:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_contact_deleting`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_erase_for_contact`
- Reads:
  - post-meta `cic_task_contact`
  - post-meta `cic_task_org`: with `$alone`
  - post-meta `cic_task_event`: with `$alone`

## `cic_task_erase_for_contact`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_erase_for_contact`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_erase_for_contact` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

An Erasure of a Contact: deletes for good every task about that Contact, those also about an Organization or Event too.

- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_ids_for_contact`
- Called by:
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Writes:
  - post `ci_task`: every one whose `cic_task_contact` is the Contact, deleted for good

## `cic_task_contact_deleting`

- Id: `careers-industry-core/inc/relationships/tasks.php#cic_task_contact_deleting`
- Page: `/codebase/careers-industry-core/inc/relationships/tasks/#fn-cic_task_contact_deleting` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/tasks.mdx`)

When staff delete a Contact for good, deletes for good the tasks about that Contact alone. Those also about an Organization or an Event stay, showing "a deleted Contact".

- Runs when:
  - hook `before_delete_post`
  - test `tests/e2e/specs/45-staff-tasks.spec.js`: through the `relp-force-delete` route
- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_ids_for_contact`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['cic_contact_erasing']`: set by the cic-contacts eraser; then it does nothing
- Writes:
  - post `ci_task`: deleted for good, only those about the Contact and no Organization or Event
- Assumes:
  - It runs only when a Contact is deleted for good: trashing doesn't fire before_delete_post.
  - The Contact's contact_deleted log line, from cic_contact_deleting, stands for these deletes.
