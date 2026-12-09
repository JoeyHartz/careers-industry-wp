# careers-industry-core/inc/relationships/import.php

Exporting and importing Organizations, Contacts, touchpoints, staff tasks and plan template steps as CSV files for Relationships. Which records an export takes, each record's values in its kind's columns, the export; and the import's plan (matching each row, cleaning it and comparing it with the record), its preview token, and the writes and log line of the import itself.

Staff can take every Organization, every Contact, every touchpoint, every Staff task or every step of every Plan template out of the site as a CSV file, to read in a spreadsheet or to change and bring back in. This file builds that file. For each record it works out the value of every column, written the way an import reads it: a Relationship as "Engaged", not `engaged`, a list of tags as `Advisory committee; Alumni board`, an Organization by its name, not its number. So a file exported and imported again changes nothing.

Page: `/codebase/careers-industry-core/inc/relationships/import/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Documented: 36. With facts: 36.

## `cic_imp_bad_kind`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_bad_kind`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_bad_kind` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

The refusal for an import or export that doesn't say which kind of record the file holds.

- Calls:
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_export`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import_preview`
- Sends:
  - response `400 cic_invalid with the caller's message`: "Not exported. …" from the export route, "Not imported. …" from the import routes and `cic_imp_plan`; with `fields.kind` "Choose what the file holds: Organizations, Contacts, Touchpoints, Staff tasks or Plan template steps."

## `cic_imp_org_name`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_org_name`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_org_name` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

An Organization's name for a cell, as staff typed it, or nothing when it is gone or in the Trash.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_own`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_tp`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
- Reads:
  - post `ci_org`: its type, status and title

## `cic_imp_event_name`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_event_name`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_event_name` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

An Event's title for a staff task's `event` cell, as staff typed it, or nothing when the Event is gone or in the Trash.

- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
- Reads:
  - post `ci_event`: its type, status and title

## `cic_imp_contact_cell`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_contact_cell`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_contact_cell` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

How a touchpoint's or a staff task's `contact` cell names its Contact: by email, or by name when the Contact has no email.

- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
- Reads:
  - post `ci_contact`: its status, email and name

## `cic_imp_ids`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_ids`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_ids` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

The IDs of every record an export of a kind writes: smallest first, or for plan template steps, template by template.

- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_stati`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_templates`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_export`
- Reads:
  - post `ci_org`: through cic_orgs_all: every status but the Trash
  - post `ci_contact`: in the statuses cic_rel_contact_stati gives: all but the Trash and auto-drafts
  - post `ci_touchpoint`: published only
  - post `ci_task`: published (every task is): everyone's, open and done
  - post `ci_plan_tpl`: through cic_plan_templates: every template, by name, and its steps (`cic_tpl_steps`) in order

## `cic_imp_values`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_values`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_values` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

One record's values in its kind's columns, each written the way an import reads it.

- Calls:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_columns`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
  - `careers-industry-core/inc/relationships/relationship.php#cic_org_relationship`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_org_name`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_row`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_contact_cell`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_repeat_cell`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_event_name`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_step_find`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_link_cell`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_export`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_org`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_step`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_tp`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write`
- Reads:
  - post `ci_org`
  - post `ci_contact`
  - post `ci_touchpoint`
  - post `ci_task`: its title (the task) and content (the notes)
  - post-meta `cic_task_due`
  - post-meta `cic_task_owner`: written as the account's email, or empty when the account is gone
  - post-meta `cic_task_status`
  - post-meta `cic_task_repeat`
  - post-meta `cic_task_event`
  - post-meta `cic_task_org`
  - post-meta `cic_task_contact`
  - other `ci_contact_tag`: a Contact's tag names, with `&amp;` and other entities decoded
  - post-meta `cic_tpl_steps`: through cic_imp_step_find: a template's steps, and its title
  - other `user accounts`: a step's owner, written as their email, or empty when the account is gone
- Assumes:
  - The caller chose which records to ask about: a Contact in the Trash still has values here.

Known quirks:

