# careers-industry/inc/snapshot.php

Page snapshots. The HTML site.js drew for a page, captured in a hidden frame and stored with the page, so the server can print real content before the script runs. Where snapshots are kept, when one is printed, and the Site Content › Page snapshots screen.

Most of the site's pages are drawn in the browser by `assets/js/site.js`. Until that script runs, the page's main area is empty. Search engines, link previews, screen readers and anyone whose script fails would see nothing there.

Page: `/codebase/careers-industry/inc/snapshot/` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Documented: 19. With facts: 19.

## `ci_snapshot_sig`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_sig`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_sig` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Works out a page's signature: a short code made from its content, title and excerpt, and the wording it borrows from another page. A snapshot is printed only while its stored signature matches this one.

- Runs when:
  - rest `POST /ci/v1/snapshot`: from the route callback, to store the page's signature with the new snapshot and in `_ci_snapshot_info`
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test-only route `/ci-e2e/v1/snap-fake`, to store a made-up snapshot that matches the page
- Calls:
  - `careers-industry/inc/shared-text.php#ci_shared_text_for`
- Called by:
  - `careers-industry/inc/snapshot.php#ci_snapshot_html`
  - `careers-industry/inc/snapshot.php#ci_snapshot_mount`
  - `careers-industry/inc/snapshot.php#ci_snapshot_state`
- Reads:
  - post `page`: the page's `post_content`, `post_title` and `post_excerpt`
  - global `$memo`: a `static` array of signatures already worked out in this request, keyed by the page's ID and an MD5 of its content, title and excerpt
- Writes:
  - global `$memo`: the signature, under that key
- Assumes:
  - The signature is an MD5 of the content, title and excerpt joined by `|`, plus the JSON of the wording the page borrows from another page (`ci_shared_text_for`) when there is any. It is `''` when there is no such post.
  - The memo key leaves the borrowed wording out, so if that wording changes later in the same request, the memo still answers the signature worked out first.

## `ci_snapshot_can`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_can`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_can` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Says whether the person signed in may store a snapshot of a page: they must be allowed to post any HTML, and to edit that page.

- Runs when:
  - rest `POST /ci/v1/snapshot`: the route's permission check, with the posted `id`
  - test `tests/e2e/specs/05-permissions.spec.js`: "people who can’t post raw HTML can’t store a page snapshot"
  - test `tests/e2e/specs/08-security.spec.js`: students can’t reach the snapshot route
- Called by:
  - `careers-industry/inc/snapshot.php#ci_snapshot_request`
- Reads:
  - user-meta `wp_capabilities`: `unfiltered_html`, and `edit_post` for this page, through `current_user_can`
- Assumes:
  - On a single site WordPress gives `unfiltered_html` to Administrators and Editors; on a network, only to Super Admins. Nothing in the theme or plugin changes that.

Known quirks:

- **question, open** (`snapshot-unfiltered-html-half-untested`, found batch 8b (Checking & shipping: the end-to-end test specs)): No test shows that storing a snapshot needs unfiltered_html. Spec 05 (Contributor) and spec 08 (student) both use a page the person can't edit, so the 403 would come from edit_post alone.

  ci_snapshot_can is `current_user_can( 'unfiltered_html' ) && current_user_can( 'edit_post', $post_id )`. Spec 05's "people who can't post raw HTML can't store a page snapshot" posts for the Contact page as the Contributor, who can't edit pages at all. Spec 08 does the same as a student for the Portfolio page. If the unfiltered_html half were removed, both tests would still pass. Neither test covers the case it guards: someone who may edit the page but not post raw HTML, such as an Editor on a multisite network.

  Evidence: careers-industry/inc/snapshot.php:68-69; tests/e2e/specs/05-permissions.spec.js:38-51; tests/e2e/specs/08-security.spec.js:76-92

## `ci_snapshot_get`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_get`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_get` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Hands back a page's stored snapshot, or `null` when it has none. It reads each page's snapshot at most once per request.

- Runs when:
  - test `dev/checks.php`: the `P3` checks: lifted and run against a stand-in database
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test-only route `/ci-e2e/v1/snap-fake`, to keep the real snapshot before faking one
- Calls:
  - `careers-industry/inc/snapshot.php#ci_snapshot_memo`
  - `careers-industry/inc/snapshot.php#ci_snapshot_load`
