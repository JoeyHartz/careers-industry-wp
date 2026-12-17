# careers-industry-core/inc/site-data.php

Everything the theme's pages need from the plugin's collections and settings, gathered in one place, shaped for the browser, and kept as a saved copy for 12 hours.

The public pages show things staff keep in the plugin: the two majors, the Pathways with their Role Titles, the Industries, the Listed Organizations, the Public Alumni Profiles, the student portfolios, and the contact form's topics. This file gathers all of that into one array, the site data, in the shape the theme's JavaScript reads.

Page: `/codebase/careers-industry-core/inc/site-data/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/site-data.mdx`)

Documented: 5. With facts: 5.

## `cic_bust_site_data`

- Id: `careers-industry-core/inc/site-data.php#cic_bust_site_data`
- Page: `/codebase/careers-industry-core/inc/site-data/#fn-cic_bust_site_data` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/site-data.mdx`)

Throws away the saved copy of the site data, so the next page visit builds it again from what is saved now.

- Runs when:
  - hook `edited_ci_major`: registered in collections.php
- Called by:
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo_remove`
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo_store`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_run`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_decide`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_remove`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_logo_store`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_save_details`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_set_listed`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_set_strip`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_unlist`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
  - `careers-industry-core/inc/pathways.php#cic_pathways_convert`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_set`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
  - `careers-industry-core/inc/seed.php#cic_seed_all`
- Writes:
  - transient `cic_site_data`: deleted
- Sends:
  - event `delete_transient_cic_site_data`: fired by WordPress's `delete_transient`; `expo/expos.php` clears `cic_expo_front` on it

## `cic_thumb`

- Id: `careers-industry-core/inc/site-data.php#cic_thumb`
- Page: `/codebase/careers-industry-core/inc/site-data/#fn-cic_thumb` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/site-data.mdx`)

Gives the address of a post's featured image at a chosen size, or an empty string when it has none.

- Called by:
  - `careers-industry-core/inc/site-data.php#cic_site_data`
- Reads:
  - post-meta `_thumbnail_id`: through `get_the_post_thumbnail_url`
- Assumes:
  - Gives an empty string when the post has no featured image.

## `cic_majors_of`

- Id: `careers-industry-core/inc/site-data.php#cic_majors_of`
- Page: `/codebase/careers-industry-core/inc/site-data/#fn-cic_majors_of` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/site-data.mdx`)

Says which of the two majors a collection entry belongs to, as their slugs: `[ 'gd' ]`, `[ 'id' ]`, both, or none.

- Called by:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_options`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_legacy_entries`
  - `careers-industry-core/inc/collections.php#cic_clean_field`
  - `careers-industry-core/inc/collections.php#cic_pick_options`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_industries`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways_list`
  - `careers-industry-core/inc/pathways.php#cic_pathways_convert`
  - `careers-industry-core/inc/seed.php#cic_seed_post`
  - `careers-industry-core/inc/site-data.php#cic_site_data`
- Reads:
  - other `ci_major terms of the post`: from the term cache `cic_q` filled
- Assumes:
  - Only slugs that are keys of `CIC_MAJORS` are kept, in the terms' order.

## `cic_q`

- Id: `careers-industry-core/inc/site-data.php#cic_q`
- Page: `/codebase/careers-industry-core/inc/site-data/#fn-cic_q` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/site-data.mdx`)

Gets every published entry of one collection, in the order staff set and then by title, with their featured images loaded at once.

- Called by:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_options`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
  - `careers-industry-core/inc/site-data.php#cic_site_data`
- Reads:
  - post `$pt`: every published post, by menu order then title
  - post-meta `_thumbnail_id`: and the images, in one query, when the type has featured images
- Assumes:
  - No limit on how many posts it reads.

## `cic_site_data`

- Id: `careers-industry-core/inc/site-data.php#cic_site_data`
- Page: `/codebase/careers-industry-core/inc/site-data/#fn-cic_site_data` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/site-data.mdx`)

Hands the theme everything it shows from the plugin's collections and settings, from the saved copy when there is a good one, and builds and saves it again when there isn't.

- Calls:
  - `careers-industry-core/inc/site-data.php#cic_q`
  - `careers-industry-core/inc/site-data.php#cic_majors_of`
  - `careers-industry-core/inc/site-data.php#cic_thumb`
  - `careers-industry-core/inc/pathways.php#cic_pathway_name`
  - `careers-industry-core/inc/pathways.php#cic_pathway_groups`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_public_lists`
  - `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_options`
  - `careers-industry-core/inc/contact.php#cic_interests`
  - `careers-industry-core/inc/contact.php#cic_interest_map`
  - `careers-industry-core/inc/contact.php#cic_site_opts`
- Called by:
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - transient `cic_site_data`
  - other `ci_major terms and their description`: one per key of `CIC_MAJORS`
  - other `term meta ci_degree`: BFA when empty
  - post `ci_industry, ci_pathway, ci_role, ci_portfolio`: published, through `cic_q`
  - post-meta `ci_pathway_<major>`: each Role Title's Pathway per major
  - post-meta `ci_grad_year, ci_url, ci_format, ci_length, ci_focus`: each portfolio
  - option `cic_pathways_v`
- Writes:
  - transient `cic_site_data`: 12 hours, stamped with the plugin version, only when `cic_pathways_v` is 1
- Assumes:
  - A cached copy from another plugin version counts as no cache.
  - While Pathways are still being converted (`cic_pathways_v` not 1), the data is built and handed back but not cached.