- **question, open** (`imp-list-cell-separator-in-a-name`, found relationships phase 5, task 2 (export)): An export joins a Contact's past Organizations and tags with "; ", and nothing stops an Organization name holding a semicolon, or a tag holding a semicolon or a comma (an import splits tags on both), so such a record would not come back the same from its own export. The same holds for a plan template step's checklist items and link labels, joined with "; " too.

  The plan's ruling 9 chose semicolons because Organization names can hold commas. A name like "Smith; Jones" is still allowed by `cic_org_create` and the edit screen, and a tag like "Board, alumni" by the Tags screen. Rare at this site's size; the import reports the pieces of such a past Organization as Organizations it can't find (a problem on the row), and adds such a tag as two tags. Escaping the separator, or refusing it in names and tags, would close it.

  Evidence: careers-industry-core/inc/relationships/import.php, `cic_imp_values` (`implode( '; ', ... )` for `past_organizations` and `tags`); careers-industry-core/inc/relationships/csv.php, `cic_imp_list` (splits on `;`, and on `,` when asked); import.php, `cic_imp_plan_contact` (past Organizations on semicolons only, tags on both); import.php, `cic_imp_values` and `cic_imp_link_cell` (a step's `checklist` and `links`), read back by `cic_imp_plan_step` on semicolons. `docs/editing.md` names the step case under Limits.

## `cic_imp_step_find`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_step_find`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_step_find` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Finds the plan template step an id cell names, with its template.

- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_template`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_step`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
- Reads:
  - post `ci_plan_tpl`: only when `$tpls` isn't given
  - post-meta `cic_tpl_steps`: only when `$tpls` isn't given

## `cic_imp_link_cell`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_link_cell`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_link_cell` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Writes a step's links as one cell: each web address with its label after a space, separated by semicolons.

- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_step`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
- Facts: checked, nothing to record.

## `cic_imp_export`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_export`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_export` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Builds the CSV file of every record of a kind and writes the export in the activity log.

- Calls:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_columns`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_ids`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/relationships/csv.php#cic_csv_write`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_export`
- Sends:
  - log `rel_export`: subject 0; detail "{Kind label}: {n} rows" ("Staff tasks: 4 rows"); actor `$by`
- Assumes:
  - The caller has checked the person has Manage relationships: the file holds staff-only records.

## `cic_imp_bad_file`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_bad_file`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_bad_file` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

The refusal for a file the import can't use, with the reason under the file field.

- Calls:
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan`
- Sends:
  - response `400 cic_invalid`: "Not imported. Check the fields marked below." with the reason under `fields.csv`

## `cic_imp_lists`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_lists`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_lists` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Which columns of a kind hold lists, and whether a list in them may use commas as well as semicolons.

- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_org`
- Facts: checked, nothing to record.

## `cic_imp_noun`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_noun`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_noun` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

What a problem calls a record of a kind: Organization, Contact, touchpoint, task or step.

- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_by_id`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan`
- Facts: checked, nothing to record.

## `cic_imp_tp_key`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_tp_key`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_tp_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

What makes two touchpoints the same: the same day, kind, summary, Organization and Contact.

- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_tp`
- Facts: checked, nothing to record.

## `cic_imp_task_key`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_task_key`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_task_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

What makes two staff tasks the same: the same title, due date, Event, Organization and Contact, with case and extra spaces ignored.

- Calls:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_email_key`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_task_lookups`

## `cic_imp_lookups`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_lookups` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Reads, once per plan, everything a row is matched against: Organizations by name and domain, Contacts by email and name, and touchpoints or staff tasks; or for plan template steps, the staff and the templates.

- Calls:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_step_lookups`
  - `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_email_key`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_tp_key`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_task_lookups`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan`
- Reads:
  - post `ci_org`: through cic_orgs_all: every status but the Trash
  - post `ci_contact`: every status but auto-draft, the Trash included, in one query (Contacts, touchpoints and staff tasks files)
  - post-meta `cic_contact_email`
  - post `ci_touchpoint`: published, in one query (touchpoints files only)
  - post-meta `cic_tp_date`
  - post-meta `cic_tp_kind`
  - post-meta `cic_tp_org`
  - post-meta `cic_tp_contact`

## `cic_imp_task_lookups`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_task_lookups`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_task_lookups` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

The part of the lookups only a staff tasks file needs: the Events by title, the staff by email, and every task by its key.

- Calls:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_staff`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_task_key`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`
- Reads:
  - post `ci_event`: every status but the Trash and auto-draft, in one query
  - post `ci_task`: published (every task), in one query
  - post-meta `cic_task_due`
  - post-meta `cic_task_event`
  - post-meta `cic_task_org`
  - post-meta `cic_task_contact`
- Assumes:
  - `$look` already holds the Organizations and Contacts cic_imp_lookups reads.

## `cic_imp_staff`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_staff`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_staff` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

The staff who can be given a task or a plan template step, by their email.

- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_staff`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_step_lookups`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_task_lookups`
- Reads:
  - other `user accounts`: the email of each staff member cic_task_staff lists

## `cic_imp_step_lookups`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_step_lookups`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_step_lookups` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Reads, once per plan of a plan template steps file, the staff and every template, by name.

- Calls:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_staff`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_templates`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`
- Reads:
  - post `ci_plan_tpl`: every template, through cic_plan_templates
  - post-meta `cic_tpl_steps`

## `cic_imp_find`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_find`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_find` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Finds the one Organization or Contact a name in a cell names, or says why it can't.

- Calls:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_tp`

## `cic_imp_own`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_own`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_own` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Which of a Contact's own Organizations a name in a cell names, so a name another Organization shares still finds the Contact's own.

- Calls:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_org_name`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
- Reads:
  - post `ci_org`: the title of each Organization in `$ids`, through cic_imp_org_name
- Assumes:
  - `$ids` are the record's own Organizations as stored, not a lookup of every Organization.

## `cic_imp_by_id`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_by_id`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_by_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

The record a row's `id` cell names, if it is a live record of the file's kind.

- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_noun`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_org`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_tp`
- Reads:
  - post `ci_org`
  - post `ci_contact`
  - other `$look`: the touchpoint and task IDs cic_imp_lookups read

## `cic_imp_plan_org`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_plan_org`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_plan_org` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Works out what one row of an Organizations file would do: which Organization it is, what it would change or keep, and any problem.

- Calls:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_choice`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_list`
  - `careers-industry-core/inc/accounts/orgs.php#cic_clean_domains`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_clean_details`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_by_id`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
  - `careers-industry-core/inc/relationships/relationship.php#cic_org_relationship`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_merge`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_lists`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_members`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_clean_choice`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan`
- Assumes:
  - `$look` is from cic_imp_lookups in the same request.

## `cic_imp_plan_contact`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_plan_contact` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Works out what one row of a Contacts file would do, keeping the values a connected account owns.

- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_email_key`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_by_id`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_locked`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_clean`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_choice`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_flag`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_own`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_find`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_list`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_merge`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_lists`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_past`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_org_name`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_validate`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan`
- Assumes:
  - `$look` is from cic_imp_lookups in the same request, for a Contacts file.
  - A name cell is compared with the record's own Organization and past Organizations before it is looked up, so a shared name keeps the record's own.
  - Tags are compared as WordPress stores a term name (sanitize_term_field), so an unchanged file matches whatever that cleaning does in the WordPress version running.

Known quirks:

- **question, open** (`import-tag-typed-amp-split-at-semicolon`, found WordPress 7.2 end-to-end failures): A tags cell that holds a typed `&amp;` is split at its semicolon, so `R &amp; D` becomes two tags, `R &` and `D`.

  Tags are separated by semicolons or commas, and the split doesn't know about entities. A tag typed as `R & D` is one tag, as expected; only the literal text `&amp;` is split. Re-importing the same file or its export still changes nothing. Recognising `&amp;` (or decoding entities before splitting) would keep it one tag.

  Evidence: careers-industry-core/inc/relationships/import.php, `cic_imp_plan_contact` (`cic_imp_list( $in['tags'] ?? '', true )`); careers-industry-core/inc/relationships/csv.php, `cic_imp_list` (`preg_split( '/[;,]/', … )`). Spec 44 imports `E2E Imp x<y; E2E Imp R &amp; D` and gets three tags.

## `cic_imp_plan_tp`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_plan_tp`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_plan_tp` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Works out what one row of a touchpoints file would do. A touchpoint is only ever added; one already on the site is skipped.

- Calls:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_by_id`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_choice`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_clean`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_date`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_row`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_find`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_email_key`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_tp_key`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_org_name`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_merge`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan`
- Reads:
  - post `ci_touchpoint`: the matched touchpoint's own Organization and Contact, through cic_tp_row
- Assumes:
  - `$look` is from cic_imp_lookups in the same request, for a touchpoints file, so it holds the Contacts and touchpoints.

## `cic_imp_plan_task`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_plan_task` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Works out what one row of a staff tasks file would do: add a task, change who does it, its status, repeat or notes, or skip it.

- Calls:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_by_id`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_repeat_parse`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_choice`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_date`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_clean`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_task_key`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_find`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_email_key`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_repeat_cell`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_merge`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan`
- Reads:
  - post-meta `cic_task_event`: and cic_task_org, cic_task_contact, cic_task_owner: the matched task's own, kept when a cell names it
  - post-meta `cic_task_tpl`: a plan step's Event can't change: a change is the problem "This step belongs to a plan, so it stays with its Event or Expo."
- Assumes:
  - `$look` is from cic_imp_lookups in the same request, for a staff tasks file, so it holds the Events, staff and tasks.

## `cic_imp_plan_step`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_plan_step`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_plan_step` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Works out what one row of a plan template steps file would do: which step it is, or that it adds one, and what it would change.

- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_clean_title`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_step_find`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_clean_steps`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_clean_links`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_offset_cell`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_choice`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_link_cell`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_merge`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan`
- Assumes:
  - `$look` is from cic_imp_lookups in the same request, for a steps file, so it holds the staff and the templates; cic_imp_plan adds `tpls.adds`, the steps earlier rows add to each template, for the 100-step limit.
  - `$claimed` is cic_imp_plan's claims of the rows before this one.

## `cic_imp_counts`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_counts`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_counts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Counts a plan's rows by what happens to them: added, updated, skipped, with problems.

- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_apply`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan`
- Facts: checked, nothing to record.

## `cic_imp_plan`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_plan`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_plan` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Works out what importing a file would do, row by row, without writing anything: the preview.

- Runs when:
  - test `tests/e2e/specs/44-relationships-import.spec.js`: through the preview and import routes
- Calls:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_bad_kind`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_bad_file`
  - `careers-industry-core/inc/relationships/csv.php#cic_csv_parse`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_header`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_noun`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_org`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_tp`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_counts`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_step`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_apply`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import_preview`
- Sends:
  - response `400 cic_invalid`: an unknown kind (`fields.kind`), or a file too big, unreadable or missing a required column (`fields.csv`)
- Assumes:
  - The caller has checked the person has Manage relationships.

## `cic_imp_error_text`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_error_text`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_error_text` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Turns a writer's refusal into one line for the row's problems.

- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_apply`
- Facts: checked, nothing to record.

## `cic_imp_set_past`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_set_past`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_set_past` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Stores a Contact's past Organizations as an import file lists them.

- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write`
- Writes:
  - post-meta `cic_contact_past_orgs`: Organization IDs, in the order planned; an empty list when there are none

## `cic_imp_made`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_made`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_made` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Marks a writer's refusal with the ID of the Organization the row had already made.

- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write_task`
- Assumes:
  - `$id` is the Organization the same row just made with cic_org_create.

## `cic_imp_write`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_write`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_write` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Writes one planned row to the site through the same code the Relationships page uses, only the columns that change.

- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_create`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_made`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_set_past`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_about`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_add`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write_task`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write_step`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_apply`
- Writes:
  - post `ci_org`: through cic_org_create and cic_rel_org_save
  - post `ci_contact`: through cic_rel_contact_save, with all five address parts when any changes
  - post `ci_touchpoint`: through cic_tp_add
  - post `ci_task`: through cic_imp_write_task
  - post `ci_plan_tpl`: through cic_imp_write_step and cic_plan_save
- Assumes:
  - `$row` and `$in` come from the same cic_imp_plan, and the row is added or updated.

## `cic_imp_write_task`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_write_task`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_write_task` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Writes one planned staff task row through the task writers, and never makes the next task of a repeating one.

- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_add`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_made`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write`
- Writes:
  - post `ci_task`: through cic_task_add and cic_task_update, always with `$spawn` false: an import never makes the next task of a repeating one
- Assumes:
  - `$row` and `$in` come from the same cic_imp_plan of a staff tasks file, and the row is added or updated.
  - `$by` has Manage relationships: a new task with no `assigned_to` is theirs.

## `cic_imp_write_step`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_write_step`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_write_step` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Writes one planned plan template step row: adds the step at the end of its template, making the template when it is new, or changes the step's changed fields.

- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_template`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_templates`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write`
- Writes:
  - post `ci_plan_tpl`: through cic_plan_save only, with the template's whole list of steps, each keeping its key; a new template is authored by `$by`
  - post-meta `cic_tpl_steps`: through cic_plan_save
- Assumes:
  - `$row` and `$in` come from the same cic_imp_plan of a steps file, and the row is added or updated.
  - `$by` has Manage relationships.

## `cic_imp_batch`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_batch`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_batch` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Runs an import's writes as one batch: more time and memory, and the work every record would repeat done once at the end.

- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_apply`
- Reads:
  - global `$wp_filter`: the cic_snapshots_stale listeners, taken out and put back
- Sends:
  - event `cic_snapshots_stale`: once, after the writes, with every view a write asked for; its listeners are held aside while they run
- Assumes:
  - Nothing in `$writes` needs a page snapshot to be marked stale before it ends: they are marked once, after.

## `cic_imp_apply`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_apply`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_apply` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

The import itself: plans the file again, refuses if it differs from the preview, writes the rows and logs it.

- Calls:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_batch`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_error_text`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_counts`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import`
- Sends:
  - response `409 cic_rel_import_changed`: "Something changed since the preview. Check the new preview, then import." when the token differs; nothing written
  - log `rel_import`: subject 0; detail "{Kind label}, {name}: {a} added, {u} updated, {s} skipped, {p} with problems", plus ", overwriting"; actor `$by`
- Assumes:
  - The caller has checked the person has Manage relationships.