- Called by:
  - `careers-industry/inc/snapshot.php#ci_snapshot_html`
  - `careers-industry/inc/snapshot.php#ci_snapshot_infos`
  - `careers-industry/inc/snapshot.php#ci_snapshot_mark_stale`
  - `careers-industry/inc/snapshot.php#ci_snapshot_mount`
  - `careers-industry/inc/snapshot.php#ci_snapshot_state`
  - `careers-industry/inc/snapshot.php#ci_snapshots_page`
- Reads:
  - global `$memo`: the `static` array inside `ci_snapshot_memo()`, shared by reference: each page's snapshot (or null) already read in this request
- Writes:
  - global `$memo`: the page's snapshot, or null, the first time it is asked for
- Assumes:
  - A snapshot is `[ html, mounts, sig, v, at ]`; null means the page has none.
  - It is read once per request: a snapshot another request stores meanwhile is not seen until the next request.

## `ci_snapshot_memo`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_memo`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_memo` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Keeps the list of snapshots already read or stored in this request, and hands out that list itself rather than a copy.

- Called by:
  - `careers-industry/inc/snapshot.php#ci_snapshot_delete`
  - `careers-industry/inc/snapshot.php#ci_snapshot_get`
  - `careers-industry/inc/snapshot.php#ci_snapshot_put`
- Reads:
  - global `$memo`: a `static` array of the snapshots read or stored in this request, keyed by page ID
- Assumes:
  - It returns by reference (`function &`), and each caller takes it with `=&`, so all three change the same array.

## `ci_snapshot_posts`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_posts`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_posts` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Finds the IDs of a page's snapshot posts, newest first. There is one, unless two requests stored the page's first snapshot at the same moment.

- Runs when:
  - test `dev/checks.php`: the `P3` checks: lifted and run against a stand-in database
- Called by:
  - `careers-industry/inc/snapshot.php#ci_snapshot_delete`
  - `careers-industry/inc/snapshot.php#ci_snapshot_put`
- Reads:
  - post `ci_snap`: the IDs of the page's snapshot posts (`post_parent` = the page), newest first, by SQL on `$wpdb->posts`, whatever their status

## `ci_snapshot_read_post`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_read_post`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_read_post` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Reads the snapshot kept in a page's newest snapshot post, or `null` when there is none or it can't be read.

- Runs when:
  - test `dev/checks.php`: the `P3` checks: lifted and run against a stand-in database
- Called by:
  - `careers-industry/inc/snapshot.php#ci_snapshot_load`
- Reads:
  - post `ci_snap`: the `post_content` of the page's newest snapshot post, by SQL on `$wpdb->posts`
- Assumes:
  - The post's content is the snapshot as JSON; anything that doesn't decode to an array with `html` and `sig` counts as no snapshot.

## `ci_snapshot_load`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_load`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_load` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Reads a page's snapshot from its own post. A snapshot still kept in post meta from before P3 is moved into a post the first time it is read.

- Runs when:
  - test `dev/checks.php`: the `P3` checks, including a capture that stores a snapshot while an old one is being moved
- Calls:
  - `careers-industry/inc/snapshot.php#ci_snapshot_read_post`
  - `careers-industry/inc/snapshot.php#ci_snapshot_put`
- Called by:
  - `careers-industry/inc/snapshot.php#ci_snapshot_get`
- Reads:
  - post `ci_snap`: through `ci_snapshot_read_post`, before and again after reading the old post meta
  - post-meta `_ci_snapshot`: a snapshot stored before P3
- Writes:
  - post `ci_snap`: through `ci_snapshot_put`, when it moves an old snapshot out of post meta
  - post-meta `_ci_snapshot`: deleted by `ci_snapshot_put` once the snapshot is in its own post
- Assumes:
  - A snapshot post always wins over the old post meta: the second read is there so a capture that stored a new snapshot meanwhile is never overwritten.

## `ci_snapshot_put`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_put`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_put` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Stores a page's snapshot in its own private post, making the post the first time, and removes any older copy. It hands back `true` when the snapshot was stored.

- Runs when:
  - rest `POST /ci/v1/snapshot`: from the route callback, to store the posted snapshot; a `false` answer becomes a 500
  - test `dev/checks.php`: the `P3` checks: lifted and run against a stand-in database
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test-only route `/ci-e2e/v1/snap-fake`, to store a made-up snapshot or put the kept one back
- Calls:
  - `careers-industry/inc/snapshot.php#ci_snapshot_memo`
  - `careers-industry/inc/snapshot.php#ci_snapshot_posts`
- Called by:
  - `careers-industry/inc/snapshot.php#ci_snapshot_load`
  - `careers-industry/inc/snapshot.php#ci_snapshot_mark_stale`
