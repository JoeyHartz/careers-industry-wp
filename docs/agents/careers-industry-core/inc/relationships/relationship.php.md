# careers-industry-core/inc/relationships/relationship.php

Each Organization's Relationship (Prospect, Engaged, Partner or Dormant), meaning the rules that read it, the one function that writes it, the hooks that keep it right, and the one-time upgrade that gave every Organization one.

Each Organization has a Relationship: how the School stands with it. There are four: Prospect (an Organization staff hope to work with), Engaged, Partner and Dormant. It is staff-only: it is never on a public page, in the site's data for the theme, in a REST answer, in an email or in a privacy export.

Page: `/codebase/careers-industry-core/inc/relationships/relationship/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/relationship.mdx`)

Documented: 11. With facts: 11.

## `cic_rel_resolve`

- Id: `careers-industry-core/inc/relationships/relationship.php#cic_rel_resolve`
- Page: `/codebase/careers-industry-core/inc/relationships/relationship/#fn-cic_rel_resolve` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/relationship.mdx`)

The rule for reading a Relationship: works out what an Organization's Relationship is from what is stored and its Partnership level.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: the rules" checks
- Called by:
  - `careers-industry-core/inc/relationships/relationship.php#cic_org_relationship`
- Assumes:
  - With a Partnership level the answer is `partner`, whatever is stored; without one, a stored `partner` or an unknown value reads as `engaged`.

## `cic_rel_clean_choice`

- Id: `careers-industry-core/inc/relationships/relationship.php#cic_rel_clean_choice`
- Page: `/codebase/careers-industry-core/inc/relationships/relationship/#fn-cic_rel_clean_choice` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/relationship.mdx`)

The rule for a staff choice: works out what to store when staff pick a Relationship, or refuses the choice.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: the rules" checks
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_box_save`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_judge`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_org`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
- Assumes:
  - Only the exact keys of `CIC_REL_VALUES` count; the caller passes the posted value unchanged.
  - `''` means refused: the caller keeps what is stored.

## `cic_org_relationship`

- Id: `careers-industry-core/inc/relationships/relationship.php#cic_org_relationship`
- Page: `/codebase/careers-industry-core/inc/relationships/relationship/#fn-cic_org_relationship` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/relationship.mdx`)

Hands back an Organization's Relationship, as staff see it.

- Calls:
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_resolve`
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_box`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_org`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
  - `careers-industry-core/inc/relationships/relationship.php#cic_org_is_prospect`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_member_joined`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_data`
- Reads:
  - post-meta `cic_relationship`
  - post-meta `cic_org_level`

## `cic_org_is_prospect`

- Id: `careers-industry-core/inc/relationships/relationship.php#cic_org_is_prospect`
- Page: `/codebase/careers-industry-core/inc/relationships/relationship/#fn-cic_org_is_prospect` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/relationship.mdx`)

Says whether an Organization is a Prospect, which keeps it off every public page.

- Calls:
  - `careers-industry-core/inc/relationships/relationship.php#cic_org_relationship`
- Called by:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_public_lists`
  - `careers-industry-core/inc/expo/program.php#cic_expo_program_front`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_exhibitors`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`

## `cic_rel_set`

- Id: `careers-industry-core/inc/relationships/relationship.php#cic_rel_set`
- Page: `/codebase/careers-industry-core/inc/relationships/relationship/#fn-cic_rel_set` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/relationship.mdx`)

Stores an Organization's Relationship, records the change in the activity log, and, when it enters or leaves Prospect, clears the copies of the site's pages that list Organizations.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_box_save`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_default`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_level_changed`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_level_deleted`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_member_joined`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
- Reads:
  - post-meta `cic_relationship`
- Writes:
  - post-meta `cic_relationship`: only on a `ci_org`, only one of the four values, only when it changes
- Sends:
  - log `org_relationship`: subject the Organization's post ID, detail `Name: old → new` (the Organization's name first, an empty old as `none`)
  - event `cic_snapshots_stale`: with `employers`, `community`, `home` and `pathways`, when Prospect is entered or left
