# careers-industry-core/inc/relationships/touchpoints.php

Touchpoints and notes, staff's private record of what happened with an Organization or a Contact. The two post types, the fixed list of kinds, the rules that clean them and say what each is about, the functions that add, list and delete them, the Erasure of a Contact's ones, and what goes when staff delete a Contact for good.

A Touchpoint is one thing that happened with an Organization or a Contact: an email, a call, a studio visit. A note is free text staff write about either. Both are staff-only. Neither is ever on a public page, in a feed, in search, in a REST answer, in an email or in a privacy export.

Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

Documented: 24. With facts: 24.

## `cic_tp_register`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_register`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_register` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

Registers the post types `ci_touchpoint` and `ci_rel_note`, both private, with no screens, and both only for people with the Contacts capability.

- Runs when:
  - hook `init`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Every capability of both post types, `read` included, maps to `cic_manage_relationships`, which only `cic_contact_grant_cap` grants.
  - Not public, not queryable, not in search, REST, menus or sitemaps, no rewrite or query variable, and no screens (`show_ui` false).
  - `delete_with_user` false and `can_export` false: deleting a staff account keeps them, and Tools › Export leaves them out.

## `cic_tp_text`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_text`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_text` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

Keeps staff's text as they wrote it: it only drops broken characters, evens out line endings, trims and cuts to a length.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: touchpoints and notes" checks
- Called by:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_clean`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_clean_steps`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_clean_title`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_clean`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_clean_checklist`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_clean_links`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_clean`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_clean`
- Assumes:
  - Every place that shows the text escapes it: nothing but invalid UTF-8 is taken out.

## `cic_tp_clean`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_clean`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

Cleans a touchpoint's date, kind and summary, and gives back each refusal under the name of its field.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the helper route `relp-seed`
  - test `dev/checks.php`: lifted and run by the "Relationships: touchpoints and notes" checks
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_text`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_tp`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tp_add`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_add`
- Assumes:
  - `$today` is today's date as `Y-m-d` in the site's time zone.

## `cic_note_clean`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_note_clean`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_note_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

Cleans a note's text and refuses an empty one.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: touchpoints and notes" checks
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_text`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_save`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_add`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_update`

## `cic_tp_about`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_about`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_about` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

Works out what a touchpoint or note is about: an Organization, a Contact or both. It refuses a record that isn't there, and fills in a Contact's Organization for a touchpoint.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the helper route `relp-seed`, with `$fill` true for touchpoints and false for notes
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_about`
- Reads:
  - post `ci_org`
  - post `ci_contact`

## `cic_tp_insert`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_insert`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_insert` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

Saves a touchpoint or note post, new or changed, with its text exactly as cleaned.

- Called by:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_add`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_save`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_add`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_spawn`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_add`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_update`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_add`
- Assumes:
  - The content is staff's text as `cic_tp_text` keeps it, escaped wherever it is shown.

## `cic_tp_add`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_add`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

Logs a touchpoint: saves it as a published post with its day, kind and what it is about.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the helper route `relp-seed`
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_clean`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_insert`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write`
  - `careers-industry-core/inc/relationships/people.php#cic_people_log_tp`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tp_add`
- Writes:
  - post `ci_touchpoint`: published, the summary as content, `$by` as author
  - post-meta `cic_tp_date`
  - post-meta `cic_tp_kind`
  - post-meta `cic_tp_org`: only when there is one
  - post-meta `cic_tp_contact`: only when there is one
- Assumes:
  - `$about` comes from `cic_tp_about`, which checked that each ID is a live Organization or Contact.

## `cic_note_add`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_note_add`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_note_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

Adds a note: saves it as a published post with what it is about.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the helper route `relp-seed`
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_clean`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_insert`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_add`
- Writes:
  - post `ci_rel_note`: published, the text as content, `$by` as author
  - post-meta `cic_note_org`: only when there is one
  - post-meta `cic_note_contact`: only when there is one
- Assumes:
  - `$about` comes from `cic_tp_about` with `$fill` false.

## `cic_note_update`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_note_update`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_note_update` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

Changes a note's text. What it is about and who wrote it stay the same.

- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_clean`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_insert`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_save`
- Writes:
  - post `ci_rel_note`: the content only; WordPress sets the modified time
- Assumes:
  - The caller has checked the person may manage relationships.

## `cic_tp_by`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_by`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_by` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

The name of the staff member who wrote a touchpoint or note, or "A former staff member" when their account is gone.

- Called by:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_row`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_row`
- Reads:
  - other `the author's account (display name)`

## `cic_tp_name`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_name`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_name` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

An Organization's or Contact's name for a row, or "a deleted Organization" or "a deleted Contact" when the post is gone.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tp_add`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_row`

## `cic_tp_row`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_row`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

A touchpoint as a list shows it: its day, kind, summary, what it's about with their names, and who logged it.

- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_name`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_by`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_tp`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_list`
- Reads:
  - post-meta `cic_tp_date`
  - post-meta `cic_tp_kind`
  - post-meta `cic_tp_org`
  - post-meta `cic_tp_contact`

## `cic_note_row`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_note_row`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_note_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

A note as a list shows it: its text, the day it was written, whether it was edited, what it's about, and who wrote it.

- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_by`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_save`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_list`
- Reads:
  - post-meta `cic_note_org`
  - post-meta `cic_note_contact`

## `cic_tp_posts`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_posts`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_posts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

The published touchpoints or notes about one Organization or Contact.

- Called by:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_list`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_list`
- Reads:
  - post `ci_touchpoint`: or `ci_rel_note`, published only

## `cic_tp_list`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_list`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_list` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

An Organization's or Contact's touchpoints as rows, newest first.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the helper route `relp-list`
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_posts`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_row`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`

## `cic_note_list`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_note_list`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_note_list` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

An Organization's or Contact's notes as rows, newest first.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the helper route `relp-list`
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_posts`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_row`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`

## `cic_tp_last_dates`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_last_dates`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_last_dates` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

The day of each Organization's and Contact's latest touchpoint, from one database query.

- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`
- Reads:
  - table `postmeta`: `cic_tp_org`, `cic_tp_contact` and `cic_tp_date`, in one query
  - table `posts`: published `ci_touchpoint` posts

## `cic_tp_subject`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_subject`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_subject` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

Which record a deleted touchpoint or note is logged against: its Organization, or else its Contact.

- Called by:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_delete`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_delete`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_delete`
- Reads:
  - post-meta `cic_tp_org`: or `cic_note_org`
  - post-meta `cic_tp_contact`: or `cic_note_contact`

## `cic_tp_delete`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_delete`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

Deletes a touchpoint for good, then writes `touchpoint_deleted` in the activity log. When WordPress couldn't delete it, it logs nothing and hands back an error.

- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_subject`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_not_deleted`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tp_delete`
- Writes:
  - post `ci_touchpoint`: deleted for good
- Sends:
  - log `touchpoint_deleted`: subject the Organization or else the Contact; detail "{Kind}, {Y-m-d}"; actor `$by`; written only after the delete succeeded
- Assumes:
  - The caller has checked the person may manage relationships and has confirmed the delete.
  - `wp_delete_post` hands back a falsy value when it didn’t delete, and then nothing is logged.

## `cic_note_delete`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_note_delete`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_note_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

Deletes a note for good, then writes `note_deleted` in the activity log. When WordPress couldn't delete it, it logs nothing and hands back an error.

- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_subject`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_not_deleted`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_delete`
- Writes:
  - post `ci_rel_note`: deleted for good
- Sends:
  - log `note_deleted`: subject the Organization or else the Contact; no detail; actor `$by`; written only after the delete succeeded
- Assumes:
  - The caller has checked the person may manage relationships and has confirmed the delete.
  - `wp_delete_post` hands back a falsy value when it didn’t delete, and then nothing is logged.

## `cic_tp_not_deleted`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_not_deleted`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_not_deleted` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

The error a touchpoint or note delete hands back when WordPress didn't delete it: a 500 that tells staff to reload.

- Runs when:
  - test `dev/checks.php`: lifted and run by the touchpoints checks
- Called by:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_delete`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_delete`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_delete`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_delete`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_delete`
- Sends:
  - response `500 cic_rel_not_deleted`: “That couldn’t be deleted. Reload the page and try again.”

## `cic_tp_ids_for_contact`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_ids_for_contact`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_ids_for_contact` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

The IDs of every touchpoint and note about a Contact; or, with `$alone`, only those about no Organization.

- Called by:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_contact_deleting`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_erase_for_contact`
- Reads:
  - post-meta `cic_tp_contact`
  - post-meta `cic_note_contact`
  - post-meta `cic_tp_org`: with $alone
  - post-meta `cic_note_org`: with $alone
- Assumes:
  - An Organization ID of 0 or empty meta means the post is about no Organization.

## `cic_tp_erase_for_contact`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_erase_for_contact`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_erase_for_contact` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

Deletes for good every touchpoint and note about a Contact, during a privacy Erasure, without logging each one.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: through the `relp-erase` route
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_ids_for_contact`
- Called by:
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Writes:
  - post `ci_touchpoint`: deleted for good, any status
  - post `ci_rel_note`: deleted for good, any status
- Assumes:
  - It runs inside an Erasure, whose `contact_erased` log line stands for these deletes.

## `cic_tp_contact_deleting`

- Id: `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_contact_deleting`
- Page: `/codebase/careers-industry-core/inc/relationships/touchpoints/#fn-cic_tp_contact_deleting` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/touchpoints.mdx`)

When staff delete a Contact for good, deletes the touchpoints and notes about that Contact alone, which nothing could find once it is gone.

- Runs when:
  - hook `before_delete_post`
  - test `tests/e2e/specs/43-relationships-page.spec.js`: through the `relp-force-delete` route
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_ids_for_contact`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['cic_contact_erasing']`: set by the cic-contacts eraser; then it does nothing
- Writes:
  - post `ci_touchpoint`: deleted for good, only those about the Contact and no Organization
  - post `ci_rel_note`: deleted for good, only those about the Contact and no Organization
- Assumes:
  - It runs only when a Contact is deleted for good: trashing doesn't fire before_delete_post, and cic_contact_keep_trash stops cron's emptying of the Trash first.
  - The Contact's contact_deleted log line, from cic_contact_deleting, stands for these deletes.
