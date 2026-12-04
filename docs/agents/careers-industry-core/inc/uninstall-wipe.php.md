# careers-industry-core/inc/uninstall-wipe.php

Removes everything the plugin stored, when staff delete the plugin with "Also delete all of its data" on. Its tables, posts, majors, roles, settings, scheduled tasks, private files folder and .htaccess rules.

This file removes the plugin's data from a site for good. It runs only when staff delete the plugin on the Plugins screen after ticking Also delete all of its data in Settings › Personal data.

Page: `/codebase/careers-industry-core/inc/uninstall-wipe/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/uninstall-wipe.mdx`)

Documented: 4. With facts: 4.

## `cic_wipe_private_dirs`

- Id: `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_private_dirs`
- Page: `/codebase/careers-industry-core/inc/uninstall-wipe/#fn-cic_wipe_private_dirs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/uninstall-wipe.mdx`)

Finds the private files folder this site used, the one holding students' resumes, portfolios and photos, but only if the folder carries this site's mark.

- Called by:
  - `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`
- Reads:
  - option `siteurl`: for the mark: `careers-industry-core ` and the md5 of the site address
  - option `cic_private_dir_used`: the folder `cic_private_dir` recorded
  - other `CIC_PRIVATE_DIR`: a constant in `wp-config.php`, looked at only when nothing was recorded
  - file `<folder>/.cic-private`: the mark file; a folder counts only when it is a real folder (not a link) and this file holds exactly the mark
- Assumes:
  - The mark is worked out here the same way as `cic_private_dir_mark` in `accounts/files.php`, written out again because the plugin's other files are not loaded while uninstalling.
  - With nothing recorded, the places tried are the ones `cic_private_dir` tries: `CIC_PRIVATE_DIR`, `cic-private` beside the WordPress folder, and `cic-private` in the uploads folder.

Known quirks:

- **question, open** (`wipe-private-dir-mark-tied-to-site-url`, found batch 4 (rest of the plugin)): The folder's mark includes an md5 of the site address, so after a site moves to a new address the mark no longer matches and "Also delete all of its data" silently leaves students' resumes, portfolios and photos on disk.

  Is this the intended trade-off (never delete a folder that might belong to another site)? If so, the wipe could report the kept folder (the dry run already returns `folders`), or files.php could rewrite the mark when the recorded folder's mark is this site's old one.

  Evidence: careers-industry-core/inc/uninstall-wipe.php:34 (mark from `get_option( 'siteurl' )`) and :46 (folder kept only when `.cic-private` equals the mark). careers-industry-core/inc/accounts/files.php:28-30 and :72-77: the mark file is written only when missing, so an old mark is never updated, and `cic_private_dir_used` is updated only when the mark matches.

## `cic_wipe_rmdir`

- Id: `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_rmdir`
- Page: `/codebase/careers-industry-core/inc/uninstall-wipe/#fn-cic_wipe_rmdir` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/uninstall-wipe.mdx`)

Deletes a folder and everything in it, without following a link out of it.

- Called by:
  - `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`
- Writes:
  - file `the given folder`: everything in it deleted, deepest first, then the folder; a link inside is deleted, never followed; errors are silenced
- Assumes:
  - The caller has checked that the folder is this site's (`cic_wipe_private_dirs`).
  - Returns `false` when the folder could not be read or removed.

## `cic_wipe_option_where`

- Id: `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_option_where`
- Page: `/codebase/careers-industry-core/inc/uninstall-wipe/#fn-cic_wipe_option_where` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/uninstall-wipe.mdx`)

Builds the part of a database query that picks out the plugin's options by name.

- Called by:
  - `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`
- Reads:
  - global `$wpdb`: to prepare each `LIKE` pattern in `CIC_WIPE_OPTION_LIKE`
- Assumes:
  - Changes nothing: gives the SQL text `option_name LIKE … OR …` for the plugin's options, its transients and the shared updater's site transients.

## `cic_uninstall_wipe`

- Id: `careers-industry-core/inc/uninstall-wipe.php#cic_uninstall_wipe`
- Page: `/codebase/careers-industry-core/inc/uninstall-wipe/#fn-cic_uninstall_wipe` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/uninstall-wipe.mdx`)

Removes all of the plugin's data, part by part. With `$dry` set, it removes nothing and lists what it would remove.

- Runs when:
  - call `careers-industry-core/uninstall.php`: when staff delete the plugin and `cic_uninstall_wipe` is on
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test-only `uninstall-dry` request, with `$dry` true (`tests/e2e/specs/16-privacy.spec.js`)
- Calls:
  - `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_option_where`
  - `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_private_dirs`
  - `careers-industry-core/inc/uninstall-wipe.php#cic_wipe_rmdir`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `SHOW TABLES`: which of `CIC_WIPE_TABLES` (with the site's prefix) exist
  - option `cic_policy_pages`: the IDs of the Privacy Notice and Terms of Use pages
  - table `wp_posts`: how many posts of `CIC_WIPE_POST_TYPES` there are
  - table `wp_term_taxonomy`: the `ci_major` rows
  - other `roles`: which of `CIC_WIPE_ROLES` exist (`get_role`), and the users with each
  - table `wp_usermeta`: how many keys start with `cic_`
  - table `wp_options`: how many rows match `cic_wipe_option_where`
