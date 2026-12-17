# careers-industry-core/inc/relationships/rest.php

The ci/v1/rel/ routes the Relationships app reads and writes. Who may use them, the lists and panels they answer with, the edits, touchpoints and notes they save through the same cleaners and writers as the edit screens, the Staff task and Plan template routes, the CSV export, import preview and import, the saved jobs report, and the knowledge pages.

The Relationships app (the Organizations list and its tabs) is drawn in JavaScript. It doesn't get its data from the page itself: it asks the site for it, a piece at a time, and sends each change back the same way. This file holds the addresses it asks, called routes, and the functions that answer them.

Page: `/codebase/careers-industry-core/inc/relationships/rest/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Documented: 59. With facts: 59.

## `cic_rel_rest_can`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_can`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_can` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Decides whether the person asking may use a Relationships route: signed out is a 401, signed in without Manage relationships a 403.

- Runs when:
  - rest `POST /ci/v1/rel/contacts`: and every other ci/v1/rel/ route but GET rel/index and GET rel/org/{id}, as its permission_callback
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `401 rest_forbidden "Sign in first."`: signed out, or no X-WP-Nonce
  - response `403 cic_rel_forbidden "You need Manage relationships for this."`

## `cic_rel_rest_read`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_read`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_read` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Decides whether the person asking may read the lists or an Organization's panel: signed out is a 401, signed in without being an Administrator a 403.

- Runs when:
  - rest `GET /ci/v1/rel/index`: as its permission_callback
  - rest `GET /ci/v1/rel/org/(?P<id>\d+)`: as its permission_callback
  - rest `POST /ci/v1/rel/bulk`: as its permission_callback (bulk.php)
  - rest `POST /ci/v1/rel/untrash`: as its permission_callback (bulk.php)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `401 rest_forbidden "Sign in first."`: signed out, or no X-WP-Nonce
  - response `403 cic_rel_forbidden "You need to be an Administrator for this."`: signed in without manage_options

## `cic_rel_listed`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_listed`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_listed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Says how an Organization shows on the site: `'listed'` when it is Listed, `'asked'` when it asked to be listed, otherwise `''`.

- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
- Reads:
  - post-meta `cic_org_listed`
  - post-meta `cic_org_list_req`

## `cic_rel_private`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_private` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Turns an answer, or an error, into the route's response, and tells every browser and cache not to keep it.

- Called by:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_route`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_untrash_route`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_contact`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_contact_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_contact_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_export`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import_preview`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_index`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_delete`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_list`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_update`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_delete`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_org`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_org_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people_act`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_plan_start`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_saved`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_saved_export`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_saved_prospect`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_delete`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_feed`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tasks`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_apply`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_delete`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_templates`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tp_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tp_delete`
- Sends:
  - header `Cache-Control: no-store, private`: on answers and errors alike

## `cic_rel_missing`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_missing` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

The error for a record that isn't there any more: 404, "That record isn’t there any more."

- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write_step`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_delete`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_links_ok`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`
  - `careers-industry-core/inc/relationships/people.php#cic_people_create`
  - `careers-industry-core/inc/relationships/people.php#cic_people_later`
  - `careers-industry-core/inc/relationships/people.php#cic_people_link`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_delete`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_gone`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_save`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_about`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_deleted`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_contact`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_org`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_about_ok`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_delete`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
- Sends:
  - response `404 cic_rel_missing "That record isn’t there any more."`

## `cic_rel_find`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_find`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_find` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Makes one lowercase line of words to search, from a list of parts.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: the staff routes" checks
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`

## `cic_rel_is`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_is` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Says whether an ID is a record of the given post type that the page shows: not in the Trash and not an unsaved draft.

- Called by:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_route`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_by_id`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_event_name`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_links_ok`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
  - `careers-industry-core/inc/relationships/people.php#cic_people_held_rows`
  - `careers-industry-core/inc/relationships/people.php#cic_people_link`
  - `careers-industry-core/inc/relationships/people.php#cic_people_org_tp`
  - `careers-industry-core/inc/relationships/people.php#cic_people_values`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_template`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_upcoming`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_about`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_about_ok`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
- Reads:
  - post `ci_org`: or ci_contact: its type and status

## `cic_rel_contact_stati`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_stati`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_contact_stati` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

