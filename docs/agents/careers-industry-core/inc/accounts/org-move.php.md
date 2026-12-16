# careers-industry-core/inc/accounts/org-move.php

The one-time move from the old Employers, Community Partners and Alumni lists to Organizations. The rules for what an old entry adds to an organization, the staff screen and its handler, and the CSV copies staff keep first.

Before Organizations, staff kept three separate lists on the site: Employers, Community Partners and Alumni. Each entry was a post of its own post type: `ci_employer`, `ci_community` and `ci_alumni`. Those post types are no longer registered, so WordPress doesn't show them anywhere, but their rows are still in the database until someone moves them.

Page: `/codebase/careers-industry-core/inc/accounts/org-move/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-move.mdx`)

Documented: 14. With facts: 14.

## `cic_org_move_plan`

- Id: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_plan`
- Page: `/codebase/careers-industry-core/inc/accounts/org-move/#fn-cic_org_move_plan` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-move.mdx`)

Works out what moving one old entry onto an organization changes. It never takes anything away: it fills only empty details, raises the Partnership level only to a stronger one, and only ever adds Listed, In the Strip, the studio tick and a logo.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks (`move: …`)
- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`
- Assumes:
  - PURE. Reads `CIC_ORG_LEVELS` and `CIC_ORG_TICKS` from `org-public.php`.
  - A detail is filled only when the organization's is empty (`''`, `[]` or missing) and the entry's is not. A community entry fills site, location, summary and focus; an employer entry fills site, location, summary, industries and majors.
  - The level is compared whatever the entry's kind; an unknown level counts as none.

## `cic_org_move_cuts`

- Id: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_cuts`
- Page: `/codebase/careers-industry-core/inc/accounts/org-move/#fn-cic_org_move_cuts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-move.mdx`)

Lists what moving an entry would cut or leave behind for good, whichever organization it goes to, one line each for staff.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks (`move cuts: …`)
- Calls:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_clean_details`
- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
- Assumes:
  - The lengths are measured on the entry's trimmed text, before `cic_org_clean_details` removes HTML tags and extra spaces, so an entry with tags can be flagged as cut when it fits.
  - Only the website, location, summary, focus (community entries) and semesters are looked at: Industries that aren't published, which the move also drops, are not reported.

## `cic_org_legacy_posts`

- Id: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_posts`
- Page: `/codebase/careers-industry-core/inc/accounts/org-move/#fn-cic_org_legacy_posts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-move.mdx`)

Reads the old entries of the post types asked for, drafts included, A to Z.

- Runs when:
  - hook `admin_init`: the `?cic_orgs_alumni_csv=1` download, in this file
- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_entries`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_left`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
- Reads:
  - post `ci_employer, ci_community, ci_alumni`: the types asked for, published, draft, pending or private, by title A to Z; all of them unless `$limit` is given

## `cic_org_legacy_left`

- Id: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_left`
- Page: `/codebase/careers-industry-core/inc/accounts/org-move/#fn-cic_org_legacy_left` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-move.mdx`)

Says whether any old Employers, Community Partners or Alumni entry is left. The answer is remembered for ten minutes.

- Calls:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_posts`
- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_pending`
- Reads:
  - transient `cic_org_legacy_left`: `y` or `n`
  - post `ci_employer, ci_community, ci_alumni`: at most one, only when the transient has no answer
- Writes:
  - transient `cic_org_legacy_left`: `y` or `n`, for 10 minutes

## `cic_org_legacy_forget`

- Id: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_forget`
- Page: `/codebase/careers-industry-core/inc/accounts/org-move/#fn-cic_org_legacy_forget` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-move.mdx`)

Forgets the remembered answer of `cic_org_legacy_left`, so it is worked out again next time.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: after a test puts old entries back
- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
- Writes:
  - transient `cic_org_legacy_left`: deleted

## `cic_org_move_pending`

- Id: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_pending`
- Page: `/codebase/careers-industry-core/inc/accounts/org-move/#fn-cic_org_move_pending` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-move.mdx`)

Says whether staff still have to move the old lists: the move hasn't been done, and entries are left.

- Runs when:
  - hook `admin_notices`: the "Move the old partner lists" notice, in this file
- Calls:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_left`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_content_page`
- Reads:
  - option `cic_orgs_moved`
  - transient `cic_org_legacy_left`: through `cic_org_legacy_left`, only while the option is empty