- Reads:
  - post `ci_snap`: the page's snapshot posts, through `ci_snapshot_posts`
- Writes:
  - post `ci_snap`: a new private post titled `Snapshot of page <id>` with the page as its parent, when there is none; then its `post_content` set to the snapshot's JSON straight through `$wpdb->update`, so no content filter runs; older duplicates deleted for good
  - post-meta `_ci_snapshot`: deleted from the page
  - global `$memo`: the page's entry in `ci_snapshot_memo()`, set to the stored snapshot
- Assumes:
  - It does not write `_ci_snapshot_info`: the REST route and `ci_snapshot_mark_stale` write that record themselves.
  - Returns false when the page ID is 0, the snapshot can't be written as JSON, the post can't be made, or the update fails.

## `ci_snapshot_delete`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_delete`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_delete` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Deletes a page's snapshot: every snapshot post of the page, and any copy left in post meta.

- Runs when:
  - hook `before_delete_post`: this file's anonymous function, for a page only (deleted for good, not moved to the Trash)
  - test `dev/checks.php`: the `P3` checks: lifted and run against a stand-in database
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test-only route `/ci-e2e/v1/snap-fake?restore=1`
- Calls:
  - `careers-industry/inc/snapshot.php#ci_snapshot_memo`
  - `careers-industry/inc/snapshot.php#ci_snapshot_posts`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - post `ci_snap`: every snapshot post of the page, deleted for good
  - post-meta `_ci_snapshot`: deleted from the page
  - global `$memo`: the page's entry in `ci_snapshot_memo()`, removed
- Assumes:
  - It leaves `_ci_snapshot_info`. When the page itself is being deleted, WordPress deletes that with the page's other meta.

## `ci_snapshot_state`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_state`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_state` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Says what state a page's snapshot is in: `fresh`, `outdated` (taken with an older theme version, still printed), `stale` (the page changed since, not printed) or `missing`.

- Runs when:
  - hook `admin_notices`: this file's anonymous function, with each page's record from `ci_snapshot_infos`, when the count `ci_snap_due` must be worked out again
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test-only route `/ci-e2e/v1/snap-fake` answers each page's state
- Calls:
  - `careers-industry/inc/snapshot.php#ci_snapshot_get`
  - `careers-industry/inc/snapshot.php#ci_snapshot_sig`
- Called by:
  - `careers-industry/inc/snapshot.php#ci_snapshots_page`
- Reads:
  - other `CI_THEME_VERSION`: the theme's version, set in `functions.php`
- Assumes:
  - `$info`, when given, is a record like `_ci_snapshot_info` (`sig` and `v`); without it the whole snapshot is read.
  - `outdated` snapshots are still printed: only `stale` and `missing` ones are not.

## `ci_snapshot_html`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_html`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_html` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Hands back the HTML to print inside a page's `<main>`: the page's snapshot, while it still matches the page, or an empty string.

- Calls:
  - `careers-industry/inc/snapshot.php#ci_snapshot_request`
  - `careers-industry/inc/snapshot.php#ci_snapshot_skip_ids`
  - `careers-industry/inc/snapshot.php#ci_snapshot_get`
  - `careers-industry/inc/snapshot.php#ci_snapshot_sig`
- Called by:
  - `careers-industry/inc/blocks.php#ci_render_view`
- Reads:
  - request `ci_rev`: the query variable of a Review Event's page: no snapshot there
  - request `preview`: through `is_preview()`: no snapshot on a preview
- Sends:
  - output `the snapshot's `html``: returned, not printed, and not escaped: only people with `unfiltered_html` can store it
- Assumes:
  - Returns `''` during a capture request, so the page being captured never carries the old copy.

## `ci_snapshot_mount`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_mount`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_mount` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

On a page built from blocks, hands back what one section drew in its place when the snapshot was taken, or an empty string.

- Calls:
  - `careers-industry/inc/snapshot.php#ci_snapshot_request`
  - `careers-industry/inc/snapshot.php#ci_snapshot_get`
  - `careers-industry/inc/snapshot.php#ci_snapshot_sig`
- Called by:
  - `careers-industry/inc/sections.php#ci_section_mount`
- Reads:
  - request `ci_rev`: the query variable of a Review Event's page
  - request `preview`: through `is_preview()`
- Sends:
  - output `the snapshot's `mounts[$n]``: returned, not printed, and not escaped
- Assumes:
  - Unlike `ci_snapshot_html`, it does not ask `ci_snapshot_skip_ids`: the account pages it skips are not made of sections.