The post statuses of the Contacts the page lists: every one but the Trash and unsaved drafts.

- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_ids`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
- Facts: checked, nothing to record.

## `cic_rel_day`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_day`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_day` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

A moment as a day, `Y-m-d`, in the site's time zone; empty for none.

- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_panel`
- Assumes:
  - The day is in the site's time zone (wp_date).

## `cic_rel_index_data`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_index_data` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Builds the app's two lists, every Organization and, with `$full`, every Contact, each with the line search matches against; with `$full` also each record's latest touchpoint and open tasks, every tag and class year, and how many people are held to link.

- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_last_dates`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_open_counts`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_name`
  - `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
  - `careers-industry-core/inc/relationships/relationship.php#cic_org_relationship`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_stati`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_find`
  - `careers-industry-core/inc/accounts/admin.php#cic_count_by_org`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_listed`
  - `careers-industry-core/inc/relationships/people.php#cic_people_held_count`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_index`
- Reads:
  - user-meta `cic_org`: every account with one, from one get_users
  - user-meta `cic_title`
  - post `ci_contact`: every one outside the Trash
  - post-meta `cic_contact_*`
  - post-meta `cic_contact_maybe`: for confirm, on a Contact with no account
  - post `ci_org`: through cic_orgs_all, Prospects and drafts included
  - post-meta `cic_org_site`
  - post-meta `cic_org_loc`
  - post-meta `cic_org_level`
- Assumes:
  - Tags come from get_the_terms, which reads the term cache get_posts filled, so there is no query per Contact.
  - WordPress stores an `&` in a tag's name and in a display name as `&amp;`, and the page escapes what it shows, so both go out decoded (`wp_specialchars_decode`).

## `cic_rel_org_panel`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_org_panel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Builds an Organization's panel, its page in the admin: its details, how it shows on the site, its Members (each linking to their account page), its jobs and proposals and its Expo Table Registrations; with `$full`, also its Relationship, Contacts, touchpoints, notes, tasks, saved jobs and knowledge pages.

- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_stati`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_members`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_locked`
  - `careers-industry-core/inc/relationships/relationship.php#cic_org_relationship`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_list`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_list`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_list`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_for_org`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_for`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_listed`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_events`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/accounts/admin.php#cic_count_by_org`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_from_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_org`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_org_save`
- Reads:
  - post-meta `cic_contact_org`: to find its Contacts
  - post-meta `cic_org_level`
  - post-meta `cic_org_loc`
  - post-meta `cic_org_site`
  - user-meta `cic_title`
- Assumes:
  - WordPress stores an `&` in a display name as `&amp;`, and the panel escapes what it shows, so each Member's name goes out decoded (`wp_specialchars_decode`).

## `cic_rel_org_events`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_org_events`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_org_events` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Lists an Organization's Table Registrations at the Illinois Design Expo, newest Expo first, each with the Expo's title and date, the registration's status and the Expo's screen in the admin.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_reg_status_label`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
- Reads:
  - table `wp_cic_expo_regs`: expo_id and status of every row for the Organization, newest Expo first
- Assumes:
  - The Expo module may not be loaded: with no cic_expo_tables the list is empty.

## `cic_rel_contact_panel`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_panel`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_contact_panel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Builds a Contact's panel: its fields, what its account locks, the values kept when it connected, its touchpoints, notes and tasks.

- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_day`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_locked`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_name`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_list`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_list`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_list`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_from_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_contact`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_contact_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_contact_save`
- Reads:
  - post-meta `cic_contact_*`: through cic_contact_get, the kept values and the connection included
- Assumes:
  - `account` is null when the connected account no longer exists; `locked` then lists every account field (cic_contact_locked).
  - WordPress stores an `&` in a tag's name and in a display name as `&amp;`, and the panel escapes what it shows, so the tags and the account's name go out decoded (`wp_specialchars_decode`).

## `cic_rel_org_save`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_org_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Saves an Organization's name, Relationship, website, location and email domains from its panel, each only when it was sent, and nothing at all when any is refused.

- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_members`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_clean_choice`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_set`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_clean_details`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_save_details`
  - `careers-industry-core/inc/accounts/orgs.php#cic_clean_domains`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_org_save`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_add_prospect`
