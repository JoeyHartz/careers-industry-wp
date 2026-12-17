# careers-industry-core/inc/accounts/org-public.php

The public side of Organizations. The details a Member keeps (website, location, summary, focus, Industries, majors, logo), the Ways engaged tags, the lists the Employers and Community pages show, and asking to be Listed or removed.

The site's Employers and Community pages show the Organizations the program works with. This file decides what those pages show, and lets an organization's Members look after their own entry. It does four jobs:

Page: `/codebase/careers-industry-core/inc/accounts/org-public/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Documented: 28. With facts: 28.

## `cic_org_clean_details`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_clean_details`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_clean_details` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Checks and tidies the details a Member may change, and says which fields have mistakes. Anything else in what was sent is ignored.

- Runs when:
  - rest `POST /ci/v1/me/org`: from the callback, with every request parameter
  - test `dev/checks.php`: lifted and run by the checks (Organizations: public details, and T6)
- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_cuts`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_org`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
- Reads:
  - request `site, loc, summary, focus, industries, majors`: from `$in`; every other key is ignored
- Assumes:
  - PURE. A field missing from `$in` is in neither result, so saving the clean values keeps what is stored.
  - A website with an error is left out of the clean values; an empty website is kept as `''` (which clears it).
  - `focus` is kept only for `community`, `industries` and `majors` only for `employer`.
  - A bare host is given `https://` only when it is ASCII letters, digits and hyphens; any other address without a scheme gets `esc_url_raw`'s `http://`.

Known quirks:

- **comment-mismatch, open** (`org-website-non-ascii-gets-http`, found batch 3 (Accounts)): The docblock says a website without a scheme gets https://, but a bare host that isn't plain ASCII (for example bücher.de) gets http:// from esc_url_raw instead.

  The case is rare, and the address still works. Either allow `\x80-\xff` in the bare-host regex or narrow the comment.

  Evidence: careers-industry-core/inc/accounts/org-public.php:23 ("A website without a scheme gets https://") vs :39, where the bare-host regex `#^(?:www\.)?[a-z0-9-]+(?:\.[a-z0-9-]+)+…#i` matches ASCII only. Anything else goes to esc_url_raw (:42), which keeps bytes \x80-\xff and adds `http://` to an address with no `:`. The host check at :43 accepts \x80-\xff, so `http://bücher.de` is saved.

## `cic_org_ways_since`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_since`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_ways_since` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Works out where the Ways engaged window starts: 1 August of the academic year before this one. So the window holds all of last academic year and this one so far.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks (`ways window`)
- Called by:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`
- Assumes:
  - PURE. An academic year starts at midnight on 1 August in `$tz`; its caller passes `cic_ev_tz()` (America/Chicago), not WordPress's time zone setting.

## `cic_org_ways_labels`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_labels`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_ways_labels` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Turns what an organization did into its Ways engaged tags, always in the same order: Hiring, Illinois Design Expo, Portfolio reviews, then the ticks staff set.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks (`ways labels: order`)
- Called by:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_all`
- Assumes:
  - PURE. The order is fixed: Hiring, Illinois Design Expo, Portfolio reviews, then `CIC_ORG_TICKS` in its own order, whatever order `$ticks` is in.

## `cic_org_compare`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_compare`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_compare` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Says which of two organizations comes first on the public pages: the stronger Partnership level first, those with none last, then by name.

- Runs when:
  - test `dev/checks.php`: lifted and run with `usort` (`org order: level then name`)
- Called by:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_public_lists`
- Assumes:
  - PURE. A level not in `CIC_ORG_LEVELS` ranks after Supporter; names are compared with `strnatcasecmp`.

## `cic_org_match`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_match`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_match` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Finds the Organization an old Employers or Community entry belongs to, or hands back 0 when a new organization should be made for it.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks (`match: …`)
- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
- Assumes:
  - PURE. Order of preference: the old entry an Expo linked to, then a domain equal to the website's host (without `www.`), then the same name reduced to lowercase letters and digits. The type must equal the entry's kind.
  - With several organizations matching at one step, the first in `$orgs` wins.

## `cic_org_logo`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_logo`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_logo` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Gives the address of an Organization's logo at WordPress's medium size, or an empty string when it has none.

- Runs when:
  - rest `GET /ci/v1/expo/me`: from the callback in `expo/rest.php`, for the caller's own organization
- Called by:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_regs`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_exhibitors`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_front`
- Reads:
  - post-meta `_thumbnail_id`
  - post `attachment`: the `medium` size's address, through `wp_get_attachment_image_url`

