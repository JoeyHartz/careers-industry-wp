# careers-industry-core/inc/accounts/files.php

Where students' resumes and portfolios are kept, how an upload is checked and saved, who may open a file, and the signed 10-minute link that opens one.

A student can upload two files to their account: a resume and a portfolio, each a PDF. They are private. Nobody should find them by guessing an address, and only certain people may open them.

Page: `/codebase/careers-industry-core/inc/accounts/files/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/files.mdx`)

Documented: 9. With facts: 9.

## `cic_private_dir_mark`

- Id: `careers-industry-core/inc/accounts/files.php#cic_private_dir_mark`
- Page: `/codebase/careers-industry-core/inc/accounts/files/#fn-cic_private_dir_mark` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/files.mdx`)

Makes the short text this site writes into its private folder, so the folder can later be recognized as this site's.

- Called by:
  - `careers-industry-core/inc/accounts/files.php#cic_private_dir`
- Reads:
  - option `siteurl`
- Assumes:
  - `cic_wipe_private_dirs` in `uninstall-wipe.php` builds the same text itself instead of calling this; the two must stay the same.

## `cic_private_dir`

- Id: `careers-industry-core/inc/accounts/files.php#cic_private_dir`
- Page: `/codebase/careers-industry-core/inc/accounts/files/#fn-cic_private_dir` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/files.mdx`)

Finds, and makes if needed, the private folder where students' files and alumni photos are kept, and hands back its path, or an empty string when there is nowhere to write.

- Runs when:
  - hook `admin_init`: from this file's anonymous function, while the option `cic_private_dir_used` is empty
  - hook `template_redirect`: from the file route in this file, and the photo route in `alumni.php`
  - call `tests/e2e/mu-plugins/ci-e2e.php`: to place a test resume and to report whether a person's folder still exists
- Calls:
  - `careers-industry-core/inc/accounts/files.php#cic_private_dir_mark`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo_remove`
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo_store`
  - `careers-industry-core/inc/accounts/files.php#cic_file_remove`
  - `careers-industry-core/inc/accounts/files.php#cic_file_store`
  - `careers-industry-core/inc/accounts/files.php#cic_files_delete_all`
  - `careers-industry-core/inc/accounts/files.php#cic_private_dir_outside_web`
- Reads:
  - other `CIC_PRIVATE_DIR`: a constant that may be defined in `wp-config.php`; tried first
  - other `ABSPATH`: WordPress's folder: `cic-private` beside it is tried second
  - other `uploads folder`: through `wp_upload_dir`: `cic-private` inside it is tried third
  - file `<private folder>/.cic-private`: the folder's mark
  - option `cic_private_dir_used`
  - global `static $dir`: the answer, kept for the rest of the request
- Writes:
  - file `<candidate>/cic-private`: made with `wp_mkdir_p`, or `mkdir` with 0750, when missing
  - file `<private folder>/.htaccess`: `Require all denied` and `Deny from all`, when missing
  - file `<private folder>/index.php`: an empty PHP file, when missing
  - file `<private folder>/.cic-private`: this site's mark, when missing
  - option `cic_private_dir_used`: the folder's path, not autoloaded, when the folder carries this site's mark and isn't already recorded
  - global `static $dir`
- Assumes:
  - The first candidate that exists (or can be made) and is writable wins, even when its `.cic-private` carries another site's mark: that folder is used but not recorded.
  - Returns `''` when no candidate works; callers check for that (`cic_file_store`, `cic_files_delete_all`) or not (`cic_file_remove`, the file route, which then look under `/<id>/`).

Known quirks:

- **question, open** (`private-folder-foreign-mark-used`, found batch 3 (Accounts)): A folder whose `.cic-private` mark belongs to another site is still used as this site's private folder (only not recorded), so two sites that resolve to the same folder share per-account subfolders.

  The loop returns the first writable candidate whatever its mark; the mark only decides whether `cic_private_dir_used` is saved. A staging copy installed beside the live site (both with the same parent folder) would pick the same `cic-private`, and since account IDs match in a copy, its uploads replace and delete the live site's files (`cic_file_store` unlinks the old file named in its own copy of `cic_files`; `cic_files_delete_all` empties the whole `/<id>/` folder). Because the option is never set in that case, the `admin_init` function also calls `cic_private_dir` on every dashboard page. Question for the owner: should a foreign mark make the candidate be skipped?

  Evidence: careers-industry-core/inc/accounts/files.php:35-37, 54-79 (the loop at 71-78), 128, 157-160.