- Reads:
  - request `name, relationship, site, loc, domains`: each only when sent
- Writes:
  - post `ci_org`: the title, when the name changed
  - post-meta `cic_relationship`: through cic_rel_set
  - post-meta `cic_org_site`: through cic_org_save_details
  - post-meta `cic_org_loc`: through cic_org_save_details
  - post-meta `cic_domains`
- Sends:
  - response `400 cic_invalid "Not saved. Check the fields marked below."`: with data.fields keyed by the body's names
- Assumes:
  - Never writes the Partnership level, Listed, In the Strip or the type: those stay on the edit screen.
  - Every refusal is found before anything is written, so a refused request saves nothing.

## `cic_rel_contact_field`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_field`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_contact_field` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Says which field a Contact refusal is about, from the label it starts with.

- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
- Facts: checked, nothing to record.

## `cic_rel_contact_save`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_contact_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Saves a Contact edited from a panel, or makes a new one, in the Contact box's order, so a connected Contact's account fields stay the account's.

- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_field`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_locked`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_clean`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_validate`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write`
  - `careers-industry-core/inc/relationships/people.php#cic_people_create_contact`
  - `careers-industry-core/inc/relationships/people.php#cic_people_fill`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_contact_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_contact_save`
- Reads:
  - request `name and the fields in CIC_REL_CONTACT_KEYS`: each only when sent; tags comma-separated
- Writes:
  - post `ci_contact`: a new published one, or the title when the name changed and isn't locked
  - post-meta `cic_contact_*`: through cic_contact_save_fields
  - other `ci_contact_tag terms`: replaced when tags is sent
- Sends:
  - event `cic_contact_saved`: after every save, so matching runs
  - response `400 cic_invalid "Not saved. Check the fields marked below."`: with data.fields keyed by the body's names
- Assumes:
  - The order is cic_contact_box_save's: locked, clean, validate, refuse on any error, save the fields, tags, cic_contact_saved.

Known quirks:

- **bug, open** (`contact-tags-saved-by-name-slug-first`, found bulk actions phase 2, branch review (2026-12-17)): A Contact's Tags are saved by name, and WordPress finds a Tag by its slug first, so where two Tags share a slug ("A B" and "A & B", "Cafe" and "Café", "RD" and "R&D") saving can give the Contact the other one.

  `cic_rel_contact_save` passes the Tags' names to `wp_set_object_terms`, which looks each one up with `term_exists`: by `sanitize_title( $name )` first, and by name only when no slug matches. "A & B" and "A B" both give the slug `a-b`, so the first Tag made wins. Every save sends the Contact's whole Tag list, so a panel Save details, and a bulk Add tag or Remove tag (`cic_rel_bulk_contact`, which goes through the same function on purpose: Global constraint 1 of the bulk actions brief), can swap an untouched Tag for its slug-twin. The bulk route's exact-name check (`cic_rel_bulk_route`) only picks the Tag the person meant; the save can still write the other. Writing Tags by term ID (`wp_set_object_terms` with IDs, or `wp_add_object_terms` / `wp_remove_object_terms`) in both the panel and bulk, or refusing a new Tag whose slug another has, would avoid it. Found in bulk actions phase 2's branch review; left for the owner.

  Evidence: careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save (`wp_set_object_terms( $cid, $tags, 'ci_contact_tag' )` with names), careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact (`cic_rel_contact_save( $cid, [ 'tags' => … ], false )`).

## `cic_rel_from_panel`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_from_panel`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_from_panel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Picks the panel to answer with after a touchpoint or note is added: the one it was added from.

- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_panel`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tp_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_task_answer`
- Assumes:
  - $about comes from cic_rel_about, so a record that is gone was already a 404; the body's from_id isn't read.

## `cic_rel_body`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_body`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_body` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

The values a request sent, for the named fields only.

- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_contact_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_contact_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_update`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_org_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tp_add`
- Reads:
  - request `the named parameters`

## `cic_rel_rest_index`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_index`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_index` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `GET /ci/v1/rel/index` with the app's lists: the full ones with Manage relationships, the plain Organizations list without it.