## `cic_org_legacy_entries`

- Id: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_entries`
- Page: `/codebase/careers-industry-core/inc/accounts/org-move/#fn-cic_org_legacy_entries` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-move.mdx`)

Reads every old Employers and Community entry, with its details, in the shape the matching and the move use.

- Runs when:
  - hook `admin_init`: the `?cic_orgs_entries_csv=1` download, in this file
- Calls:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_posts`
  - `careers-industry-core/inc/site-data.php#cic_majors_of`
- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
- Reads:
  - post `ci_employer, ci_community`: every one, through `cic_org_legacy_posts`
  - post-meta `ci_website, ci_location, ci_summary, ci_focus, ci_semesters, ci_level, ci_marquee, ci_engaged, ci_industries, _thumbnail_id`
  - other `ci_major terms`: an employer entry's majors, through `cic_majors_of`
- Assumes:
  - `strip` is true only for an employer entry whose `ci_marquee` is 1; `majors` is empty for a community entry.

## `cic_org_move_orgs`

- Id: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_orgs`
- Page: `/codebase/careers-industry-core/inc/accounts/org-move/#fn-cic_org_move_orgs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-move.mdx`)

Reads every organization, with the old entry an Expo linked it to, for matching.

- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
- Reads:
  - post `ci_org`: every one, through `cic_orgs_all`
  - post-meta `cic_org_employer`: the old entry an Expo linked the organization to, as `linked`

## `cic_org_legacy_delete`

- Id: `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_delete`
- Page: `/codebase/careers-industry-core/inc/accounts/org-move/#fn-cic_org_legacy_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-move.mdx`)

Deletes one old entry for good: its links to majors and the post. Its pictures stay in the media library.

- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
- Writes:
  - other `ci_major term relationships`: the entry's links to Majors, deleted
  - post `ci_employer, ci_community, ci_alumni`: the one post, deleted for good (not to the Trash), with its meta; its pictures stay in the media library

## `cic_org_move_apply`

- Id: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`
- Page: `/codebase/careers-industry-core/inc/accounts/org-move/#fn-cic_org_move_apply` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-move.mdx`)

Applies one old entry to its organization, following `cic_org_move_plan`. Nothing is ever cleared.

- Calls:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_plan`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_clean_details`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_save_details`
- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
- Reads:
  - post-meta `cic_org_site, cic_org_loc, cic_org_summary, cic_org_focus, cic_org_industries, cic_org_majors, cic_org_level, cic_org_strip, cic_org_ticks`: through `cic_org_details`, which also reads `cic_org_list_req` and the logo
  - post-meta `cic_org_listed, _thumbnail_id`: on the organization
  - post-meta `cic_type`: through `cic_org_get`
  - post `attachment`: the entry's picture: whether it is an image, and its `post_parent`
- Writes:
  - post-meta `cic_org_site, cic_org_loc, cic_org_summary, cic_org_focus, cic_org_industries, cic_org_majors`: only the details the organization lacked, cleaned, through `cic_org_save_details`
  - post-meta `cic_org_level`: when the plan has a level
  - post-meta `cic_org_listed`: the move's time, when it wasn't Listed and the entry is published
  - post-meta `cic_org_list_req`: deleted when it becomes Listed
  - post-meta `cic_org_strip`: 1, when either had it
  - post-meta `cic_org_ticks`: when there are any
  - post-meta `_thumbnail_id`: the entry's picture as the logo, when the organization has none
  - post `attachment`: `post_parent` becomes the organization, when it was the entry
  - transient `cic_site_data`: deleted, through `cic_org_save_details`
- Assumes:
  - `$industry_ids` are the published Industries: an entry's link to any other is dropped.
  - Nothing is ever cleared on the organization.

## `cic_org_move_run`

- Id: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
- Page: `/codebase/careers-industry-core/inc/accounts/org-move/#fn-cic_org_move_run` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-move.mdx`)