Known quirks:

- **dead-code, open** (`snapshot-stores-unnumbered-sections`, found batch 5 (theme PHP)): Sections that take no number (inside a synced pattern, or shown from another page) are still captured: site.js posts them under the key -1, the route stores them, and nothing ever prints them.

  `ci_section_mount` prints `data-ci-n="-1"` for such sections (sections.php:260-263). site.js collects every `.ci-mount[data-ci-n]` into `mounts` by that attribute, so all of them land on key `-1`, each one overwriting the last (site.js:1393-1394). The REST route keeps any numeric key, `-1` included (snapshot.php:270-273), and counts it toward the 2 MB limit (snapshot.php:279). `ci_snapshot_mount` is only ever asked for numbers from 0 up (sections.php:265-266). Nothing breaks, but the space is wasted.

  Evidence: careers-industry/inc/sections.php:260-266; careers-industry/assets/js/site.js:1393-1394; careers-industry/inc/snapshot.php:270-273, 279.

## `ci_snapshot_request`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_request`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_request` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Says whether this request is a snapshot capture: it hands back the page's ID when the link carries a good nonce from someone allowed to take snapshots, and 0 otherwise.

- Runs when:
  - filter `ci_front_data`: this file's anonymous function, priority 99
  - hook `template_redirect`: this file's anonymous function
- Calls:
  - `careers-industry/inc/snapshot.php#ci_snapshot_skip_ids`
  - `careers-industry/inc/snapshot.php#ci_snapshot_can`
- Called by:
  - `careers-industry-core/inc/coming-soon.php#cic_soon_gate`
  - `careers-industry/inc/snapshot.php#ci_snapshot_html`
  - `careers-industry/inc/snapshot.php#ci_snapshot_mount`
- Reads:
  - request `ci_snapshot`: `$_GET`: a nonce for the action `ci_snapshot`
  - request `ci_rev`: the query variable: a Review Event's page is never captured
  - global `$id`: a `static`: the answer, kept for the rest of the request
- Writes:
  - global `$id`: set on the first call
- Assumes:
  - The first call comes after WordPress has read the request (`is_singular()` and the queried object are known); its answer is kept for the rest of the request.

## `ci_snapshot_skip_ids`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_skip_ids`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_skip_ids` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Lists the IDs of the pages that never get a snapshot: Your Account, Sign In and Create an Account.

- Runs when:
  - hook `enqueue_block_editor_assets`: an anonymous function in `inc/sections.php`: `snapSkip` in the editor's data, so the editor takes no snapshot of these pages
- Called by:
  - `careers-industry/inc/snapshot.php#ci_snapshot_html`
  - `careers-industry/inc/snapshot.php#ci_snapshot_pages`
  - `careers-industry/inc/snapshot.php#ci_snapshot_request`
- Reads:
  - option `ci_pages`: the IDs of the views `account`, `signin` and `join`

## `ci_snapshot_pages`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_pages`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_pages` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Lists the pages that can have a snapshot: every published page made with the site's section blocks (or the old one-piece page block), apart from the account pages.

- Runs when:
  - hook `admin_notices`: this file's anonymous function, when the count `ci_snap_due` must be worked out again
- Calls:
  - `careers-industry/inc/snapshot.php#ci_snapshot_skip_ids`
- Called by:
  - `careers-industry/inc/snapshot.php#ci_snapshots_page`
- Reads:
  - post `page`: every Published page (`get_pages`), and whether its content has a `ci/section` or `ci/view` block

## `ci_snapshot_url`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_url`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_url` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Makes a page's capture link: its address with `?ci_snapshot=` and a new nonce.

- Called by:
  - `careers-industry/inc/snapshot.php#ci_snapshots_page`
- Reads:
  - post `page`: its address, through `get_permalink`
- Assumes:
  - The nonce belongs to the person signed in now, so only they can use the link, and only while the nonce lasts.

## `ci_snapshots_page`