- Runs when:
  - rest `GET /ci/v1/rel/index`
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 { orgs, contacts, tags, years, toLink }`

## `cic_rel_rest_org`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_org`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_org` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `GET /ci/v1/rel/org/{id}` with an Organization's panel, full with Manage relationships and plain without it, or a 404.

- Runs when:
  - rest `GET /ci/v1/rel/org/(?P<id>\d+)`
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 the Organization panel, or 404`

## `cic_rel_rest_org_save`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_org_save`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_org_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/org/{id}`: saves the edit and answers with the panel, or the refusal.

- Runs when:
  - rest `POST /ci/v1/rel/org/(?P<id>\d+)`
- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_body`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 the Organization panel, 400 or 404`

## `cic_rel_rest_contact`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_contact`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_contact` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `GET /ci/v1/rel/contact/{id}` with a Contact's panel, or a 404.

- Runs when:
  - rest `GET /ci/v1/rel/contact/(?P<id>\d+)`
- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 the Contact panel, or 404`

## `cic_rel_rest_contact_save`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_contact_save`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_contact_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/contact/{id}`: saves the edit and answers with the panel, or the refusal.

- Runs when:
  - rest `POST /ci/v1/rel/contact/(?P<id>\d+)`
- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_body`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 the Contact panel, 400 or 404`

## `cic_rel_rest_contact_add`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_contact_add`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_contact_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/contacts`: makes a Contact and answers with its ID and panel, status 201, or the refusal.

- Runs when:
  - rest `POST /ci/v1/rel/contacts`
- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_body`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `201 { id, panel }, or 400`

## `cic_rel_about`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_about`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_about` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Works out who a new touchpoint or note is about, from the `org` and `contact` the panel sent: a 404 when one of them is gone, a refusal when neither is named.

- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_about`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tp_add`
- Reads:
  - request `org and contact`: 0 when not sent
- Sends:
  - response `404 cic_rel_missing`: an org or contact sent that isn't a live record
  - response `400 "Choose an Organization or a Contact for this."`: neither named; the message is also under fields.org

## `cic_rel_rest_tp_add`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tp_add`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_tp_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/touchpoints`: logs a touchpoint as the signed-in staff member, with a follow-up task when one is asked for, and answers with the panel it was logged from, status 201, or the refusal.

- Runs when:
  - rest `POST /ci/v1/rel/touchpoints`
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_clean`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_about`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_add`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_name`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_clean`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_add`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_body`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_from_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `201 the panel it was logged from, 404 for a record sent that is gone, or 400`

## `cic_rel_deleted`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_deleted`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_deleted` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Turns what a touchpoint or note delete handed back into the route's answer: `{ deleted: true }`, the 404, or the delete's own 500.

- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_delete`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_delete`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_delete`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tp_delete`
- Assumes:
  - Only cic_rel_missing means the record isn’t there; any other error, such as cic_tp_not_deleted’s 500, is passed on with its own status.

## `cic_rel_rest_tp_delete`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tp_delete`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_tp_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `DELETE /ci/v1/rel/touchpoints/{id}`: deletes it for good and logs it.

- Runs when:
  - rest `DELETE /ci/v1/rel/touchpoints/(?P<id>\d+)`
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_delete`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_deleted`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 { deleted: true }, 404, or 500 when WordPress couldn’t delete it`

## `cic_rel_rest_note_add`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_add`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_note_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/notes`: adds a note as the signed-in staff member and answers with the panel it was added from, status 201, or the refusal.

- Runs when:
  - rest `POST /ci/v1/rel/notes`
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_clean`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_about`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_add`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_body`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_from_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `201 the panel it was added from, 404 for a record sent that is gone, or 400`

## `cic_rel_rest_note_save`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_save`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_note_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/notes/{id}`: changes a note's text and answers with the note's row.

- Runs when:
  - rest `POST /ci/v1/rel/notes/(?P<id>\d+)`
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_clean`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_update`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_row`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_body`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 { note }, 400 or 404`

## `cic_rel_rest_note_delete`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_delete`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_note_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `DELETE /ci/v1/rel/notes/{id}`: deletes it for good and logs it.

- Runs when:
  - rest `DELETE /ci/v1/rel/notes/(?P<id>\d+)`