The move itself. It checks every choice first, then moves each old Employers and Community entry onto its organization, deletes the old entries and the Alumni entries, drops the old Expo links, and records that the move is done.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_entries`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_posts`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_orgs`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_match`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_industry_choices`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_create`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_cuts`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_delete`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_forget`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
- Reads:
  - table `wp_options`: the `cic_orgs_moved` row, read with SQL so the option cache can't hide a move another request just finished
  - post `ci_employer, ci_community, ci_alumni`: every old entry
  - post `ci_org`: every organization, through `cic_org_move_orgs`
  - post `ci_industry`: the published IDs, through `cic_org_industry_choices`
- Writes:
  - other `orgs_move`: the lock, through `cic_lock` (up to 30 seconds' wait); let go in `finally`
  - post `ci_org`: a new organization for each entry set to Create new (with its `cic_type` and an empty `cic_domains`, through `cic_org_create`), and every detail `cic_org_move_apply` writes
  - post `ci_employer, ci_community, ci_alumni`: every old entry deleted for good, each employer or community entry right after it is moved
  - post-meta `cic_org_employer`: deleted from every post
  - option `cic_orgs_moved`: the move's time, not autoloaded, only once everything is moved
  - table `wp_cic_log`: an `org_created` line for each organization made (through `cic_org_create`), an `org_move_cut` line for each entry that lost something (subject: the organization's post ID), and one `orgs_moved` line
  - transient `cic_site_data`: deleted
  - transient `cic_org_legacy_left`: deleted
- Sends:
  - event `cic_snapshots_stale`: with `employers`, `community` and `alumni`, so the theme marks those page snapshots out of date
- Assumes:
  - The caller has checked the nonce and that the person is an Administrator.
  - `$to` maps an entry ID to an organization ID or `new`; an organization of the other type stops the whole move before anything changes.
  - A move that stops partway leaves `cic_orgs_moved` unset, so pressing Move again carries on with the entries left.
  - The message's first number is the count of entries moved, though it says "organizations": several entries moved onto one organization each count.

Known quirks:

- **text-mismatch, open** (`org-move-count-says-organizations`, found batch 3 (Accounts)): The message after a move says "Moved N organizations", but N counts the entries moved, not organizations: two old entries moved onto one organization say "Moved 2 organizations".

  tests/e2e/specs/32-partner-orgs.spec.js expects "Moved 3 organizations" for three entries going to three different organizations, so it doesn't catch it.

  Evidence: careers-industry-core/inc/accounts/org-move.php:286-288 (`$n = count( $plan )`, one item per entry, then `'organization' : 'organizations'`); org-move.php:250-259 builds `$plan` from every entry, and several may pick the same organization.

## `cic_org_alumni_csv_url`

- Id: `careers-industry-core/inc/accounts/org-move.php#cic_org_alumni_csv_url`
- Page: `/codebase/careers-industry-core/inc/accounts/org-move/#fn-cic_org_alumni_csv_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-move.mdx`)

Makes the download link for the old Alumni entries' CSV.

- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`
- Assumes:
  - The address only works for an Administrator: the `admin_init` handler in this file checks `manage_options` and the nonce before it sends the file.

## `cic_org_entries_csv_url`

- Id: `careers-industry-core/inc/accounts/org-move.php#cic_org_entries_csv_url`
- Page: `/codebase/careers-industry-core/inc/accounts/org-move/#fn-cic_org_entries_csv_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-move.mdx`)

Makes the download link for every old Employers and Community entry, with all their fields.

- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`
- Assumes:
  - The address only works for an Administrator: the `admin_init` handler in this file checks `manage_options` and the nonce before it sends the file.

## `cic_org_move_page`

- Id: `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`
- Page: `/codebase/careers-industry-core/inc/accounts/org-move/#fn-cic_org_move_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-move.mdx`)

Draws Partners › Organizations › Move: each old entry with the organization it goes to, what it loses, the alumni list, and the Move button. After the move, it says when it happened.

- Calls:
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/accounts/admin.php#cic_fmt_time`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_entries`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_posts`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_orgs`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_match`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_cuts`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_entries_csv_url`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_alumni_csv_url`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_orgs_tabs`
- Reads:
  - option `cic_orgs_moved`
  - post `ci_employer, ci_community, ci_alumni`: every old entry
  - post `ci_org`: every organization, through `cic_org_move_orgs`
- Sends:
  - output `the Move the old partner lists screen`: the date of the move once done; otherwise the table `#cic-move-orgs` with a `to[<entry id>]` choice per entry, the two CSV links, the alumni box `alumni_ok`, and the form `#cic-move-form` posting `cic_acct_do` `orgs_move`
- Assumes:
  - The caller (the Organizations tab of `cic_orgs_tabs`, with `move=1`, on a screen only Administrators can open) has checked the person may see it.
