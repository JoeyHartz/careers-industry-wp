# .github/workflows/e2e-suite.yml

The End-to-end suite workflow. Four jobs, each starting its own test WordPress site in Docker and running a quarter of the end-to-end tests in Chromium, and leaving a note when its quarter passed.

This file is the workflow GitHub calls End-to-end suite. It runs every end-to-end test in `tests/e2e/` on one version of WordPress. The tests start a real WordPress site with the theme and plugin installed, then drive a browser through it as a visitor or staff member would.

Page: `/codebase/checking-and-shipping/github/workflows/e2e-suite/` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/e2e-suite.mdx`)

Documented: 1. With facts: 1.

## `jobs.shards`

- Id: `.github/workflows/e2e-suite.yml#jobs.shards`
- Page: `/codebase/checking-and-shipping/github/workflows/e2e-suite/#fn-jobs-shards` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/e2e-suite.mdx`)

Four copies of one job, one per shard. Each starts a test WordPress site in Docker, runs its shard's tests in Chromium, and, if they all pass, saves a small file naming the WordPress version they passed on.

- Runs when:
  - workflow `on: workflow_call`: with input `wp` (`newest` or `oldest`); only e2e.yml's `newest` job calls it, with `newest`
- Calls:
  - `tests/e2e/sites.sh#site`
  - `tests/e2e/sites.sh#each`
  - `tests/e2e/sites.sh#setup`
  - `tests/e2e/sites.sh#specs`
  - `tests/e2e/sites.sh#logs`
- Called by:
  - `.github/workflows/e2e.yml#jobs.newest`
- Reads:
  - request `wp`: the workflow input
  - file `careers-industry/style.css`: `Requires at least`, only for `wp: oldest`
  - file `package-lock.json`: `npm ci`
  - other `actions cache chromium-<os>-<arch>-playwright-<version>`: `~/.cache/ms-playwright`
  - file `tests/e2e/docker-compose.yml`: through `sites.sh` and the `wp core version` step; its defaults pick the images unless `WP_IMAGE`/`CLI_IMAGE` are set
  - file `tests/e2e/shard.sh`: through `sites.sh`'s `specs`: the spec files of the shard
- Writes:
  - env `TREE`: the commit's tree hash, through `$GITHUB_ENV`
  - env `WP_IMAGE`: and `CLI_IMAGE`, only for `wp: oldest`; read by tests/e2e/docker-compose.yml
  - env `PLAYWRIGHT`: the installed Playwright version, for the cache key
  - file `wp-version.txt`: the test site's WordPress version, from `wp core version`
  - other `artifact wp-shard-<tree>-<wp>-<job>`: `wp-version.txt`, only when the shard's tests passed; kept 1 day; read by e2e.yml's `e2e` job
  - other `artifact e2e-report-<wp>-<job>`: only when a step failed: `e2e-report*`, `e2e-results*` (without `.auth`), `wordpress-*.log`, `debug-*.log`; kept 14 days
  - other `actions cache chromium-<os>-<arch>-playwright-<version>`: saved by actions/cache when there was none and the job passed
  - file `careers-industry/assets/**/*.min.js`: and `.min.css`, by `npm run build`; on the runner only
- Sends:
  - http `Docker Hub`: the WordPress, MariaDB and WP-CLI images, through `sites.sh start`
  - http `the npm registry and Playwright's download`: `npm ci`, and Chromium when not cached
  - log `Testing on WordPress <version>`: and `Shard: <n>`, on the run's summary page
- Assumes:
  - Four copies (`matrix.job` 1 to 4), one shard each, `fail-fast: false`, each stopped after 20 minutes.
  - Runs `bash tests/e2e/sites.sh start|test|logs $SHARDS`; `sites.sh`'s `specs` runs `tests/e2e/shard.sh` and Playwright.
  - With `wp: newest`, docker-compose.yml's default image (`wordpress:php8.3-apache`) is the newest WordPress; any other word than `newest` or `oldest` fails the job.

Known quirks:

- **dead-code, intended** (`e2e-suite-oldest-never-runs`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The `wp: oldest` branch (Requires at least image, pinned PHP 8.1 WP-CLI) never runs: the only caller passes `wp: newest`.

  Kept on purpose according to both files' comments. Because it never runs, a break in it (for example the pinned `wordpress:cli-php8.1@sha256:…` digest disappearing, or `wordpress:<min>-php8.1-apache` not existing) would go unnoticed until someone calls it.

  Evidence: .github/workflows/e2e-suite.yml:55-59 (the `oldest` branch); :2-3 comment "it can run the oldest too, which nothing asks for now"; .github/workflows/e2e.yml:28-31 is the only `uses: ./.github/workflows/e2e-suite.yml`, with `wp: newest`; e2e.yml:10-11 says the same.
- **comment-mismatch, open** (`e2e-suite-tree-same-only-if-main-unchanged`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The comment says the tested tree is the same for the pull request and its squash-merge on main; that holds only when main has not changed between the test and the merge.

  On `pull_request`, `actions/checkout` checks out GitHub's merge of the pull request into `main` as `main` was then. If `main` gets another commit before this one is merged, the squash-merge's tree differs and `plan` finds no matching `wp-tested-<tree>-newest`, so Release runs the tests again. The fallback is safe; the comments describe only the usual case. The e2e.yml page already says "when main had not changed in the meantime".

  Evidence: .github/workflows/e2e-suite.yml:41 "its git tree, the same for the pull request and its squash-merge on main"; .github/workflows/release.yml:13-15 "a pull request's run tests the code its squash-merge puts on main".
