# careers-industry-core/inc/pathways-admin.php

Site Content › Pathways, one staff screen for everything the public Pathways page shows, by major. Each Pathway in the page's order with Move up and Move down and its Role Titles; then the major's Industries. The lists the old menu items opened come here.

The public Pathways page shows, for each major, its Pathways with the Role Titles in each, then its Industries. Staff used to edit them from three menu items in Site Content, Pathways, Role Titles and Industries, each opening WordPress's own list of one post type. Since 15 December 2026 (step 3 of the admin's new menus) they have one screen instead: Site Content › Pathways.

Page: `/codebase/careers-industry-core/inc/pathways-admin/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways-admin.mdx`)

Documented: 12. With facts: 12.

## `cic_pw_admin_url`

- Id: `careers-industry-core/inc/pathways-admin.php#cic_pw_admin_url`
- Page: `/codebase/careers-industry-core/inc/pathways-admin/#fn-cic_pw_admin_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways-admin.mdx`)

Makes the screen's address for a major and a tab.

- Runs when:
  - admin `admin_post_cic_pathway_move`: this file's anonymous function: where Move up and Move down go back to
  - admin `admin_post_cic_pathways_similar_dismiss`: `pathways.php`'s anonymous function, when the browser sent no referer
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_content_page`
  - `careers-industry-core/inc/pathways-admin.php#cic_pathways_lists_moved`
  - `careers-industry-core/inc/pathways-admin.php#cic_pathways_page`

## `cic_pw_entries`

- Id: `careers-industry-core/inc/pathways-admin.php#cic_pw_entries`
- Page: `/codebase/careers-industry-core/inc/pathways-admin/#fn-cic_pw_entries` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways-admin.mdx`)

Reads every entry of one post type that isn't in the trash, in the public Pathways page's order: by Order, then by name.

- Runs when:
  - admin `admin_post_cic_pathway_move`: this file's anonymous function: every Pathway, for the new order and the old Order numbers
- Calls:
  - `careers-industry-core/inc/pathways.php#cic_pathway_name`
- Called by:
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_industries`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways_list`
- Reads:
  - post `ci_pathway, ci_role, ci_industry`: the one asked for, in `CIC_PW_STATUSES` (every status but the trash), with their `ci_major` terms
- Assumes:
  - Its order is the one `cic_pathway_groups` gives the public page: Order (`menu_order`), then the plain name.

## `cic_pw_pathways`

- Id: `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways`
- Page: `/codebase/careers-industry-core/inc/pathways-admin/#fn-cic_pw_pathways` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways-admin.mdx`)

Gives one major's Pathways, in order.

- Runs when:
  - admin `admin_post_cic_pathway_move`: this file's anonymous function: the major's Pathways
- Calls:
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_entries`
  - `careers-industry-core/inc/site-data.php#cic_majors_of`
- Called by:
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways_list`

## `cic_pw_move_order`

- Id: `careers-industry-core/inc/pathways-admin.php#cic_pw_move_order`
- Page: `/codebase/careers-industry-core/inc/pathways-admin/#fn-cic_pw_move_order` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways-admin.mdx`)

Works out the order of every Pathway after one moves a place up or down among its major's, without changing the other major's order.

- Runs when:
  - admin `admin_post_cic_pathway_move`: this file's anonymous function, for Move up and Move down
  - test `dev/checks.php`: the `pathways screen:` checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE.
  - `$mine` is in the same order as `$all`.

## `cic_pw_pill`

- Id: `careers-industry-core/inc/pathways-admin.php#cic_pw_pill`
- Page: `/codebase/careers-industry-core/inc/pathways-admin/#fn-cic_pw_pill` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways-admin.mdx`)

Makes a pill, a small rounded label, as a link when it is given an address.

- Called by:
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways_list`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_state`
- Assumes:
  - `$kind` is a class `admin-ui.css` gives a color, like `is-ok` or `is-warn`.

## `cic_pw_state`

- Id: `careers-industry-core/inc/pathways-admin.php#cic_pw_state`
- Page: `/codebase/careers-industry-core/inc/pathways-admin/#fn-cic_pw_state` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways-admin.mdx`)

Gives an orange pill naming an entry's state, like "Draft" or "Scheduled", when it isn't published, and nothing when it is.

- Calls:
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_pill`
- Called by:
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_industries`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways_list`
- Reads:
  - post `ci_pathway, ci_role, ci_industry`: the entry's status, and its label from `get_post_status_object`

## `cic_pw_edit_link`