## `cic_org_logo_store`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_logo_store` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Checks an uploaded logo and makes it the organization's logo: PNG, JPEG or WebP, 2 MB at most, at most 4000 pixels a side. The old logo is deleted if nothing else uses it.

- Runs when:
  - rest `POST /ci/v1/me/org/logo`: from the callback, after the `orglogo` rate limit
  - rest `POST /ci/v1/expo/registration/logo`: from the callback in `expo/rest.php`
- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_logo_in_use`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_logo`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `the uploaded file (`tmp_name`)`: its size, type and pixel size
  - post-meta `_thumbnail_id`: the old logo
  - post-meta `cic_expo_logo`: on the old logo: only a marked one may be deleted
  - table `wp_postmeta`: whether another post has the old logo as `_thumbnail_id`, through `cic_expo_logo_in_use`
- Writes:
  - post `attachment`: the new picture, through `media_handle_sideload`, parent the organization, then `post_author` 0; the old marked picture is deleted with `wp_delete_attachment` when no other post uses it
  - file `the uploads folder`: the picture and its sizes, through `media_handle_sideload`
  - post-meta `cic_expo_logo`: 1, on the new picture
  - post-meta `_thumbnail_id`: on the organization
  - transient `cic_site_data`: deleted, through `cic_bust_site_data`
  - transient `cic_expo_front`: deleted, through `cic_expo_front_bust` (twice in effect: deleting `cic_site_data` already runs it)
- Sends:
  - response `the logo's address, or a WP_Error`: 400 `cic_expo_logo_size` (over 2 MB), `cic_expo_logo_none`, `cic_expo_logo_type`, `cic_expo_logo_px` (over 4000 pixels a side)
- Assumes:
  - The caller has checked the person may change this organization's logo.
  - Only PNG, JPEG and WebP are allowed, judged by `wp_check_filetype_and_ext` and `getimagesize`.

Known quirks:

