# careers-industry-core/inc/pathways.php

Pathways as records of their own. How the Pathways page groups Role Titles under them, the one-time change from the old typed labels, and the rule that a Pathway with Role Titles can't be deleted.

A Pathway is a kind of design work, like "Brand & identity". Staff keep each one as an entry of the post type `ci_pathway`, and each Role Title points at its Pathway with one piece of post meta per major: `ci_pathway_gd` for Graphic Design and `ci_pathway_id` for Industrial Design. The value is the Pathway's ID. The name is easy to misread: `ci_pathway_id` is the Pathway for Industrial Design, not "the Pathway's ID".

Page: `/codebase/careers-industry-core/inc/pathways/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways.mdx`)

Documented: 8. With facts: 8.

## `cic_pathway_key`

- Id: `careers-industry-core/inc/pathways.php#cic_pathway_key`
- Page: `/codebase/careers-industry-core/inc/pathways/#fn-cic_pathway_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways.mdx`)

Turns a label into the form that decides whether two labels are the same Pathway: capitals and extra spaces don't count.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/pathways.php#cic_pathway_plan`
  - `careers-industry-core/inc/pathways.php#cic_pathway_similar`
  - `careers-industry-core/inc/pathways.php#cic_pathways_convert`
- Assumes:
  - PURE. Every run of white space becomes one space, the ends are trimmed, and the rest is lowercased with `mb_strtolower`.

## `cic_pathway_name`

- Id: `careers-industry-core/inc/pathways.php#cic_pathway_name`
- Page: `/codebase/careers-industry-core/inc/pathways/#fn-cic_pathway_name` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways.mdx`)

Gives a Pathway's name as plain text, turning codes like `&amp;` back into the characters they stand for.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test-only routes that report Pathways and Role Titles
- Called by:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_options`
  - `careers-industry-core/inc/collections.php#cic_render_field`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_settle`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_edit_link`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_entries`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways_list`
  - `careers-industry-core/inc/pathways.php#cic_pathways_convert`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
  - `careers-industry-core/inc/site-data.php#cic_site_data`
- Assumes:
  - PURE. It decodes every HTML entity, so a title stored as `Brand &amp; identity` comes back as `Brand & identity`.

## `cic_pathway_plan`

- Id: `careers-industry-core/inc/pathways.php#cic_pathway_plan`
- Page: `/codebase/careers-industry-core/inc/pathways/#fn-cic_pathway_plan` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways.mdx`)

Works out, from Role Titles' labels, which Pathways are needed, in what order and in which majors, and which Pathway each Role Title points at.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks, on made-up Role Titles and on `data/pathways.json`
- Calls:
  - `careers-industry-core/inc/pathways.php#cic_pathway_key`
- Called by:
  - `careers-industry-core/inc/pathways.php#cic_pathways_convert`
  - `careers-industry-core/inc/seed.php#cic_seed_pathways`
- Assumes:
  - PURE. `$roles` comes in the order the Pathways page shows them, and `$majors` in the order of `CIC_MAJORS`.
  - Where two majors' orders can't both be kept, the earlier major's wins.

## `cic_pathway_similar`

- Id: `careers-industry-core/inc/pathways.php#cic_pathway_similar`
- Page: `/codebase/careers-industry-core/inc/pathways/#fn-cic_pathway_similar` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways.mdx`)

Finds pairs of Pathway names that are nearly the same but not the same Pathway, which are likely typos for staff to look at.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/pathways.php#cic_pathway_key`
- Called by:
  - `careers-industry-core/inc/pathways.php#cic_pathways_convert`
- Assumes:
  - PURE. Two names are a pair when PHP's `similar_text` rates their keys 85% alike or more and the keys differ.

## `cic_pathway_groups`

- Id: `careers-industry-core/inc/pathways.php#cic_pathway_groups`
- Page: `/codebase/careers-industry-core/inc/pathways/#fn-cic_pathway_groups` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways.mdx`)

Builds one major's part of the Pathways page: each of its Pathways, in order, with the Role Titles in it.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/site-data.php#cic_site_data`
- Assumes:
  - PURE. `$roles` comes in the page's order; a Pathway with no Role Title for this major is left out.

## `cic_pathways_convert`