## `cic_private_dir_outside_web`

- Id: `careers-industry-core/inc/accounts/files.php#cic_private_dir_outside_web`
- Page: `/codebase/careers-industry-core/inc/accounts/files/#fn-cic_private_dir_outside_web` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/files.mdx`)

Says whether the private folder is outside WordPress's own folder, which the Settings screen reports as "outside the web root".

- Calls:
  - `careers-industry-core/inc/accounts/files.php#cic_private_dir`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`
- Reads:
  - other `ABSPATH`: WordPress's folder, as the stand-in for the web root
- Assumes:
  - "Outside the web root" means "not inside WordPress's folder": a site whose WordPress sits in a subfolder of the web root gets `true` for a folder that is still under the web root.

Known quirks:

- **bug, open** (`private-dir-outside-web-uses-abspath`, found batch 3 (Accounts)): "Outside the web root" is decided by comparing with WordPress's folder (`ABSPATH`), so on a site where WordPress is installed in a subfolder of the web root, the default `cic-private` beside WordPress is reported as outside the web root while it is still inside it.

  The Settings screen (`cic_accounts_settings`) prints "Outside the web root: …" when this returns true. The second candidate in `cic_private_dir` is `dirname( ABSPATH ) . '/cic-private'`, which is the web root itself when WordPress lives in, say, `public_html/wp/`. The `.htaccess` still protects it on Apache.

  Evidence: careers-industry-core/inc/accounts/files.php:51, 90; careers-industry-core/inc/accounts/admin.php:879.

## `cic_files`

- Id: `careers-industry-core/inc/accounts/files.php#cic_files`
- Page: `/codebase/careers-industry-core/inc/accounts/files/#fn-cic_files` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/files.mdx`)

Reads the list of a person's private files: for each slot they have filled, the saved file's name, the name they uploaded it with, its size and when.

- Runs when:
  - hook `template_redirect`: from the file route in this file
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/directory.php#cic_dir_card`
  - `careers-industry-core/inc/accounts/files.php#cic_file_remove`
  - `careers-industry-core/inc/accounts/files.php#cic_file_store`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_has_portfolio_file`
- Reads:
  - user-meta `cic_files`: slot => { file, name, size, at }

## `cic_file_store`

- Id: `careers-industry-core/inc/accounts/files.php#cic_file_store`
- Page: `/codebase/careers-industry-core/inc/accounts/files/#fn-cic_file_store` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/files.mdx`)

Checks an uploaded file and saves it as a person's resume or portfolio, in place of the one they had, and records it.

- Runs when:
  - rest `POST /ci/v1/me/file`: from the route callback in `rest.php`, after its student-or-Administrator check and its 30-an-hour limit
- Calls:
  - `careers-industry-core/inc/accounts/files.php#cic_private_dir`
  - `careers-industry-core/inc/accounts/files.php#cic_files`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `file`: the upload's `$_FILES` entry, passed in: `tmp_name`, `name`, `size`, `error`
  - file `the uploaded temporary file`: its first five bytes must be `%PDF-`
  - user-meta `cic_files`
- Writes:
  - file `<private folder>/<user id>`: the person's own folder, made with `wp_mkdir_p` (or `mkdir` with 0750) when missing
  - file `<private folder>/<user id>/<slot>-<24 hex>.pdf`: moved from the upload, set to 0640
  - file `<private folder>/<user id>/<old file>`: the slot's previous file, deleted
  - user-meta `cic_files`: the slot's new record
  - table `wp_cic_log`: `file_uploaded`, through `cic_log`
- Assumes:
  - The caller checked who may upload and the rate limit; `$uid` is the owner.

## `cic_file_remove`

