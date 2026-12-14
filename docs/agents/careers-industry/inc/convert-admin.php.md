# careers-industry/inc/convert-admin.php

The Site Content › Convert pages screen. Preview a page made of sections as ordinary blocks, convert one page or all of them, and put a page back the way it was.

The page converter in `convert.php` can write a page made of the theme's sections as ordinary blocks. This file gives staff the screen that uses it, under Site Content › Convert pages in the dashboard. It offers three things:

Page: `/codebase/careers-industry/inc/convert-admin/` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-admin.mdx`)

Documented: 11. With facts: 11.

## `ci_conv_before_posts`

- Id: `careers-industry/inc/convert-admin.php#ci_conv_before_posts`
- Page: `/codebase/careers-industry/inc/convert-admin/#fn-ci_conv_before_posts` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-admin.mdx`)

Finds the IDs of the private posts that keep a page's content from before it was converted, newest first.

- Runs when:
  - test `dev/checks.php`: lifted and run against a stand-in `$wpdb` (Q32)
- Called by:
  - `careers-industry/inc/convert-admin.php#ci_conv_before_delete`
  - `careers-industry/inc/convert-admin.php#ci_conv_before_put`
- Reads:
  - table `wp_posts`: IDs of `ci_conv_before` posts whose `post_parent` is the page, newest first

## `ci_conv_before_get`

- Id: `careers-industry/inc/convert-admin.php#ci_conv_before_get`
- Page: `/codebase/careers-industry/inc/convert-admin/#fn-ci_conv_before_get` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-admin.mdx`)

Reads the content a page had before it was converted, or nothing. Content an older version kept in post meta is moved to its own post as it is read.

- Runs when:
  - test `dev/checks.php`: lifted and run against a stand-in `$wpdb` (Q32)
- Calls:
  - `careers-industry/inc/convert-admin.php#ci_conv_before_put`
- Called by:
  - `careers-industry/inc/convert-admin.php#ci_conv_restore`
- Reads:
  - table `wp_posts`: the newest `ci_conv_before` post's `post_content` under the page
  - post-meta `_ci_conv_before`: the old place, read only when no post has content
- Writes:
  - post `ci_conv_before`: through `ci_conv_before_put`, when the content was found in post meta
  - post-meta `_ci_conv_before`: deleted once moved, through `ci_conv_before_put`
- Assumes:
  - The caller has checked that the person may edit the page: reading can write.

## `ci_conv_before_put`

- Id: `careers-industry/inc/convert-admin.php#ci_conv_before_put`
- Page: `/codebase/careers-industry/inc/convert-admin/#fn-ci_conv_before_put` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-admin.mdx`)

Keeps a page's content from before it was converted in a private post under the page, exactly as it was, and removes any older copies.

- Runs when:
  - test `dev/checks.php`: lifted and run against a stand-in `$wpdb` (Q32)
- Calls:
  - `careers-industry/inc/convert-admin.php#ci_conv_before_posts`
- Called by:
  - `careers-industry/inc/convert-admin.php#ci_conv_apply`
  - `careers-industry/inc/convert-admin.php#ci_conv_before_get`
- Reads:
  - table `wp_posts`: the page's existing `ci_conv_before` posts
- Writes:
  - post `ci_conv_before`: a private post under the page, titled `Page <id> before conversion`, made when none exists
  - table `wp_posts`: `post_content` of that post, written directly with `$wpdb->update` so no content filter runs
  - post `ci_conv_before`: older ones for the same page deleted for good
  - post-meta `_ci_conv_before`: deleted
- Assumes:
  - Returns `false` when the post can't be made or written; the older posts and the meta are then left as they were.

## `ci_conv_before_delete`

- Id: `careers-industry/inc/convert-admin.php#ci_conv_before_delete`
- Page: `/codebase/careers-industry/inc/convert-admin/#fn-ci_conv_before_delete` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-admin.mdx`)

Removes a page's kept content from before it was converted: every private post for it, and the old post meta.

- Runs when:
  - hook `before_delete_post`: this file's anonymous function, for a page only
  - test `dev/checks.php`: lifted and run against a stand-in `$wpdb` (Q32)
- Calls:
  - `careers-industry/inc/convert-admin.php#ci_conv_before_posts`
- Called by:
  - `careers-industry/inc/convert-admin.php#ci_conv_restore`
- Writes:
  - post `ci_conv_before`: every one under the page, deleted for good
  - post-meta `_ci_conv_before`: deleted

## `ci_conv_can`

- Id: `careers-industry/inc/convert-admin.php#ci_conv_can`
- Page: `/codebase/careers-industry/inc/convert-admin/#fn-ci_conv_can` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-admin.mdx`)

Says whether a page can be converted: it is made only of sections, or it is built from blocks but still holds whole sections that can now become blocks.

- Runs when:
  - hook `wp`: the Preview's anonymous function, priority 1
- Calls:
  - `careers-industry/inc/sections.php#ci_is_section_page`
  - `careers-industry/inc/convert.php#ci_conv_page`
