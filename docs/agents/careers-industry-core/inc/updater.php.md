# careers-industry-core/inc/updater.php

Updates for the theme and the plugin from the project's GitHub releases, through WordPress's own Updates screen, with each download checked against GitHub's checksum before it is installed.

Page: `/codebase/careers-industry-core/inc/updater/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/updater.mdx`)

Documented: 13. With facts: 13.

## `CI_GitHub_Updater::register`

- Id: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::register`
- Page: `/codebase/careers-industry-core/inc/updater/#fn-CI_GitHub_Updater--register` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/updater.mdx`)

Adds the plugin or the theme to the list of things that update from GitHub, and, the first time, joins WordPress's update steps.

- Runs when:
  - call `careers-industry-core/careers-industry-core.php`: for the plugin, as the main file loads
  - call `careers-industry/functions.php`: for the theme; plugins load before the theme, so while the plugin is active this is the class the theme's call reaches
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `CI_GitHub_Updater::$registered`: the component, keyed `<type>:<id>`
  - transient `ci_gh_release`: a site transient, deleted by the two closures it adds (after any update, and on Check again)
- Assumes:
  - Only the first registration adds the filters and actions; later ones only join the list, which the filters read when they run.
  - Its two closures delete the site transient `ci_gh_release`: at `upgrader_process_complete`, and at `load-update-core.php` when the address has `force-check` (Check again).

## `CI_GitHub_Updater::repo`

- Id: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::repo`
- Page: `/codebase/careers-industry-core/inc/updater/#fn-CI_GitHub_Updater--repo` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/updater.mdx`)

Says which GitHub repository the releases come from.

- Called by:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::download`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::http_error`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::release`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::status`
- Reads:
  - other `CI_GITHUB_REPO`: a constant in `wp-config.php`; `JoeyHartz/careers-industry-wp` when it is not defined

## `CI_GitHub_Updater::token`

- Id: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::token`
- Page: `/codebase/careers-industry-core/inc/updater/#fn-CI_GitHub_Updater--token` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/updater.mdx`)

Hands back the GitHub key from `wp-config.php`, or empty text when there isn't one.

- Called by:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::headers`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::http_error`
- Reads:
  - other `CI_GITHUB_TOKEN`: a constant in `wp-config.php`; an empty string when it is not defined

## `CI_GitHub_Updater::headers`

- Id: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::headers`
- Page: `/codebase/careers-industry-core/inc/updater/#fn-CI_GitHub_Updater--headers` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/updater.mdx`)

Builds the headers for a request to GitHub, with the key only when there is one.

- Calls:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::token`
- Called by:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::download`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::release`
- Assumes:
  - Gives `Accept` (the argument) and `User-Agent: CareersIndustry-Updater`, plus `Authorization: Bearer <token>` only when `token()` is not empty: the only place the token is put in a request.

## `CI_GitHub_Updater::release`

- Id: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::release`
- Page: `/codebase/careers-industry-core/inc/updater/#fn-CI_GitHub_Updater--release` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/updater.mdx`)

Finds the latest release on GitHub: its version, notes, zips and their checksums. It keeps the answer for an hour.

- Calls:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::repo`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::headers`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::http_error`
- Called by:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::plugin_info`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::status`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::update_for`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::verified`
- Reads:
  - transient `ci_gh_release`: a site transient; used as it is unless `$force` (no caller passes it)
- Writes:
  - transient `ci_gh_release`: a site transient: the release for an hour, or the error for 15 minutes
- Sends:
  - http `GET https://api.github.com/repos/<repo>/releases/latest`: with the token only if `CI_GITHUB_TOKEN` is defined (the repository is public), following no redirect, 12-second timeout
- Assumes:
  - Gives an array (`version`, `tested`, `notes`, `url`, `date`, `assets` by file name, `digests` by asset address) or a `WP_Error`.
  - A 200 answer that isn't the expected JSON is kept for an hour with an empty `version`.

Known quirks:

- **dead-code, open** (`updater-release-force-unused`, found batch 4 (rest of the plugin)): `release( $force )` has a `$force` argument that skips the cached copy, but no caller passes it; Check again works by deleting the transient instead.

  Evidence: careers-industry-core/inc/updater.php:68-69; every call is `self::release()` (:123, :241, :263, :284) or `CI_GitHub_Updater::status()` (inc/admin-menu.php:955); grep for `release( true` finds nothing. The same file is copied in careers-industry/inc/updater.php.

## `CI_GitHub_Updater::http_error`

- Id: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::http_error`
- Page: `/codebase/careers-industry-core/inc/updater/#fn-CI_GitHub_Updater--http_error` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/updater.mdx`)

Words the error staff see when GitHub answers the release check with something other than 200.