- Id: `careers-industry-core/inc/pathways.php#cic_pathways_convert`
- Page: `/codebase/careers-industry-core/inc/pathways/#fn-cic_pathways_convert` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways.mdx`)

Once, on a site from before Pathways were records: turns every Role Title's typed labels into Pathways, points each Role Title at its own, and deletes the labels.

- Runs when:
  - hook `init`: priority 30, after the collections (10) and the majors (20); every request, until the option `cic_pathways_v` is `'1'`
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test-only route `POST /ci-e2e/v1/pathways-convert`
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/pathways.php#cic_pathway_plan`
  - `careers-industry-core/inc/pathways.php#cic_pathway_key`
  - `careers-industry-core/inc/pathways.php#cic_pathway_name`
  - `careers-industry-core/inc/site-data.php#cic_majors_of`
  - `careers-industry-core/inc/collections.php#cic_role_sync_majors`
  - `careers-industry-core/inc/pathways.php#cic_pathway_similar`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_pathways_v`: read twice: once as the request found it, and again after the lock, with the object cache's copy deleted
  - post `ci_role`: every Role Title in any state, the trash included, by order then title
  - post-meta `ci_area_<major key>`: the old typed label, `ci_area_id` and `ci_area_gd`
  - post `ci_pathway`: the published ones, oldest first, to reuse one with the same name; then every one not in the trash, for the similar names
  - post-meta `ci_pathway_<major key>`: read back after each save, to see that it was stored
- Writes:
  - post `ci_pathway`: a new published Pathway for each name no published one has, with the planned order as `menu_order`
  - other `ci_major`: each Pathway's Major terms, added to the ones it had
  - post-meta `ci_pathway_<major key>`: each Role Title's Pathway for each major
  - post-meta `ci_area_<major key>`: deleted once converted (or when empty)
  - option `cic_pathways_similar`: the pairs of similar names, not autoloaded; deleted when there are none
  - option `cic_pathways_v`: `'1'`, autoloaded, only when nothing failed
  - transient `cic_site_data`: deleted through `cic_bust_site_data`, whenever the lock was taken
  - other `the `pathways_convert` lock`: taken without waiting, through `cic_lock`, and let go at the end
- Assumes:
  - The post type `ci_pathway` is registered (it checks, and does nothing when it is not).
  - A run that fails leaves `cic_pathways_v` unset, so the whole run repeats on the next request.

Known quirks:

- **performance, open** (`pathways-convert-retries-every-request`, found batch 4 (rest of the plugin)): A conversion that can't finish runs again in full on every request (front-end visits included), clears the saved site data each time, and leaves `cic_site_data` unable to cache, with nothing telling staff.

  When `$failed` is set (a `wp_insert_post` failure at line 222, or a `ci_pathway_<major>` value the field's cleaning refuses at line 239), `cic_pathways_v` is never set (lines 249-273). The function is on `init` (line 278), so every later request takes the lock, reads every Role Title and Pathway, retries, and calls `cic_bust_site_data()` unconditionally (line 274). `cic_site_data` only saves its transient when `cic_pathways_v === '1'` (site-data.php:138), so the whole site data is also rebuilt every time it is asked for. A failure that keeps happening (for example a value the `pick` cleaning always refuses) would make this permanent, and the only signal is the `done: false` it returns, which nothing but the test route in tests/e2e/mu-plugins/ci-e2e.php reads.

  Evidence: careers-industry-core/inc/pathways.php:154, 222-224, 239-241, 249, 274, 278; careers-industry-core/inc/site-data.php:138

## `cic_pathway_role_count`

- Id: `careers-industry-core/inc/pathways.php#cic_pathway_role_count`
- Page: `/codebase/careers-industry-core/inc/pathways/#fn-cic_pathway_role_count` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways.mdx`)

Counts the Role Titles that point at a Pathway, in either major, not counting those in the trash.

- Runs when:
  - hook `manage_ci_pathway_posts_custom_column`: `collections.php`'s anonymous function, for the Role Titles column of the Pathways list
- Called by:
  - `careers-industry-core/inc/pathways.php#cic_pathway_in_use`
- Reads:
  - post `ci_role`: published, scheduled, draft, pending and private: not the trash
  - post-meta `ci_pathway_<major key>`: a Role Title counts when either major's value is the Pathway's ID

## `cic_pathway_in_use`

- Id: `careers-industry-core/inc/pathways.php#cic_pathway_in_use`
- Page: `/codebase/careers-industry-core/inc/pathways/#fn-cic_pathway_in_use` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways.mdx`)

Says why a Pathway can't be trashed or deleted yet, or gives an empty string when it can: Role Titles would be left pointing at nothing.

- Runs when:
  - filter `pre_trash_post`: this file's anonymous function: a non-empty answer stops the trash (`wp_die` with 409 in wp-admin, `false` elsewhere)
  - filter `pre_delete_post`: this file's anonymous function, as for `pre_trash_post`
  - filter `post_row_actions`: this file's anonymous function: a non-empty answer removes the Trash and Delete links
- Calls:
  - `careers-industry-core/inc/pathways.php#cic_pathway_role_count`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_pathway`: the post it is given; any other post type gets `''`