- Calls:
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_note_delete`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_deleted`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 { deleted: true }, 404, or 500 when WordPress couldn’t delete it`

## `cic_rel_valid_who`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_valid_who`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_valid_who` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Says whether a `who` is one the task list takes: `me`, `all`, `none`, or a user ID as digits.

- Runs when:
  - rest `GET /ci/v1/rel/tasks`: as the validate_callback of who
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_routes`

## `cic_rel_task_answer`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_task_answer`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_task_answer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Picks what a task route answers: the panel of the record the staff member was on, or the task's own answer.

- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_from_panel`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_delete`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_save`
- Assumes:
  - The body's from_id is never read: the panel is the task's own Organization (or Contact for a from of contact), else the other.

## `cic_rel_rest_tasks`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tasks`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_tasks` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `GET /ci/v1/rel/tasks`: the open tasks, and those done in the last 30 days, of one person, of everyone, or of nobody who is staff any more, about one Event or Expo when asked.

- Runs when:
  - rest `GET /ci/v1/rel/tasks`
- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_list`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `who`
  - request `event`
  - request `expo`
- Sends:
  - response `200 { open, done }`

## `cic_rel_rest_task_feed`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_feed`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_task_feed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `GET` and `POST /ci/v1/rel/tasks/feed`: the signed-in staff member's private calendar link, and with `POST` a new one.

- Runs when:
  - rest `GET /ci/v1/rel/tasks/feed`
  - rest `POST /ci/v1/rel/tasks/feed`
- Calls:
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_token`
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_url`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - user-meta `cic_task_feed`: a new token, on POST only (and the first time on GET)
- Sends:
  - response `200 { url }, never cached`

## `cic_rel_rest_task_add`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_add`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_task_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/tasks`: adds a task as the signed-in staff member, assigned to them unless the body names an owner.

- Runs when:
  - rest `POST /ci/v1/rel/tasks`
- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_add`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_body`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_task_answer`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `201 the panel it was added from, else { task }; 404 for a record that is gone; or 400`

## `cic_rel_rest_task_save`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_save`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_task_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/tasks/{id}`: changes each field of a task the body has, finishes or reopens it, and answers with the panel or the task.

- Runs when:
  - rest `POST /ci/v1/rel/tasks/(?P<id>\d+)`
- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_body`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_task_answer`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 the panel, else { task, next }; 404; or 400`

## `cic_rel_rest_task_delete`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_task_delete`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_task_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `DELETE /ci/v1/rel/tasks/{id}`: deletes the task for good and logs it.

- Runs when:
  - rest `DELETE /ci/v1/rel/tasks/(?P<id>\d+)`
- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_delete`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_deleted`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_task_answer`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 the panel, else { deleted: true }; 404; or 500 when WordPress couldn’t delete it`

## `cic_rel_template_answer`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_template_answer`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_template_answer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

A Plan template as the routes answer it: its ID, name and steps, and `uses`, the number of upcoming Events and Expos with a plan from it.

- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_template`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_uses`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_templates`

## `cic_rel_rest_templates`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_templates`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_templates` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `GET /ci/v1/rel/templates`: every Plan template, by name.

- Runs when:
  - rest `GET /ci/v1/rel/templates`
- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_templates`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_template_answer`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 { templates }, by name`

## `cic_rel_rest_template_add`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_add`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_template_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/templates`: makes a Plan template as the signed-in staff member.

- Runs when:
  - rest `POST /ci/v1/rel/templates`
- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_body`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_template_answer`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `201 { template }; or 400 with the fields title and steps`

## `cic_rel_rest_template_save`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_save`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_template_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/templates/{id}`: changes a Plan template's name or steps, each only when sent.

- Runs when:
  - rest `POST /ci/v1/rel/templates/(?P<id>\d+)`
- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_body`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_template_answer`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 { template }; 404 for a template that is gone; or 400 with the fields title and steps`

## `cic_rel_rest_template_delete`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_delete`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_template_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `DELETE /ci/v1/rel/templates/{id}`: deletes the Plan template for good and logs it.

- Runs when:
  - rest `DELETE /ci/v1/rel/templates/(?P<id>\d+)`
- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_delete`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_deleted`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 { deleted: true }; 404; or 500 when WordPress couldn’t delete it`

## `cic_rel_rest_template_apply`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_template_apply`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_template_apply` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/templates/{id}/apply`: "Apply to upcoming Events", the template's steps applied to the open steps of the plans made from it on upcoming Events and Expos.