- Calls:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::token`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::repo`
- Called by:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::release`
- Assumes:
  - 404: with a token, "No release found, or the token can't read <repo>."; without one, "No release found in <repo>." and to add CI_GITHUB_TOKEN if the repository is private.
  - 403 or 429 without a token: GitHub's limit of 60 checks an hour was reached; try again later or add CI_GITHUB_TOKEN.
  - Any other code: "GitHub returned HTTP <code>."

## `CI_GitHub_Updater::update_for`

- Id: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::update_for`
- Page: `/codebase/careers-industry-core/inc/updater/#fn-CI_GitHub_Updater--update_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/updater.mdx`)

Says whether the latest release is an update for one component, and if so, what WordPress needs to install it.

- Calls:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::release`
- Called by:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::inject_plugins`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::inject_themes`
- Assumes:
  - `null` unless the latest release has a version, has this component's zip, and is newer than the version it was registered with.

## `CI_GitHub_Updater::inject_plugins`

- Id: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::inject_plugins`
- Page: `/codebase/careers-industry-core/inc/updater/#fn-CI_GitHub_Updater--inject_plugins` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/updater.mdx`)

Adds the plugin to WordPress's list of plugin updates: as an update when there is a newer release, or as up to date when there isn't.

- Runs when:
  - filter `pre_set_site_transient_update_plugins`: each time WordPress saves its list of plugin updates
- Calls:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::update_for`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_GitHub_Updater::$registered`
- Writes:
  - transient `update_plugins`: the value being saved: each registered plugin in `response` (an update) or `no_update` (none), never both

## `CI_GitHub_Updater::inject_themes`

- Id: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::inject_themes`
- Page: `/codebase/careers-industry-core/inc/updater/#fn-CI_GitHub_Updater--inject_themes` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/updater.mdx`)

Adds the theme to WordPress's list of theme updates, the same way `inject_plugins` does for the plugin.

- Runs when:
  - filter `pre_set_site_transient_update_themes`: each time WordPress saves its list of theme updates
- Calls:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::update_for`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_GitHub_Updater::$registered`
- Writes:
  - transient `update_themes`: the value being saved: each registered theme in `response` or `no_update`

## `CI_GitHub_Updater::download`

- Id: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::download`
- Page: `/codebase/careers-industry-core/inc/updater/#fn-CI_GitHub_Updater--download` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/updater.mdx`)

Downloads an update's zip from the repository's release, with the key if there is one, then hands it to `verified` to check before WordPress installs it.

- Runs when:
  - filter `upgrader_pre_download`: before WordPress downloads any update package
- Calls:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::repo`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::headers`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::verified`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - file `a temporary zip`: from `download_url` after a redirect, or `wp_tempnam` when GitHub answers 200
- Sends:
  - http `GET https://api.github.com/repos/<repo>/releases/assets/<id>`: with the token only if `CI_GITHUB_TOKEN` is defined, following no redirect, 30-second timeout
  - http `GET the signed download address`: without the token, only over https and only to `release-assets.githubusercontent.com` or `objects.githubusercontent.com`
- Assumes:
  - Leaves every other package alone: one that isn't an asset address of `repo()`, or one another filter already answered.

## `CI_GitHub_Updater::verified`

- Id: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::verified`
- Page: `/codebase/careers-industry-core/inc/updater/#fn-CI_GitHub_Updater--verified` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/updater.mdx`)

Checks a downloaded zip against the SHA-256 checksum GitHub recorded for it. A zip with no checksum, or the wrong one, is deleted and never installed.

- Calls:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::release`
- Called by:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::download`
- Reads:
  - file `the downloaded zip`: its SHA-256
- Writes:
  - file `the downloaded zip`: deleted when there is no recorded checksum or it doesn't match
- Assumes:
  - The checksum is looked up by the package's address in the latest release as it is now; if a newer release came out since the update was offered, there is none and nothing installs.

## `CI_GitHub_Updater::plugin_info`

- Id: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::plugin_info`
- Page: `/codebase/careers-industry-core/inc/updater/#fn-CI_GitHub_Updater--plugin_info` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/updater.mdx`)

Fills the View details window for the plugin with the latest release's version, date and notes.

- Runs when:
  - filter `plugins_api`: priority 20; the View details window on the Plugins and Updates screens
- Calls:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::release`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_GitHub_Updater::$registered`

## `CI_GitHub_Updater::status`

- Id: `careers-industry-core/inc/updater.php#CI_GitHub_Updater::status`
- Page: `/codebase/careers-industry-core/inc/updater/#fn-CI_GitHub_Updater--status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/updater.mdx`)

Says in one line whether updates are working, for Home's "Is everything working?" table.

- Calls:
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::release`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::repo`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`
- Assumes:
  - Gives `[ true, "Connected to <repo> · latest release <version>" ]`, or `[ false, <the error's message> ]`.
