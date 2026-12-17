# careers-industry-core/inc/relationships/contacts.php

Contacts, staff's private record of a person. The post type and its Tags, the one grant of their capability, the rules that clean a Contact's fields, the functions that read and write them, and the log line when one is deleted.

A Contact is staff's record of a person the program has a relationship with: an alumnus, a recruiter, an advisory board member. It is staff-only. It is never on a public page, in a feed, in search, in the site's data for the theme, in a REST answer or in an email.

Page: `/codebase/careers-industry-core/inc/relationships/contacts/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts.mdx`)

Documented: 14. With facts: 14.

## `cic_contact_register`

- Id: `careers-industry-core/inc/relationships/contacts.php#cic_contact_register`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts/#fn-cic_contact_register` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts.mdx`)

Registers the post type `ci_contact` and its taxonomy `ci_contact_tag`, both private, and both only for people with the Contacts capability.

- Runs when:
  - hook `init`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Every capability of the post type and the taxonomy, `read` included, maps to `cic_manage_relationships`, which only `cic_contact_grant_cap` grants.
  - Not public, not queryable, not in search, REST, menus or sitemaps, and no rewrite or query variable: WordPress gives a Contact no public address.
  - `can_export` false: Tools › Export leaves Contacts out.
  - `show_in_menu` false: no menu item of its own; the Contacts list in the menu is Partners › Contacts (admin-menu.php).

## `cic_contact_grant_cap`

- Id: `careers-industry-core/inc/relationships/contacts.php#cic_contact_grant_cap`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts/#fn-cic_contact_grant_cap` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts.mdx`)

The only grant of the Contacts capability, `cic_manage_relationships`: a person has it exactly when `cic_rel_can` says they have Manage relationships.

- Runs when:
  - filter `user_has_cap`: with all four arguments
  - test `dev/checks.php`: lifted and run by the "Relationships: Contacts" checks
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - It acts only when `cic_manage_relationships` is being checked, so `cic_rel_can`'s own `manage_options` check doesn't loop back into it.
  - It sets the capability to `cic_rel_can`'s answer even when a role holds it, so nothing else grants it.

## `cic_contact_email_key`

- Id: `careers-industry-core/inc/relationships/contacts.php#cic_contact_email_key`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts/#fn-cic_contact_email_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts.mdx`)

An email as Contacts store and match it: lowercased and trimmed, or `''` when it isn't an email.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: Contacts" checks
- Called by:
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_contact`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_by_email`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_clean`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_tp`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_task_key`

## `cic_contact_year_ok`

- Id: `careers-industry-core/inc/relationships/contacts.php#cic_contact_year_ok`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts/#fn-cic_contact_year_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts.mdx`)

Checks a class year: `''` when it is allowed, otherwise the refusal staff see.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: Contacts" checks
- Called by:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_clean`
- Assumes:
  - The caller passes the current year as `$now`; 1950 to `$now` is the window alumni accounts use.

## `cic_contact_past`

- Id: `careers-industry-core/inc/relationships/contacts.php#cic_contact_past`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts/#fn-cic_contact_past` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts.mdx`)

The past Organizations rule: works out a Contact's list of past Organizations when its current one changes.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: Contacts" checks
- Called by:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
- Assumes:
  - An unchanged Organization hands the list back as it is, even if it holds the current one.

## `cic_contact_clean`

- Id: `careers-industry-core/inc/relationships/contacts.php#cic_contact_clean`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts/#fn-cic_contact_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts.mdx`)

Cleans a Contact's fields as staff typed them, and lists the refusals. It checks shape only.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the helper route `contact-make`
  - test `dev/checks.php`: lifted and run by the "Relationships: Contacts" checks
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_email_key`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_year_ok`
- Called by:
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_box_save`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
- Assumes:
  - Shape only: the student-email, duplicate-email and Organization checks are `cic_contact_validate`'s.
  - A refused field is left out of `$fields`; the caller refuses the whole save when `$errors` isn't empty.

## `cic_contact_is_student_user`

- Id: `careers-industry-core/inc/relationships/contacts.php#cic_contact_is_student_user`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts/#fn-cic_contact_is_student_user` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts.mdx`)

Says whether an account is a current student's: a Student, or a pending account that asked to be one.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_can_connect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_account`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_validate`
  - `careers-industry-core/inc/relationships/people.php#cic_people_resolve`
- Reads:
  - user-meta `cic_req_role`: for a pending account

## `cic_contact_by_email`

- Id: `careers-industry-core/inc/relationships/contacts.php#cic_contact_by_email`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts/#fn-cic_contact_by_email` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts.mdx`)

Finds the Contact with an email, so no two Contacts share one.

- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_email_key`
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_account`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_validate`
  - `careers-industry-core/inc/relationships/people.php#cic_people_resolve`
- Reads:
  - post `ci_contact`: any status but `trash` (unless `$trashed`) and `auto-draft`
  - post-meta `cic_contact_email`

## `cic_contact_for_user`

- Id: `careers-industry-core/inc/relationships/contacts.php#cic_contact_for_user`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts/#fn-cic_contact_for_user` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts.mdx`)