- Id: `careers-industry-core/inc/pathways-admin.php#cic_pw_edit_link`
- Page: `/codebase/careers-industry-core/inc/pathways-admin/#fn-cic_pw_edit_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways-admin.mdx`)

Gives an entry's plain name as a link to its edit form, or the name alone when the person may not edit it.

- Calls:
  - `careers-industry-core/inc/pathways.php#cic_pathway_name`
- Called by:
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_industries`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways_list`
- Reads:
  - user-meta `wp_capabilities`: `get_edit_post_link` gives no address to someone who can't edit the entry

## `cic_pw_n`

- Id: `careers-industry-core/inc/pathways-admin.php#cic_pw_n`
- Page: `/codebase/careers-industry-core/inc/pathways-admin/#fn-cic_pw_n` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways-admin.mdx`)

Writes a number with the right word after it: "1 Role Title", "3 Role Titles".

- Called by:
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_industries`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways_list`
- Facts: checked, nothing to record.

## `cic_pathways_page`

- Id: `careers-industry-core/inc/pathways-admin.php#cic_pathways_page`
- Page: `/codebase/careers-industry-core/inc/pathways-admin/#fn-cic_pathways_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways-admin.mdx`)

Draws Site Content › Pathways: the title and Add buttons, the major switch, the two tabs, and the open tab's part.

- Runs when:
  - admin `Site Content › Pathways`: `admin.php?page=cic-pathways`, for `edit_posts`; added in `admin-menu.php`
- Calls:
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_admin_url`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_industries`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways_list`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `$_GET[major]`: `id` or `gd`; anything else is the first of `CIC_MAJORS`
  - request `$_GET[tab]`: `industries`, or the first tab
  - user-meta `wp_capabilities`: `edit_posts`, and each post type's `create_posts` for its Add button
- Sends:
  - output `HTML`: the screen

## `cic_pw_pathways_list`

- Id: `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways_list`
- Page: `/codebase/careers-industry-core/inc/pathways-admin/#fn-cic_pw_pathways_list` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways-admin.mdx`)

Draws the Pathways and Role Titles tab for one major: a count, each Pathway in order with Move up and Move down, its page, and its Role Titles behind Show Role Titles, then the Role Titles that are in no Pathway of this major.

- Calls:
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_pathways`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_entries`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_n`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_edit_link`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_state`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_pill`
  - `careers-industry-core/inc/pathways.php#cic_pathway_name`
  - `careers-industry-core/inc/site-data.php#cic_majors_of`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_url`
- Called by:
  - `careers-industry-core/inc/pathways-admin.php#cic_pathways_page`
- Reads:
  - post-meta `ci_pathway_gd, ci_pathway_id`: each Role Title's Pathway for each major
  - user-meta `wp_capabilities`: `edit_post` on each Pathway for its Move buttons; `ci_role`'s `create_posts` for the Add link
- Sends:
  - output `HTML`: the Pathways and Role Titles tab, with a Move form per Pathway posting to `admin-post.php?action=cic_pathway_move`
- Assumes:
  - `$major` is a key of `CIC_MAJORS`; `cic_pathways_page` has checked it.

## `cic_pw_industries`

- Id: `careers-industry-core/inc/pathways-admin.php#cic_pw_industries`
- Page: `/codebase/careers-industry-core/inc/pathways-admin/#fn-cic_pw_industries` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways-admin.mdx`)

Draws the Industries tab for one major: a count, a table of its Industries, and a line naming the Industries that have no major.

- Calls:
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_entries`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_n`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_edit_link`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_state`
  - `careers-industry-core/inc/site-data.php#cic_majors_of`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_url`
- Called by:
  - `careers-industry-core/inc/pathways-admin.php#cic_pathways_page`
- Reads:
  - post-meta `ci_blurb`: the one-line description
- Sends:
  - output `HTML`: the Industries tab
- Assumes:
  - `$major` is a key of `CIC_MAJORS`; `cic_pathways_page` has checked it.
  - There are two majors, so more than one is "Both".

## `cic_pathways_lists_moved`

- Id: `careers-industry-core/inc/pathways-admin.php#cic_pathways_lists_moved`
- Page: `/codebase/careers-industry-core/inc/pathways-admin/#fn-cic_pathways_lists_moved` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/pathways-admin.mdx`)

Sends the addresses the old Pathways, Role Titles and Industries menu items opened to Site Content › Pathways. With anything more in the address, the list opens as before.

- Runs when:
  - hook `load-edit.php`
- Calls:
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_admin_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `$_GET[post_type]`: `ci_pathway`, `ci_role` or `ci_industry`, and nothing else in the address
- Sends:
  - redirect `Site Content › Pathways`: the Industries tab for `ci_industry`