- Runs when:
  - rest `POST /ci/v1/rel/templates/(?P<id>\d+)/apply`
- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_apply`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 { events, changed, added }; 404 with fields.template for a template that isn’t there`

## `cic_rel_rest_plan_start`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_plan_start`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_plan_start` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/plans`: starts the plan of an Event or an Expo from a template, as the signed-in staff member, and answers the new tasks.

- Runs when:
  - rest `POST /ci/v1/rel/plans`
- Calls:
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_row`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `201 { tasks }; 404 cic_rel_missing (with fields.template for a gone template); or 400 with fields.template (a template with no steps) or fields.plan`

## `cic_rel_rest_people`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_people` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `GET /ci/v1/rel/people` with the people held to link, grouped by event, each with the Contacts they might be.

- Runs when:
  - rest `GET /ci/v1/rel/people`
- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_held_rows`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_name`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_people_held`: through cic_people_held_rows
  - post `ci_contact`: each suggestion's name, email, job title and Organization
- Sends:
  - response `200 { events: [ { key, title, day, people: [ { key, name, email, roles, org, title, sugg } ] } ] }`

## `cic_rel_rest_people_act`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people_act`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_people_act` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/people/{key}`: links a held person to one of their suggestions, makes a new Contact for them, or sets them aside until the next run.

- Runs when:
  - rest `POST /ci/v1/rel/people/{key}`
- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_link`
  - `careers-industry-core/inc/relationships/people.php#cic_people_create`
  - `careers-industry-core/inc/relationships/people.php#cic_people_later`
  - `careers-industry-core/inc/relationships/people.php#cic_people_answer`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - option `cic_people_held`: the row goes on link, create and later
  - option `cic_people_done`: the key, on link and create
  - post `ci_touchpoint`: one for the person and one for the Contact's Organization, on link and create
- Sends:
  - response `200 { done, contact, name, toLink }; 404 cic_rel_missing; 400 with fields.contact (not a suggestion) or fields.action; 409 cic_rel_busy; 500 cic_rel_people`

## `cic_rel_rest_export`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_export`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_export` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `GET /ci/v1/rel/export`: every Organization, Contact or touchpoint as a CSV file, logged.

- Runs when:
  - rest `GET /ci/v1/rel/export`
- Calls:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_bad_kind`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_export`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `kind`
- Sends:
  - response `200 { kind, filename, rows, csv }`
  - response `400 cic_invalid "Not exported. Check the fields marked below."`: a missing or unknown kind, with `fields.kind`

## `cic_rel_rest_saved`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_saved`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_saved` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `GET /ci/v1/rel/saved`: the saved jobs report, built afresh on each request.

- Runs when:
  - rest `GET /ci/v1/rel/saved`
- Calls:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_report`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_saved`: every student account's, through cic_sj_report
- Sends:
  - response `200 { orgs, none, total, feed, employers }`: built on each request, never cached

## `cic_rel_rest_saved_export`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_saved_export`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_saved_export` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `GET /ci/v1/rel/saved/export`: the saved jobs report as a CSV file, logged.

- Runs when:
  - rest `GET /ci/v1/rel/saved/export`
- Calls:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_csv`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 { filename, rows, csv }`
  - log `saved_export`: from cic_sj_csv, as the signed-in staff member

## `cic_rel_rest_saved_prospect`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_saved_prospect`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_saved_prospect` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/saved/prospect`: makes an employer from the job feed a Prospect Organization.

- Runs when:
  - rest `POST /ci/v1/rel/saved/prospect`