- Id: `careers-industry-core/inc/accounts/files.php#cic_file_remove`
- Page: `/codebase/careers-industry-core/inc/accounts/files/#fn-cic_file_remove` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/files.mdx`)

Deletes a person's resume or portfolio from the folder and from their record.

- Runs when:
  - rest `POST /ci/v1/me/file/remove`: from the route callback in `rest.php`, for the signed-in person's own files
- Calls:
  - `careers-industry-core/inc/accounts/files.php#cic_files`
  - `careers-industry-core/inc/accounts/files.php#cic_private_dir`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_files`
- Writes:
  - file `<private folder>/<user id>/<file>`: deleted
  - user-meta `cic_files`: the slot removed
  - table `wp_cic_log`: `file_removed`, through `cic_log`
- Assumes:
  - An empty or unknown slot does nothing and logs nothing.

## `cic_files_delete_all`

- Id: `careers-industry-core/inc/accounts/files.php#cic_files_delete_all`
- Page: `/codebase/careers-industry-core/inc/accounts/files/#fn-cic_files_delete_all` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/files.mdx`)

Deletes everything in a person's private folder, the folder itself, and their list of files.

- Runs when:
  - call `careers-industry-core/inc/privacy.php`: the `cic-files` eraser that `cic_priv_groups` sets up, run by WordPress's Erase Personal Data tool (`wp_privacy_personal_data_erasers`) for anyone but an Administrator; it removes the alum's photo with `cic_photo_remove` first
- Calls:
  - `careers-industry-core/inc/accounts/files.php#cic_private_dir`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - file `<private folder>/<user id>/*`: the folder's listing, through `glob`
- Writes:
  - file `<private folder>/<user id>/*`: every file in the person's folder, an alum's profile photo included
  - file `<private folder>/<user id>`: the folder removed
  - user-meta `cic_files`: deleted (`cic_photo` is left)
- Assumes:
  - With no private folder it does nothing at all, leaving `cic_files` in place.

## `cic_file_can_view`

- Id: `careers-industry-core/inc/accounts/files.php#cic_file_can_view`
- Page: `/codebase/careers-industry-core/inc/accounts/files/#fn-cic_file_can_view` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/files.mdx`)

Says whether one person may open another's resume or portfolio: the owner and Administrators always may, and other code can say yes for others.

- Runs when:
  - hook `template_redirect`: from the file route in this file, for a signed-in viewer whose link `cic_file_anon_ok` didn't vouch for
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the test route `GET /ci-e2e/v1/can-view`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `capability `manage_options``: through `user_can`
- Sends:
  - event `cic_file_can_view`: a filter, `( false, $viewer_id, $owner_id, $slot )`, asked for anyone but the owner and Administrators; `directory.php` and `reviews/sessions.php` add to it

Known quirks:

- **comment-mismatch, open** (`file-can-view-stage-2-done`, found batch 3 (Accounts)): The docblock says "stage 2 adds people the student shares with", but that is already done: `directory.php` and `reviews/sessions.php` both add to the `cic_file_can_view` filter.

  The plugin's README ("Private files: … Links last 10 minutes, work only for the owner and Administrators") is out of date in the same way: directory viewers see a shared resume or portfolio, and Reviewers a booked student's portfolio, including a Reviewer without an account through `cic_file_anon_ok`.

  Evidence: careers-industry-core/inc/accounts/files.php:164; careers-industry-core/inc/accounts/directory.php:49-56; careers-industry-core/inc/reviews/sessions.php:447-454, 470-480; careers-industry-core/README.md:158.

## `cic_file_url`

- Id: `careers-industry-core/inc/accounts/files.php#cic_file_url`
- Page: `/codebase/careers-industry-core/inc/accounts/files/#fn-cic_file_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/files.mdx`)

Makes a link that opens a person's resume or portfolio for the next 10 minutes, signed so it can't be changed.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_sign`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/directory.php#cic_dir_card`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_portfolio_link`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`
- Assumes:
  - The link is good for 10 minutes from when it is made, and the route checks the signature over `file|<owner>|<slot>|<expiry>`.

Known quirks:

- **comment-mismatch, open** (`file-header-says-every-opening-logged`, found batch 3 (Accounts)): The file's header says "every opening is logged", but the file route logs `file_viewed` only when someone other than the owner opens the file.

  The route runs `cic_log( 'file_viewed', … )` only `if ( get_current_user_id() !== $owner )`. The plugin's README says "every opening by someone else is logged", which matches the code. The note sits on `cic_file_url` because the route itself is an anonymous function with no unit.

  Evidence: careers-industry-core/inc/accounts/files.php:8, 229-231; careers-industry-core/README.md:158.