- Assumes:
  - It stores `partner` when asked: refusing staff's choice of Partner is `cic_rel_clean_choice`'s job.

## `cic_rel_deleting`

- Id: `careers-industry-core/inc/relationships/relationship.php#cic_rel_deleting`
- Page: `/codebase/careers-industry-core/inc/relationships/relationship/#fn-cic_rel_deleting` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/relationship.mdx`)

Remembers which Organizations are being deleted for good in this request, so deleting their Partnership level then doesn't write a Relationship back.

- Runs when:
  - hook `before_delete_post`: an anonymous function marks a `ci_org` being deleted for good
- Called by:
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_level_deleted`
- Assumes:
  - The list lasts only for the request.

## `cic_rel_level_changed`

- Id: `careers-industry-core/inc/relationships/relationship.php#cic_rel_level_changed`
- Page: `/codebase/careers-industry-core/inc/relationships/relationship/#fn-cic_rel_level_changed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/relationship.mdx`)

When an Organization's Partnership level is added or changed, makes it Partner; when the level is emptied, turns a stored Partner into Engaged.

- Runs when:
  - hook `added_post_meta`
  - hook `updated_post_meta`
- Calls:
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_set`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `cic_relationship`
- Assumes:
  - It acts only on `cic_org_level` on a `ci_org`; WordPress fires these hooks for every post meta.

## `cic_rel_level_deleted`

- Id: `careers-industry-core/inc/relationships/relationship.php#cic_rel_level_deleted`
- Page: `/codebase/careers-industry-core/inc/relationships/relationship/#fn-cic_rel_level_deleted` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/relationship.mdx`)

When an Organization's Partnership level is deleted, turns a stored Partner into Engaged.

- Runs when:
  - hook `deleted_post_meta`
- Calls:
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_deleting`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_set`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `cic_relationship`

## `cic_rel_member_joined`

- Id: `careers-industry-core/inc/relationships/relationship.php#cic_rel_member_joined`
- Page: `/codebase/careers-industry-core/inc/relationships/relationship/#fn-cic_rel_member_joined` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/relationship.mdx`)

When someone becomes a Member of a Prospect, makes the Organization Engaged.

- Runs when:
  - hook `added_user_meta`
  - hook `updated_user_meta`
- Calls:
  - `careers-industry-core/inc/relationships/relationship.php#cic_org_relationship`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_set`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - It acts only on `cic_org`, whose value is the Organization's post ID. A Dormant Organization stays Dormant.

## `cic_rel_default`

- Id: `careers-industry-core/inc/relationships/relationship.php#cic_rel_default`
- Page: `/codebase/careers-industry-core/inc/relationships/relationship/#fn-cic_rel_default` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/relationship.mdx`)

Makes an Organization saved with no Relationship stored Engaged.

- Runs when:
  - hook `save_post_ci_org`: priority 20, after the edit screen's own save at 10
- Calls:
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_set`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `cic_relationship`
- Assumes:
  - An `auto-draft` is skipped; it gets its Relationship at its first real save.

## `cic_rel_upgrade`

- Id: `careers-industry-core/inc/relationships/relationship.php#cic_rel_upgrade`
- Page: `/codebase/careers-industry-core/inc/relationships/relationship/#fn-cic_rel_upgrade` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/relationship.mdx`)

Once per site: gives every Organization that has no Relationship stored one, Partner if it has a Partnership level and Engaged if not.

- Runs when:
  - hook `plugins_loaded`: priority 8
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/careers-industry-core.php#cic_activate`
- Reads:
  - option `cic_rel_v`
  - table `wp_posts`: every `ci_org` of any status with no `cic_relationship` row
  - post-meta `cic_org_level`
- Writes:
  - post-meta `cic_relationship`: `partner` with a level, else `engaged`; not logged one by one
  - option `cic_rel_v`: set to 1 at the end
- Sends:
  - log `rel_upgrade`: one row, subject 0 and actor 0, detail `N organizations`, only when it gave any a Relationship
