# careers-industry-core/inc/relationships/trash.php

The Trash rules for Organizations and Contacts. An Organization with Members is never moved to the Trash, a trashed Organization stays there until staff delete it, and a restored Organization or Contact gets back the state it had.

Staff move Organizations and Contacts to WordPress's Trash, one at a time or with Bulk actions, and bring them back from it. This file holds the three rules that make the Trash safe for them:

Page: `/codebase/careers-industry-core/inc/relationships/trash/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/trash.mdx`)

Documented: 4. With facts: 4.

## `cic_org_members_reason`

- Id: `careers-industry-core/inc/relationships/trash.php#cic_org_members_reason`
- Page: `/codebase/careers-industry-core/inc/relationships/trash/#fn-cic_org_members_reason` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/trash.mdx`)

Says why an Organization with Members can't be moved to the Trash: "has 1 Member: move or remove them first" or "has \{k\} Members: move or remove them first".

- Runs when:
  - test `dev/checks.php`: the `trash:` checks, lifted and run for 1 and 3 Members
- Called by:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_judge`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
  - `careers-industry-core/inc/relationships/trash.php#cic_org_trash_refusal`
- Assumes:
  - `$k` is above 0; the callers ask only when the Organization has Members.

## `cic_org_trash_refusal`

- Id: `careers-industry-core/inc/relationships/trash.php#cic_org_trash_refusal`
- Page: `/codebase/careers-industry-core/inc/relationships/trash/#fn-cic_org_trash_refusal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/trash.mdx`)

Says why a post can't be moved to the Trash, or `''` when it can: an Organization that still has Members can't.

- Runs when:
  - filter `pre_trash_post`: through the file's anonymous filter (priority 10, 2 arguments), which `wp_die`s with a 409 in wp-admin and hands back `false` elsewhere
  - test `tests/e2e/specs/57-bulk-actions.spec.js`
- Calls:
  - `careers-industry-core/inc/relationships/trash.php#cic_org_members_reason`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_members`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_org`: its post type
  - user-meta `cic_org`: the Organization's Members, through `cic_org_members`

## `cic_org_keep_trash`

- Id: `careers-industry-core/inc/relationships/trash.php#cic_org_keep_trash`
- Page: `/codebase/careers-industry-core/inc/relationships/trash/#fn-cic_org_keep_trash` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/trash.mdx`)

Keeps trashed Organizations until staff delete them permanently: WordPress's daily emptying of the Trash is refused for an Organization.

- Runs when:
  - filter `pre_delete_post`: priority 10, 2 arguments
  - cron `wp_scheduled_delete`: WordPress's daily emptying of the Trash, which it refuses for an Organization
  - test `dev/checks.php`: the `trash:` checks, with and without cron
  - test `tests/e2e/specs/57-bulk-actions.spec.js`: a trashed Organization dated 40 days back survives `wp_scheduled_delete`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Only cron empties the Trash on its own; staff's Delete Permanently isn't a cron run, so it goes ahead.

## `cic_rel_untrash_status`

- Id: `careers-industry-core/inc/relationships/trash.php#cic_rel_untrash_status`
- Page: `/codebase/careers-industry-core/inc/relationships/trash/#fn-cic_rel_untrash_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/trash.mdx`)

Gives a restored Organization or Contact back the state it had when it was trashed, where WordPress would restore it as a Draft.

- Runs when:
  - filter `wp_untrash_post_status`: priority 10, 3 arguments
  - test `dev/checks.php`: the `trash:` checks for an Organization, a Contact and other posts
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_org, ci_contact`: the post type, through `get_post_type`
- Assumes:
  - `$previous` is WordPress's `_wp_trash_meta_status`, the state the post had when it was trashed.