- Id: `careers-industry/inc/snapshot.php#ci_snapshots_page`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshots_page` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Draws Site Content › Page snapshots: a table of every page that can have a snapshot, with its state and when it was taken, and two buttons that rebuild snapshots one page at a time in a hidden frame.

- Runs when:
  - admin `Site Content › Page snapshots`: `admin.php?page=ci-snapshots`, added at `admin_menu` for `unfiltered_html`
  - test `tests/e2e/specs/02-snapshots.spec.js`: "rebuilding every snapshot gives visitors real content without JavaScript"
  - test `tests/e2e/specs/06-admin.spec.js`: opens the screen among the admin screens it checks
  - test `tests/e2e/specs/15-convert.spec.js`: reads a capture nonce from the screen
- Calls:
  - `careers-industry/inc/snapshot.php#ci_snapshot_pages`
  - `careers-industry/inc/snapshot.php#ci_snapshot_state`
  - `careers-industry/inc/snapshot.php#ci_snapshot_get`
  - `careers-industry/inc/snapshot.php#ci_snapshot_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `wp_capabilities`: `unfiltered_html`, through `current_user_can`
  - post `page`: each page's title and address
  - dom `#ci-snap-stale, #ci-snap-all, #ci-snap-msg, tr[data-id] .st`: the screen's own script
- Writes:
  - dom `#ci-snap-msg, tr[data-id] .st`: the progress message and each row's state, as each page answers
- Sends:
  - output `the Page snapshots screen`: a table of pages with their state and when each was taken, two buttons, and a script holding the pages that need a snapshot and all of them
  - http `each page's capture link`: the script opens one page at a time in a hidden 1280 by 900 frame; the page posts its own snapshot to `/ci/v1/snapshot`
- Assumes:
  - Each page in the frame answers with a `message` holding `ciSnapshot` (`ok`, `skip` or `fail`) and its `id`; a page that hasn't answered after 30 seconds counts as failed.
  - `skip` counts as rebuilt, though nothing was stored.

Known quirks:

- **question, open** (`snapshots-skip-counted-up-to-date`, found batch 5 (theme PHP)): When a page in the hidden frame answers `skip` (nothing to store), the screen counts it as rebuilt and sets its row to "Up to date", though no snapshot was stored and the page's state is unchanged.

  `finish(e.data.ciSnapshot === 'ok' || e.data.ciSnapshot === 'skip')` (snapshot.php:414), and `finish` writes "Up to date" for any good result (snapshot.php:411). site.js sends `skip` in two cases: a page built from blocks that has no numbered section places (`.ci-mount[data-ci-n]`), and a page whose view it doesn't draw (site.js:1392-1396, 1402-1406). After a reload the row shows its real state again ("None yet"), and the dashboard notice keeps counting it.

  Evidence: careers-industry/inc/snapshot.php:405-414; careers-industry/assets/js/site.js:1392-1396, 1402-1406.

## `ci_snapshot_infos`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_infos`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_infos` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Reads the small snapshot records of many pages in one database query, for the dashboard's count. A page with no record falls back to reading its snapshot.

- Runs when:
  - hook `admin_notices`: this file's anonymous function, when the count `ci_snap_due` must be worked out again
- Calls:
  - `careers-industry/inc/snapshot.php#ci_snapshot_get`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `_ci_snapshot_info`: for every given page in one SQL query on `$wpdb->postmeta`
  - post `ci_snap`: through `ci_snapshot_get`, for a page with no record
- Assumes:
  - The IDs are whole numbers (they are cast with `intval`), so they are written into the SQL without placeholders.

## `ci_snapshot_mark_stale`

- Id: `careers-industry/inc/snapshot.php#ci_snapshot_mark_stale`
- Page: `/codebase/careers-industry/inc/snapshot/#fn-ci_snapshot_mark_stale` (`docs/site/src/content/docs/codebase/careers-industry/inc/snapshot.mdx`)

Marks the snapshots of some of the site's own pages stale, so they aren't printed until rebuilt. It is for when what a page's lists show has changed for good though the page itself hasn't.

- Runs when:
  - hook `cic_snapshots_stale`: fired by the plugin: `inc/pathway-pages.php` with `[ 'pathways' ]` when Pathway addresses change, and `inc/accounts/org-move.php` with `[ 'employers', 'community', 'alumni' ]` after moving the old partner lists
- Calls:
  - `careers-industry/inc/snapshot.php#ci_snapshot_get`
  - `careers-industry/inc/snapshot.php#ci_snapshot_put`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `ci_pages`: the page ID of each view
  - post-meta `_ci_snapshot_info`
- Writes:
  - post `ci_snap`: the snapshot stored again with `sig` set to `stale`
  - post-meta `_ci_snapshot`: deleted from the page by `ci_snapshot_put`
  - post-meta `_ci_snapshot_info`: `sig` set to `stale`
  - transient `ci_snap_due`: deleted, so the dashboard's count is worked out again
- Assumes:
  - A view with no page, or a page with no snapshot, is skipped and not counted.