- **dead-code, open** (`org-logo-extra-expo-bust`, found batch 3 (Accounts)): The explicit cic_expo_front_bust() call after cic_bust_site_data() changes nothing: deleting the cic_site_data transient already runs cic_expo_front_bust through expos.php's delete_transient_cic_site_data hook.

  Harmless. `dev/checks.php` (P1) requires exactly one `cic_expo_front_bust();` in this function, so removing the call means updating that check too.

  Evidence: careers-industry-core/inc/accounts/org-public.php:213-216; careers-industry-core/inc/site-data.php:10-11 (`delete_transient( 'cic_site_data' )`); careers-industry-core/inc/expo/expos.php:43 `add_action( 'delete_transient_cic_site_data', 'cic_expo_front_bust' );` (WordPress's delete_transient fires that action every time, and the hook is registered whenever the function_exists guard would pass); dev/checks.php:2727.

## `cic_org_details`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_details` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Gathers everything the public pages and the Member's form know about one organization: its details, logo, Partnership level, Listed, In the Strip, ticks and any waiting request to be Listed.

- Calls:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_logo`
- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_public_lists`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_all`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_front`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_org`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
- Reads:
  - post-meta `cic_org_site`
  - post-meta `cic_org_loc`
  - post-meta `cic_org_summary`
  - post-meta `cic_org_focus`
  - post-meta `cic_org_industries`
  - post-meta `cic_org_majors`
  - post-meta `cic_org_level`
  - post-meta `cic_org_listed`: a time; read as true or false
  - post-meta `cic_org_strip`
  - post-meta `cic_org_ticks`: only keys of `CIC_ORG_TICKS` kept
  - post-meta `cic_org_list_req`: `null` unless a non-empty array
  - post-meta `_thumbnail_id`: through `cic_org_logo`
- Assumes:
  - `$oid` is a `ci_org` post: it is not checked.

## `cic_org_save_details`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_save_details`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_save_details` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Saves the clean details from `cic_org_clean_details`, only the fields it holds, and clears the stored public data.

- Runs when:
  - rest `POST /ci/v1/me/org`: from the callback, when `cic_org_clean_details` found no errors
- Calls:
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
- Writes:
  - post-meta `cic_org_site, cic_org_loc, cic_org_summary, cic_org_focus, cic_org_industries, cic_org_majors`: only the fields in `$clean`; an empty string or empty list deletes the meta
  - transient `cic_site_data`: deleted, through `cic_bust_site_data` (which also clears `cic_expo_front`, through `expos.php`'s hook), even when nothing changed
- Assumes:
  - `$clean` comes from `cic_org_clean_details`: the values are not checked again.

## `cic_org_ways_hits`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_ways_hits` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Finds which organizations have each dated kind of engagement in the Ways engaged window: a job posting that went live, a confirmed table at an Expo, or a Reviewer at a Portfolio reviews date.

- Calls:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_since`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_all`
- Reads:
  - table `wp_cic_expo_regs`: `org_id` of rows `confirmed` or `withdraw_req`
  - table `wp_cic_expo_expos`: not `cancelled` or `draft`, `start_ts` in the window
  - table `wp_cic_rev_reviewers`: `approved` Reviewers
  - table `wp_cic_rev_events`: not `cancelled`, `start_ts` in the window
  - user-meta `cic_org`: the Reviewer's organization as it is now, joined in SQL
  - post `ci_job_sub`: not in the Trash
  - post-meta `cic_org`: on the job posting
  - post-meta `cic_live_at`: on the job posting, in the window
- Assumes:
  - The window runs from `cic_org_ways_since( $now )` to `$now`, both included; an Expo or Review Event counts once it has started.
  - A Reviewer without an account (`user_id` 0) never counts for an organization.

## `cic_org_ways`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_ways`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_ways` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Gives one organization's Ways engaged tags.

- Calls:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_labels`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
- Called by:
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`
- Assumes:
  - It runs the three queries for every organization to answer for one.

## `cic_org_ways_all`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_all`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_ways_all` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Gives every organization's Ways engaged tags at once, with three database queries for the dated facts in all.

- Calls:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_hits`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_labels`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
- Called by:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_public_lists`
- Reads:
  - post `ci_org`: every one with `post_status` `any` (not the Trash), IDs only, then their post meta in one query

## `cic_org_public_lists`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_public_lists`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_public_lists` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Builds what the public pages show: the Listed employers and the Listed community organizations (never a Prospect), each strongest Partnership level first and then by name, and the names In the Strip.

- Calls:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways_all`
  - `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_compare`
  - `careers-industry-core/inc/relationships/relationship.php#cic_org_is_prospect`
- Called by:
  - `careers-industry-core/inc/site-data.php#cic_site_data`
- Reads:
  - post `ci_org`: every one, through `cic_orgs_all`; only `publish` ones are used
  - post-meta `cic_org_listed, cic_org_strip and the other details`: through `cic_org_details`
- Assumes:
  - In the Strip is independent of Listed; neither shows an organization that is not published.
  - Employer entries carry `majors` and `engaged`; community entries carry `focus` and `summary` instead.
  - A Prospect is in neither the strip nor either list, whatever Listed and In the Strip say, whether or not the Relationships module is on.

## `cic_org_can_edit`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_can_edit`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_can_edit` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Gives the ID of the organization a person may change: their own, while their account is approved. Anyone else gets 0.

- Runs when:
  - rest `POST /ci/v1/me/org`: the permission check and the callback
  - rest `POST /ci/v1/me/org/logo`: the permission check and the callback
  - rest `POST /ci/v1/me/org/listing`: the permission check and the callback
- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
- Called by:
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_front`
- Reads:
  - user-meta `cic_org`: through `cic_user_org`
  - user-meta `cic_status`: through `cic_user_status`, for an account not in an approved role

## `cic_org_industry_choices`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_industry_choices`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_industry_choices` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Lists the published Industries a Member may choose from, each as its ID and its name, in name order.

- Runs when:
  - rest `POST /ci/v1/me/org`: from the callback, for the IDs a Member may choose
- Called by:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_front`
- Reads:
  - post `ci_industry`: published ones, by title

## `cic_org_major_choices`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_major_choices`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_major_choices` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Lists the majors a Member may choose from, each as its key and its name.

- Called by:
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_front`
- Assumes:
  - PURE. The choices are `CIC_MAJORS` (`collections.php`), in its order.

## `cic_org_list_requests`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_list_requests`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_list_requests` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Lists the organizations with a request to be Listed waiting, oldest request first, with who asked and when.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_queue`
  - `careers-industry-core/inc/accounts/admin.php#cic_pending_count`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_set_listed`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_route`
- Reads:
  - post `ci_org`: up to 200 with the meta `cic_org_list_req`, any status
  - post-meta `cic_org_list_req`
  - post-meta `cic_org_listed`: a request on a Listed organization is left out
- Assumes:
  - Organizations past the first 200 with the meta (by ID) are not seen.

## `cic_org_list_reqs_by`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_list_reqs_by`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_list_reqs_by` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Lists the waiting requests to be Listed one person made, on any organization, with when they asked.

- Called by:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_req_drop`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - table `wp_postmeta`: every row with `meta_key` `cic_org_list_req`, unserialized and filtered by `by`, whatever the post's type or status

## `cic_org_list_req_drop`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_list_req_drop`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_list_req_drop` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Removes the waiting requests to be Listed one person made: all of them, or only the one for an organization they left.

- Calls:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_reqs_by`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_link`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Writes:
  - post-meta `cic_org_list_req`: deleted on each organization with a request by this account, or only on `$oid`
- Assumes:
  - It takes no lock and does not clear the public data (a waiting request is not shown publicly).
  - Only `cic_org_remove_member`, staff clearing the organization, account deletion and erasure call it: moving a Member straight to another organization (`cic_org_link`) leaves their request on the old one.

## `cic_org_list_blocked`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_list_blocked`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_list_blocked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Says why a request to be Listed can't be approved yet, or gives an empty string when it can. Only a published organization shows on the public page.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_listing`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_set_listed`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
- Reads:
  - post `ci_org`: its status, and its title when it is not `publish`

## `cic_org_page_url`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_page_url`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_page_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Gives the address of the public page an organization is Listed on: Community for a community organization, Employers for any other.

- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
- Called by:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
- Reads:
  - post-meta `cic_type`: through `cic_org_get`
- Assumes:
  - The public pages are at `/community/` and `/employers/`; anything not community, or not found, gets `/employers/`.

## `cic_org_list_ask`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_list_ask` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

A Member asks for their organization to be Listed. The request is saved under a lock, and Industry Relations is told.

- Runs when:
  - rest `POST /ci/v1/me/org/listing`: with `ask` `list`
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask_locked`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_notify_to`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `the Member's account`: `display_name`, through `get_userdata`, for the email
- Writes:
  - other `org_list_<organization id>`: the lock, through `cic_lock` (5 seconds' wait): a MySQL `GET_LOCK`, or an option `cic_lock_<md5>` where `GET_LOCK` is missing; let go in `finally`
  - post-meta `cic_org_list_req`: through `cic_org_list_ask_locked`
  - table `wp_cic_log`: an `org_list_asked` line, actor the Member
- Sends:
  - email `org_listing_request`: sent at once to `cic_notify_to( 'accounts' )`, after the lock
  - response `true or a WP_Error`: 503 `cic_org_busy`; 409 `cic_org_listed` or `cic_org_waiting`
- Assumes:
  - The caller has checked the person may change `$oid`; whether the organization is published is not checked here.

## `cic_org_list_ask_locked`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask_locked`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_list_ask_locked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

The check and the save of a request to be Listed, run while `cic_org_list_ask` holds the lock.

- Called by:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_ask`
- Reads:
  - post-meta `cic_org_listed`
  - post-meta `cic_org_list_req`
- Writes:
  - post-meta `cic_org_list_req`: `[ by => user id, at => time() ]`
- Sends:
  - response `true or a WP_Error`: 409 `cic_org_listed` or `cic_org_waiting`
- Assumes:
  - The caller holds the `org_list_<id>` lock.

## `cic_org_unlist`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_unlist` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

A Member takes their organization off the public page. It is no longer Listed at once, any waiting request goes, and Industry Relations is told.

- Runs when:
  - rest `POST /ci/v1/me/org/listing`: with `ask` `remove`
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_notify_to`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `the Member's account`: `display_name`, through `get_userdata`, for the email
  - post-meta `cic_org_listed`
- Writes:
  - other `org_list_<organization id>`: the lock, through `cic_lock` (5 seconds' wait); let go in `finally`
  - post-meta `cic_org_listed`: deleted
  - post-meta `cic_org_list_req`: deleted
  - transient `cic_site_data`: deleted, through `cic_bust_site_data`
  - table `wp_cic_log`: an `org_unlisted` line, actor the Member
- Sends:
  - email `org_unlisted`: sent at once to `cic_notify_to( 'accounts' )`, with the edit screen's link
  - response `true or a WP_Error`: 503 `cic_org_busy`; 409 `cic_org_not_listed`
- Assumes:
  - The caller has checked the person may change `$oid`.

Known quirks:

- **question, open** (`member-can-unlist-without-staff`, found batch 3 (Accounts)): CONTEXT.md says Members may ask to be Listed or removed and only staff decide, but cic_org_unlist lets a Member take a Listed organization off the page at once, with staff only told afterwards.

  It deletes the `cic_org_listed` and `cic_org_list_req` post meta, then emails `org_unlisted` to `cic_notify_to( 'accounts' )`. Either CONTEXT.md should say removal needs no decision, or the code differs from the intended rule. The tour describes what the code does.

  Evidence: CONTEXT.md, Listed: "Members may ask to be listed or removed; only staff decide." careers-industry-core/inc/accounts/org-public.php, cic_org_unlist's docblock: "A Member takes the organization off the page: unlisted at once, any waiting request removed, staff told."

## `cic_org_list_decide`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_list_decide` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Staff approve or decline a waiting request to be Listed. Approving lists the organization now, and is refused while it isn't published. The Member who asked is emailed.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_blocked`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_email_note`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_page_url`
  - `careers-industry-core/inc/accounts/signin.php#cic_account_url`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_set_listed`
- Reads:
  - post `ci_org`: its post type, its status (through `cic_org_list_blocked`) and its title
  - post-meta `cic_org_list_req`: only on a `ci_org` post
  - post-meta `cic_org_listed`
  - other `the requester's account`: `user_email`, `first_name` and `display_name`, through `get_userdata` on the request's `by`
- Writes:
  - other `org_list_<organization id>`: the lock, through `cic_lock` (5 seconds' wait); let go in `finally`
  - post-meta `cic_org_list_req`: deleted
  - post-meta `cic_org_listed`: set to `time()` on approval, unless already set
  - transient `cic_site_data`: deleted, through `cic_bust_site_data`
  - table `wp_cic_log`: an `org_list_approved` or `org_list_declined` line, with the note
- Sends:
  - email `org_listing_approved`: sent at once to the requester's `user_email`, when the account still exists
  - email `org_listing_declined`: sent at once to the requester's `user_email`, when the account still exists
  - response `true or a WP_Error`: 503 `cic_org_busy`; `cic_acct` (no status) for no request waiting, or for approving an organization that is not published
- Assumes:
  - The caller has checked the person is staff.
  - Approving an organization that is already Listed still deletes the request and sends `org_listing_approved`.

## `cic_org_set_listed`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_set_listed`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_set_listed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Turns an Organization's Listed on or off, as staff do on its edit screen or with Bulk actions. Turning it on while a Member's request to be listed waits approves the request, which emails the Member, and is refused while the Organization isn't published.

- Runs when:
  - test `dev/checks.php`: the `listed:` checks, lifted and run with stand-ins
  - test `tests/e2e/specs/57-bulk-actions.spec.js`
- Calls:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_requests`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_blocked`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
- Called by:
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
- Reads:
  - post-meta `cic_org_listed`
  - post-meta `cic_org_list_req`: through `cic_org_list_requests`, only when turning it on
  - post `ci_org`: its status, through `cic_org_list_blocked`, when a request waits
- Writes:
  - post-meta `cic_org_listed`: deleted when off; set to `time()` when on and not set (through `cic_org_list_decide` when a request waits)
  - post-meta `cic_org_list_req`: deleted when on and no request waits for a decision, or by `cic_org_list_decide` when it approves one
  - transient `cic_site_data`: deleted when Listed changed, through `cic_bust_site_data` or `cic_org_list_decide`
  - table `wp_cic_log`: an `org_list_approved` line, through `cic_org_list_decide`
- Sends:
  - email `org_listing_approved`: through `cic_org_list_decide`, when it is turned on while a request waits and the Organization is published
  - response `true, false or a WP_Error`: `cic_org_list_blocked` (with `cic_org_list_blocked()`'s sentence), or `cic_org_list_decide`'s error
- Assumes:
  - The caller has checked the person may edit the Organization.
  - A request on an Organization past the first 200 that `cic_org_list_requests` reads isn't seen as waiting.

Known quirks:

- **bug, open** (`org-set-listed-misses-requests-past-200`, found bulk actions phase 1, docs close-out (2026-12-17)): Turning Listed on asks `cic_org_list_requests` whether a request waits, and that reads at most 200 Organizations with a request, so past 200 a waiting request is missed: the Organization is Listed at once (even a Draft) and the request deleted, with no approval email to the Member.

  `cic_org_list_requests` asks `get_posts` for 200 `ci_org` IDs with the meta `cic_org_list_req`, by ID, then drops those already Listed. An Organization past those 200 isn't in its answer, so `cic_org_set_listed( $oid, true )` takes the no-request branch: it deletes the request and sets `cic_org_listed`, without `cic_org_list_blocked` (a Draft is Listed) or `cic_org_list_decide` (no `org_listing_approved` email, no `org_list_approved` log line). Bulk actions' Turn Listed on asks the same list once (`cic_rel_bulk_route`), so `cic_rel_bulk_judge` doesn't skip such a Draft either. The limit was there before (the edit screen's tick read the same list); Bulk actions make it easier to reach. It only matters with more than 200 Organizations holding a request meta. Reading the one Organization's `cic_org_list_req` directly would avoid it.

  Evidence: careers-industry-core/inc/accounts/org-public.php#cic_org_list_requests (`'numberposts' => 200`), #cic_org_set_listed (`$waiting = ! $was && ! empty( cic_org_list_requests()[ $oid ] )`), careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org.

## `cic_org_set_strip`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_set_strip`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_set_strip` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Puts an Organization In the Strip, the logo strip on the public pages, or takes it out.

- Runs when:
  - test `dev/checks.php`: the `strip:` checks, lifted and run
- Calls:
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
- Called by:
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
- Reads:
  - post-meta `cic_org_strip`
- Writes:
  - post-meta `cic_org_strip`: 1, or deleted
  - transient `cic_site_data`: deleted when it changed, through `cic_bust_site_data`
- Assumes:
  - The caller has checked the person may edit the Organization.

## `cic_org_logo_remove`

- Id: `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_remove`
- Page: `/codebase/careers-industry-core/inc/accounts/org-public/#fn-cic_org_logo_remove` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/org-public.mdx`)

Removes an organization's logo. The picture itself is deleted too when this code made it and no other organization uses it.

- Runs when:
  - rest `POST /ci/v1/me/org/logo`: with `remove`
- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_logo_in_use`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `_thumbnail_id`
  - post-meta `cic_expo_logo`: on the old picture
  - table `wp_postmeta`: whether another post uses the picture, through `cic_expo_logo_in_use`
- Writes:
  - post-meta `_thumbnail_id`: deleted
  - post `attachment`: the old picture, deleted with `wp_delete_attachment` when marked `cic_expo_logo` and not used by another post
  - transient `cic_site_data`: deleted, through `cic_bust_site_data`
- Assumes:
  - The caller has checked the person may change `$oid`.
