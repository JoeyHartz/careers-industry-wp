# .github/workflows/release.yml

The Release workflow. When VERSION holds a number not yet released, runs the checks and, unless they already passed on this code, the end-to-end tests; then writes the version into the theme and plugin, builds the two zips and publishes the release the site updates from.

This file is the workflow GitHub calls Release. It is how a new version of the theme and plugin reaches the live site. A developer puts a new number in `VERSION`, such as `1.5.2`, and pushes to `main`. This workflow then tests the code, writes `1.5.2` into the theme and plugin, packs each into a zip file, and publishes them on GitHub as the release `v1.5.2`.

Page: `/codebase/checking-and-shipping/github/workflows/release/` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/release.mdx`)

Documented: 4. With facts: 4.

## `jobs.plan`

- Id: `.github/workflows/release.yml#jobs.plan`
- Page: `/codebase/checking-and-shipping/github/workflows/release/#fn-jobs-plan` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/release.mdx`)

Decides what this push needs: nothing when its version is already released; otherwise the checks, and the end-to-end tests unless an earlier passing run already tested exactly this code.

- Runs when:
  - workflow `on: push`: to `main`
  - workflow `on: workflow_dispatch`: Run workflow, on any branch
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `VERSION`: spaces and line breaks removed; not checked for shape here
  - env `GH_TOKEN`: the run's own token (`github.token`), with `contents: read` and `actions: read`
  - other `GitHub release v<version>`: `gh release view`: does it exist
  - other `artifacts wp-tested-<tree>-newest`: `GET repos/<repo>/actions/artifacts`, up to 30, not expired
  - other `workflow runs`: `GET repos/<repo>/actions/runs/<id>`: kept only if `success`, from this repository (not a fork), and a run of e2e.yml or release.yml
- Writes:
  - other `job outputs publish, tree, run`: `publish` true or false; `tree` the commit's tree hash; `run` the id of an earlier passing run on this tree, or empty
- Sends:
  - http `GitHub's REST API`: through `gh`
  - log `v<version> is already released: nothing to test or publish.`: or whether this exact code already passed, with the run's address; on the run's summary page

Known quirks:

- **performance, open** (`release-plan-no-version-format-check`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): plan does not check VERSION's shape, so a malformed VERSION runs the checks and the whole end-to-end suite before jobs.release rejects it.

  A VERSION such as `1.6` is never released, so `plan` says publish and about an hour of end-to-end runner time (tests/e2e/shard.sh: about 3,030 seconds of tests across the six shards, plus each job's start) is spent before the release job stops with "VERSION must look like 1.2.3". Moving the same check into `plan` would fail in seconds.

  Evidence: .github/workflows/release.yml:33 `V="$(tr -d ' \n\r' < VERSION)"` then :36 `gh release view "v$V"` with no format check; the check `^[0-9]+\.[0-9]+\.[0-9]+$` is only at :83, in `jobs.release`, after `checks` and `e2e`.

## `jobs.checks`

- Id: `.github/workflows/release.yml#jobs.checks`
- Page: `/codebase/checking-and-shipping/github/workflows/release/#fn-jobs-checks` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/release.mdx`)

Runs the Checks workflow, `ci.yml`, on the code being released.

- Runs when:
  - workflow `needs: jobs.plan`: only when `publish` is `true`
- Calls:
  - `.github/workflows/ci.yml#jobs.php`
  - `.github/workflows/ci.yml#jobs.phpcs`
  - `.github/workflows/ci.yml#jobs.site`
  - `.github/workflows/ci.yml#jobs.audit`
  - `.github/workflows/ci.yml#jobs.docs`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Passes no inputs, so ci.yml's `docs` input is false and its `docs` job is skipped.

## `jobs.e2e`

- Id: `.github/workflows/release.yml#jobs.e2e`
- Page: `/codebase/checking-and-shipping/github/workflows/release/#fn-jobs-e2e` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/release.mdx`)

Runs the End-to-end workflow, `e2e.yml`, when no earlier run passed on exactly this code.

- Runs when:
  - workflow `needs: jobs.plan`: only when `publish` is `true` and `run` is empty
- Calls:
  - `.github/workflows/e2e.yml#jobs.newest`
  - `.github/workflows/e2e.yml#jobs.e2e`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `jobs.release`

- Id: `.github/workflows/release.yml#jobs.release`
- Page: `/codebase/checking-and-shipping/github/workflows/release/#fn-jobs-release` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/release.mdx`)

Writes the new version, and the WordPress version the tests passed on, into the theme and plugin; checks them again; builds the two zips; and publishes them as release `v<version>`.

- Runs when:
  - workflow `needs: jobs.plan, jobs.checks, jobs.e2e`: `always()`, then: plan succeeded with `publish` true, checks succeeded, and e2e succeeded or was skipped with an earlier passing `run`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `VERSION`: must look like 1.2.3
  - env `GH_TOKEN`: the run's own token, with `contents: write` and `actions: read`; given only to the version check and the publish step (and to the artifact download as `github-token`)
  - other `artifact wp-tested-<tree>-newest`: from plan's `run`, or this run; its `wp-version.txt` must look like 7.1 or 7.1.4
  - other `GitHub release v<version>`: `gh release view` again: every later step is skipped if it now exists
  - other `needs.plan.outputs tree, run`: which artifact to download, and from which run
  - file `careers-industry/inc/updater.php`: `diff` against `careers-industry-core/inc/updater.php`
  - file `package-lock.json`: `npm ci --ignore-scripts`
  - file `careers-industry/inc/site-text.json`: `node tools/site-text.js --check`; and `careers-industry/assets/data/pg-layout-*.json` for `tools/guide-capture.js --validate`
  - file `careers-industry/inc/copy-migration.json`: `node tools/copy-migration.js --check`, against `tools/data/site-text-before-copy-2026-12.json` and `site-text.json`
- Writes:
  - file `careers-industry/style.css`: `Version:` and `Tested up to:`; on the runner only, never committed
  - file `careers-industry/functions.php`: `CI_THEME_VERSION`
  - file `careers-industry-core/careers-industry-core.php`: ` * Version:`, `CIC_VERSION` and ` * Tested up to:`
  - file `careers-industry.zip`: and `careers-industry-core.zip`, with `.min` files from `bash tools/build-assets.sh`, without `.DS_Store`
  - file `SHA256SUMS`
  - other `GitHub release v<version>`: `gh release create`, which also makes the tag `v<version>` on `$GITHUB_SHA` (the commit this run is for); the two zips and SHA256SUMS, notes "Tested with WordPress <version>." plus generated notes
- Sends:
  - http `GitHub's REST API`: `gh release view`, the artifact download, `gh release create`
  - http `the npm registry`: `npm ci --ignore-scripts --no-audit --no-fund`
  - log `the stamped Tested up to and Version lines`: `grep -H`, so a person can see what was written
- Assumes:
  - Before building it runs `node tools/site-text.js --check`, `node tools/copy-migration.js --check`, `node tools/guide-capture.js --validate`, a `diff` of the two `updater.php` copies and `php -l` on every PHP file, with the runner's preinstalled Node and PHP (Node 22 is set up only afterwards).
  - A `sed` line that no longer matches its file changes nothing and fails no step.
  - careers-industry/inc/updater.php (and its copy in the plugin) finds each zip by the name the theme's `functions.php` and the plugin's main file register, checks it against GitHub's SHA-256 digest of the asset, and reads `Tested with WordPress X` from the notes.

Known quirks:

- **question, open** (`release-runs-from-any-branch`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): Release can be started by hand on any branch, and then publishes that branch's code as the release.

  The `push` trigger is limited to `main`, but **Run workflow** can pick any branch. If that branch's `VERSION` isn't released yet, `plan` says publish, the checks and end-to-end tests run on that branch, and `jobs.release` tags and publishes it. `gh release create` marks a new release Latest by default (GitHub decides by date and version), so live sites would offer code that never reached `main`. It needs write access to start, and the checks still gate it. A guard such as `if: github.ref == 'refs/heads/main'` on `plan` would close it, if that is the intent.

  Evidence: .github/workflows/release.yml:8 `workflow_dispatch:` with no branch check anywhere in the file; :161 `gh release create "v$V" ... --target "$GITHUB_SHA"` (the tip of whichever branch was run); careers-industry/inc/updater.php:64 sites install from `/releases/latest`.