Finds the Contact connected to an account.

- Runs when:
  - call `careers-industry-core/inc/relationships/connect.php`: syncing on a role, profile or user meta change
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_account_links`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_meta_changed`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_profile_updated`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_role_set`
  - `careers-industry-core/inc/relationships/people.php#cic_people_resolve`
- Reads:
  - post `ci_contact`: any status but `trash` and `auto-draft`
  - post-meta `cic_contact_user`

## `cic_contact_get`

- Id: `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts/#fn-cic_contact_get` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts.mdx`)

Reads everything stored about a Contact, in one place.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the helper route `contact`
- Called by:
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_add_maybe`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_can_connect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_drop_maybe`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_invite_post`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_contact`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_not_post`
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_account_box`
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_box`
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_boxes`
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_column`
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_invite_form`
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_kept_box`
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_maybe_list`
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_told_notice`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_contact_cell`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
  - `careers-industry-core/inc/relationships/people.php#cic_people_after`
  - `careers-industry-core/inc/relationships/people.php#cic_people_answer`
  - `careers-industry-core/inc/relationships/people.php#cic_people_fill`
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_about`
- Reads:
  - post `ci_contact`
  - post-meta `cic_contact_email`
  - post-meta `cic_contact_phone`
  - post-meta `cic_contact_linkedin`
  - post-meta `cic_contact_title`
  - post-meta `cic_contact_org`
  - post-meta `cic_contact_past_orgs`
  - post-meta `cic_contact_class_year`
  - post-meta `cic_contact_degree`
  - post-meta `cic_contact_address`
  - post-meta `cic_contact_user`
  - post-meta `cic_contact_connected`
  - post-meta `cic_contact_kept`
  - post-meta `cic_contact_maybe`
  - post-meta `cic_contact_not`
  - post-meta `cic_contact_invite`
  - other `ci_contact_tag`: the Tags' names

## `cic_contact_save_fields`

- Id: `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts/#fn-cic_contact_save_fields` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts.mdx`)

Writes a Contact's cleaned fields to its post meta. A changed Organization moves the old one to the past Organizations. It never deletes the Contact.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the helper route `contact-make`
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_past`
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_copy`
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_box_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
- Reads:
  - post-meta `cic_contact_org`
  - post-meta `cic_contact_past_orgs`
- Writes:
  - post-meta `cic_contact_email`
  - post-meta `cic_contact_phone`
  - post-meta `cic_contact_linkedin`
  - post-meta `cic_contact_title`
  - post-meta `cic_contact_class_year`
  - post-meta `cic_contact_degree`
  - post-meta `cic_contact_org`: deleted for none
  - post-meta `cic_contact_past_orgs`: only when the Organization changes
  - post-meta `cic_contact_address`: deleted when every part is empty
- Assumes:
  - `$fields` came from `cic_contact_clean` (and passed `cic_contact_validate`).
  - It deletes a meta key only when its new value is empty, and never the post.

## `cic_contact_validate`

- Id: `careers-industry-core/inc/relationships/contacts.php#cic_contact_validate`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts/#fn-cic_contact_validate` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts.mdx`)

The checks on a Contact's fields that need the database: a student account's email, another Contact's email, and an Organization that isn't one or is newly chosen from the Trash.

- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_is_student_user`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_by_email`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_box_save`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
- Reads:
  - table `wp_users`: the account with that email
  - post `ci_org`: the Organization given
  - post-meta `cic_contact_org`: the stored Organization, accepted even in the trash
- Assumes:
  - The email is already cleaned (lowercase and trimmed).
  - An Organization in the trash is refused unless it is the one already stored.

## `cic_contact_deleting`

- Id: `careers-industry-core/inc/relationships/contacts.php#cic_contact_deleting`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts/#fn-cic_contact_deleting` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts.mdx`)

Writes a line in the activity log when a Contact is deleted for good: `contact_deleted` with its name, or `contact_erased` when a privacy Erasure is deleting it.

- Runs when:
  - hook `before_delete_post`
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `cic_contact_erasing`: set by the Erasure (a later part of the module)
- Writes:
  - option `cic_contact_told`: the Contact's ID taken out, not autoloaded
- Sends:
  - log `contact_deleted`: subject the Contact's post ID, detail its name
  - log `contact_erased`: subject the Contact's post ID, no detail, during an Erasure
- Assumes:
  - An `auto-draft` is skipped: WordPress clears those away by itself.

## `cic_contact_keep_trash`

- Id: `careers-industry-core/inc/relationships/contacts.php#cic_contact_keep_trash`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts/#fn-cic_contact_keep_trash` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts.mdx`)

Keeps trashed Contacts until staff delete them for good: WordPress's daily emptying of the Trash is refused for a Contact.

- Runs when:
  - filter `pre_delete_post`: with both arguments
  - test `dev/checks.php`: lifted and run by the "Relationships: Contacts" checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Only cron empties the Trash on its own (`wp_scheduled_delete`); a staff delete is not a cron run, so it goes ahead.
  - Trashed Contacts stay until staff delete them for good.