- Writes:
  - table `wp_cic_* (CIC_WIPE_TABLES)`: each that exists, dropped
  - table `wp_posts, wp_postmeta, wp_term_relationships`: every post of `CIC_WIPE_POST_TYPES` and every revision of one, with their meta and term links, deleted with SQL; attachments stay
  - post-meta `_ci_snapshot_info, _ci_snapshot, _ci_conv_before`: deleted from every post (`CIC_WIPE_PAGE_META`)
  - post `page`: each page in `cic_policy_pages`, deleted for good with `wp_delete_post`
  - table `wp_term_relationships, wp_term_taxonomy, wp_terms, wp_termmeta`: the `ci_major` taxonomy; a term or its meta only when no other taxonomy uses the term
  - user-meta `wp_capabilities`: the plugin's roles taken off each user, 200 at a time; a user left with no role becomes a Subscriber
  - option `wp_user_roles`: the plugin's roles removed, and `CIC_WIPE_CAPS` taken from the Administrator role
  - user-meta `cic_%`: every key starting with `cic_`, deleted
  - option `cic_%`: every option starting with `cic_`, the `cic_` transients and the updater's `ci_gh_` site transients, deleted; then the object cache is flushed
  - option `cron`: every hook in `CIC_WIPE_CRON` cleared
  - file `the private files folder`: only this site's, by its mark, through `cic_wipe_rmdir`
  - file `.htaccess`: the `Careers & Industry` block emptied with `insert_with_markers`, when the file exists and can be written
- Assumes:
  - The plugin's other files are not loaded: its post types and the `ci_major` taxonomy are not registered, so posts and terms are deleted with direct SQL.
  - With `$dry` true nothing changes: it gives back what would go (`tables`, `posts`, `post_types`, `pages`, `terms`, `roles`, `user_meta`, `options`, `folders`).
  - The table prefix is the current site's (`$wpdb->prefix`); a multisite network's other sites are not visited.

Known quirks:

- **comment-mismatch, open** (`wipe-comment-says-attachments-go`, found batch 4 (rest of the plugin)): The comment says revisions and attachments of the plugin's posts are deleted with them, but the query takes only revisions, so attachments (an Event's photo, for example) stay in the Media Library after a full wipe.

  Either the comment (and README) should say attachments stay, or the query should also take `post_type = 'attachment'` children (and their files on disk, which a direct SQL delete would not remove).

  Evidence: careers-industry-core/inc/uninstall-wipe.php:109-110: comment "revisions and attachments of these posts go too (their parent)"; the query is `post_type IN ($types) OR post_parent IN (SELECT ID … WHERE post_type IN ($types)) AND post_type = 'revision'`. AND binds tighter than OR, so a child counts only when it is a revision. careers-industry-core/README.md (Personal data and uninstalling) also says the posts are removed without mentioning that their uploads stay.
- **bug, open** (`wipe-deletes-adopted-policy-pages`, found batch 4 (rest of the plugin)): The wipe permanently deletes every page in `cic_policy_pages`, which can include a Privacy Notice or Terms of Use page staff made themselves before activating the plugin, though the file header and README.md say the site's pages are not removed.

  On a site that already had `/privacy-notice/` or `/terms-of-use/`, the plugin adopts that page, and deleting the plugin with its data then force-deletes the site's own page (no Trash). The Settings › Personal data description does name "the policy pages".

  Evidence: careers-industry-core/inc/uninstall-wipe.php:7-8 (header: "Not removed: … the site's pages"), :102 ("the policy pages it created"), :104 and :115-117 (`wp_delete_post( $id, true )` for each ID in `cic_policy_pages`). careers-industry-core/inc/accounts/policies.php:46-49: `cic_policy_pages_install` records an existing page found by `get_page_by_path( 'privacy-notice' | 'terms-of-use' )` instead of creating one. README.md (Personal data and uninstalling): "User accounts and the site's pages stay."
- **dead-code, open** (`wipe-clean-post-cache-zero-no-op`, found batch 4 (rest of the plugin)): `clean_post_cache( 0 )` clears nothing: WordPress's `clean_post_cache` looks the post up with `get_post`, and ID 0 names no post (with no global post while uninstalling), so it returns at once.

  Harmless, but the line suggests the post cache is cleared there. It could be removed, relying on the later `wp_cache_flush()`.

  Evidence: careers-industry-core/inc/uninstall-wipe.php:118. The object cache is emptied anyway by `wp_cache_flush()` at :174.
- **comment-mismatch, open** (`wipe-header-says-direct-queries-for-roles`, found batch 4 (rest of the plugin)): The file header says posts, terms and roles are removed with direct queries; roles are removed with WordPress's own `remove_role`, `WP_User::remove_role` and `WP_Role::remove_cap`, and the policy pages with `wp_delete_post`.

  Evidence: careers-industry-core/inc/uninstall-wipe.php:4-5 ("posts, terms and roles are removed with direct queries") vs :140-163 (get_users / remove_role / remove_cap) and :115-117 (wp_delete_post).