- Calls:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_add_prospect`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `name`: only a key: the employer is looked up in the server's own list
- Writes:
  - post `ci_org`: a new employer Organization, made a Prospect, through cic_sj_add_prospect
- Sends:
  - response `201 { id, name, message }`: message "Added {name} as a Prospect."
  - response `400 cic_invalid with fields.name`: "That employer is already an Organization." or "That employer isn’t in the job feed any more."
  - log `org_created`: and org_relationship, from the writers

## `cic_rel_rest_kp_list`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_list`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_kp_list` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `GET /ci/v1/rel/knowledge`: every knowledge page, for the Knowledge screen.

- Runs when:
  - rest `GET /ci/v1/rel/knowledge`
- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_list`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 { pages }`: every page's row, newest Updated first

## `cic_rel_rest_kp_add`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_add`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_kp_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/knowledge`: adds a knowledge page as the signed-in staff member.

- Runs when:
  - rest `POST /ci/v1/rel/knowledge`
- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_add`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_body`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `title, kind, text, events, expos, orgs`
- Writes:
  - post `ci_knowledge`: a new private page, through cic_kp_add
- Sends:
  - response `201 { page }`
  - response `400 cic_invalid with fields`: "Not saved. Check the fields marked below." and one message a field
  - response `404 cic_rel_missing`: a new link to a record that is gone

## `cic_rel_rest_kp_update`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_update`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_kp_update` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/knowledge/{id}`: changes the fields of a knowledge page that the request sends.

- Runs when:
  - rest `POST /ci/v1/rel/knowledge/(?P<id>\d+)`
- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_body`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `id, and whichever of title, kind, text, events, expos, orgs were sent`
  - request `rev`: the page's revision when the form opened; `null` to cic_kp_update when not sent
- Writes:
  - post `ci_knowledge`: only the fields sent, through cic_kp_update
- Sends:
  - response `200 { page }`
  - response `400 cic_invalid with fields`
  - response `404 cic_rel_missing`: no such page, or a new link to a record that is gone
  - response `409 cic_rel_changed`: `rev` was sent and someone else saved the page since; nothing written
  - response `503 cic_rel_busy`: another save of the page held its lock more than 5 seconds

## `cic_rel_rest_kp_delete`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_delete`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_kp_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `DELETE /ci/v1/rel/knowledge/{id}`: deletes a knowledge page for good, logged.

- Runs when:
  - rest `DELETE /ci/v1/rel/knowledge/(?P<id>\d+)`
- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_delete`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - post `ci_knowledge`: deleted for good, through cic_kp_delete
- Sends:
  - response `200 { deleted }`
  - response `404 cic_rel_missing`
  - response `500 cic_rel_not_deleted`: when the delete failed
  - log `knowledge_deleted`: by cic_kp_delete, not the route

## `cic_rel_rest_import_preview`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import_preview`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_import_preview` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/import/preview`: what importing a CSV file would do, writing nothing.

- Runs when:
  - rest `POST /ci/v1/rel/import/preview`
- Calls:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_bad_kind`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `kind`
  - request `csv`
  - request `overwrite`
- Sends:
  - response `the plan`: never cached; 400 "Not imported. …" for an unknown kind
- Assumes:
  - cic_rel_rest_can has let the request in.

## `cic_rel_rest_import`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_import`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_import` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Answers `POST /ci/v1/rel/import`: imports a CSV file as the signed-in staff member, if nothing changed since the preview.

- Runs when:
  - rest `POST /ci/v1/rel/import`
- Calls:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_bad_kind`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_apply`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `kind`
  - request `csv`
  - request `overwrite`
  - request `token`
  - request `name`
- Sends:
  - response `the result`: never cached; 400 "Not imported. …" for an unknown kind, 409 cic_rel_import_changed for a stale token
- Assumes:
  - cic_rel_rest_can has let the request in.

## `cic_rel_args`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_args`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_args` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Describes a route's fields for WordPress: each text a string, each ID a whole number from 0.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: the staff routes" checks
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_routes`

## `cic_rel_rest_routes`

- Id: `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_routes`
- Page: `/codebase/careers-industry-core/inc/relationships/rest/#fn-cic_rel_rest_routes` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/rest.mdx`)

Registers the twenty-five `ci/v1/rel/` routes, each with its permission check: `cic_rel_rest_read` for the two reads every Administrator makes, `cic_rel_rest_can` for the rest.

- Runs when:
  - hook `rest_api_init`
- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_args`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_valid_who`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Every method of every route has permission_callback cic_rel_rest_can, but for GET rel/index and GET rel/org/{id}, which take cic_rel_rest_read and trim their answers for an Administrator without Manage relationships; every callback answers through cic_rel_private.
  - A task's `checklist` items may be text or objects and its `links` only objects; the cleaners in tasks.php judge what they hold.
  - A template step's `checklist` and `links` list text before array, so WordPress keeps a string a string; the cleaners in plans.php judge what they hold.