- Called by:
  - `careers-industry/inc/convert-admin.php#ci_conv_apply`
  - `careers-industry/inc/convert-admin.php#ci_conv_candidates`
- Reads:
  - post `page`: its content
- Assumes:
  - For a page built from blocks it runs the whole conversion to answer.

## `ci_conv_candidates`

- Id: `careers-industry/inc/convert-admin.php#ci_conv_candidates`
- Page: `/codebase/careers-industry/inc/convert-admin/#fn-ci_conv_candidates` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-admin.mdx`)

Sorts the site's pages into two lists: the ones that can be converted, and the ones already converted.

- Runs when:
  - admin `admin_post_ci_convert`: for `all` and `restore_all`; it is called on every press
- Calls:
  - `careers-industry/inc/convert-admin.php#ci_conv_can`
- Called by:
  - `careers-industry/inc/convert-admin.php#ci_conv_screen`
- Reads:
  - post `page`: every page that is `publish`, `private` or `draft` (`get_pages`)
  - post-meta `_ci_conv_from`: marks a converted page
- Assumes:
  - A page can be in both lists. Pending and scheduled pages are never listed.

## `ci_conv_preview_url`

- Id: `careers-industry/inc/convert-admin.php#ci_conv_preview_url`
- Page: `/codebase/careers-industry/inc/convert-admin/#fn-ci_conv_preview_url` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-admin.mdx`)

Makes the address of a page's Preview: the page's own address, with a nonce that only works for this person and this page.

- Called by:
  - `careers-industry/inc/convert-admin.php#ci_conv_screen`
- Reads:
  - post `page`: its status and permalink
- Assumes:
  - The nonce action is `ci_conv_preview_<id>`, checked by `ci_conv_preview_request`; an unpublished page gets `preview=true` too.

## `ci_conv_preview_request`

- Id: `careers-industry/inc/convert-admin.php#ci_conv_preview_request`
- Page: `/codebase/careers-industry/inc/convert-admin/#fn-ci_conv_preview_request` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-admin.mdx`)

Says which page this request is a Preview of, or 0: only for a page the person may edit, with the right nonce.

- Runs when:
  - hook `wp`: this file's anonymous function, priority 1
  - hook `wp_footer`: this file's anonymous function, priority 2, to print the preview note
- Called by:
  - `careers-industry/inc/sections.php#ci_page_blocks`
- Reads:
  - request `ci_conv_preview`: the nonce, from `$_GET`
- Assumes:
  - The answer is kept for the whole request (`static`), so it must be asked after WordPress has found the page (`is_singular`, `get_queried_object_id`).
  - Only someone who can `edit_page` that page, with a valid nonce, gets a non-zero answer.

## `ci_conv_apply`

- Id: `careers-industry/inc/convert-admin.php#ci_conv_apply`
- Page: `/codebase/careers-industry/inc/convert-admin/#fn-ci_conv_apply` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-admin.mdx`)

Converts one page: saves its converted blocks as its content, after keeping the version from before as a revision and in a private post.

- Runs when:
  - admin `admin_post_ci_convert`: `do` = `convert` (or anything but the restores) for one page, or `all`
  - test `tests/e2e/specs/15-convert.spec.js`: presses Convert for one page, and Convert all
- Calls:
  - `careers-industry/inc/convert-admin.php#ci_conv_can`
  - `careers-industry/inc/shared-text.php#ci_shared_freeze`
  - `careers-industry/inc/convert.php#ci_conv_page`
  - `careers-industry/inc/convert-admin.php#ci_conv_before_put`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `page`: the page and its latest revision
- Writes:
  - option `ci_shared_frozen`: through `ci_shared_freeze`, before the revision check, so even when the page is then not converted
  - post-meta `_ci_blocks_cache`: through `ci_shared_freeze` (which reads the page with `ci_page_blocks`), for a page that owns shared wording, when its saved copy is out of date
  - post `revision`: `wp_save_post_revision` of the page as it was
  - post `page`: its `post_content`, the converted blocks (`wp_update_post`)
  - post-meta `_ci_conv_from`: the revision's ID
  - post `ci_conv_before`: the content from before, through `ci_conv_before_put`
- Assumes:
  - The handler has checked `edit_pages` and the nonce; this checks `edit_page` for the page.
  - A failure of `ci_conv_before_put` is not checked: the page is still reported converted, and Restore falls back to the revision.

Known quirks:

- **question, open** (`conv-apply-freezes-before-save`, found batch 5 (theme PHP)): `ci_shared_freeze` writes `ci_shared_frozen` before the revision check and the save, so a page that then isn't converted still leaves its shared wording frozen; and a failed `ci_conv_before_put` still reports the page converted.

  If no revision can be kept (revisions turned off) or `wp_update_post` fails, `ci_conv_apply` returns an error, but the option already holds the frozen copy of the page's shared wording. While the owner section is still on its page `ci_shared_text` ignores the frozen copy, so nothing shows at once; but if staff later edit that wording and then remove the owner section by hand (not through Convert), the stale frozen wording shows on the pages that borrow it, until Restore of that page or a later successful Convert rewrites it. Moving the freeze after the successful save would avoid that. Also, the result of `ci_conv_before_put` is not checked, so a failed keep still reports the page converted (Restore then falls back to the revision).

  Evidence: careers-industry/inc/convert-admin.php:201-204, 206-229, 231; careers-industry/inc/shared-text.php:34-61, 69-84.

## `ci_conv_restore`

- Id: `careers-industry/inc/convert-admin.php#ci_conv_restore`
- Page: `/codebase/careers-industry/inc/convert-admin/#fn-ci_conv_restore` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-admin.mdx`)

Puts a converted page back the way it was before, from the kept content or, failing that, its revision.

- Runs when:
  - admin `admin_post_ci_convert`: `do` = `restore` or `restore_all`
  - test `tests/e2e/specs/15-convert.spec.js`: presses Restore for one page, and Restore all
- Calls:
  - `careers-industry/inc/convert-admin.php#ci_conv_before_get`
  - `careers-industry/inc/convert-admin.php#ci_conv_before_delete`
  - `careers-industry/inc/menus.php#ci_view_for_page`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `_ci_conv_from`
  - post `ci_conv_before`: through `ci_conv_before_get`
  - post `revision`: its parent, and the revision itself when no content was kept
  - option `ci_shared_frozen`
  - global `CI_SHARED_TEXT`
- Writes:
  - post `page`: its `post_content`, from the kept content (`wp_update_post`) or the revision (`wp_restore_post_revision`)
  - post-meta `_ci_conv_from`: deleted
  - post `ci_conv_before`: deleted, through `ci_conv_before_delete`
  - option `ci_shared_frozen`: entries this page's view owns removed; saved with autoload on
- Assumes:
  - A person who can't edit the page is told "There’s no version to put back.", the same as when there is none.
  - The kept content wins over the revision.

Known quirks:

- **text-mismatch, open** (`conv-restore-no-permission-message`, found batch 5 (theme PHP)): When the person can't edit the page, Restore answers "There’s no version to put back.", the same words as when nothing was kept, so staff are told the wrong reason.

  The capability check is the first thing `ci_conv_restore` does, and its message is the one used for the no-revision case further down. `ci_conv_apply` answers "You can’t edit this page." for the same check. The screen shows the message as an error notice after the page's title.

  Evidence: careers-industry/inc/convert-admin.php:235-237, 251-252; compare 198-200; 287, 322-324.

## `ci_conv_screen`

- Id: `careers-industry/inc/convert-admin.php#ci_conv_screen`
- Page: `/codebase/careers-industry/inc/convert-admin/#fn-ci_conv_screen` (`docs/site/src/content/docs/codebase/careers-industry/inc/convert-admin.mdx`)

Draws Site Content › Convert pages: the message from the last button pressed, the pages to convert with what each would become, and the pages already converted.

- Runs when:
  - admin `Site Content › Convert pages`: `admin.php?page=ci-convert`, added at `admin_menu` for `edit_pages`
- Calls:
  - `careers-industry/inc/convert-admin.php#ci_conv_candidates`
  - `careers-industry/inc/sections.php#ci_sections_json`
  - `careers-industry/inc/convert.php#ci_conv_page`
  - `careers-industry/inc/convert-admin.php#ci_conv_preview_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - transient `ci_conv_msg_<user id>`: `[ do, count, errors ]` left by the handler
  - file `careers-industry/inc/site-text.json`: section names, through `ci_sections_json`
- Writes:
  - transient `ci_conv_msg_<user id>`: deleted once read
- Sends:
  - output `the Convert pages screen`: message, To convert table with Preview and Convert, Converted table with Edit, View and Restore; each button its own form to `admin-post.php` with the nonce `ci_convert`
- Assumes:
  - It runs `ci_conv_page` for every page in the to-do list each time it is drawn (after `ci_conv_candidates` has already run it for pages built from blocks).

Known quirks:

- **performance, open** (`conv-screen-runs-every-conversion`, found batch 5 (theme PHP)): Opening Convert pages runs the whole conversion at least once for every candidate page, and twice for pages built from blocks, and every button press runs `ci_conv_candidates` over every page even for a single page.

  `ci_conv_candidates` calls `ci_conv_can` for every published, private or draft page, which runs `ci_conv_page` for each page built from blocks that holds a section block; the screen then runs `ci_conv_page` again for each to-do row. The `admin_post_ci_convert` handler calls `ci_conv_candidates` before checking `do`, so converting or restoring one page also checks every page. On a site with many pages this is slow, though the screen is rarely used.

  Evidence: careers-industry/inc/convert-admin.php:110-115, 117-131, 278, 304, 330-331.
