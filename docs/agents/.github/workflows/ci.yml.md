# .github/workflows/ci.yml

The Checks workflow. PHP syntax and dev/checks.php on two PHP versions, the coding standards, the tools' own checks, known security problems in the tools, and the Learn site's checks, on every pull request and before every release.

This file is the workflow GitHub calls Checks. It runs the quick checks of the theme and the plugin: that every PHP file can be read, that the rules in `dev/checks.php` hold, that the code follows the coding standards, that the files the tools make are up to date, and that none of the tools has a known security problem. It can also check this Learn site.

Page: `/codebase/checking-and-shipping/github/workflows/ci/` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/ci.mdx`)

Documented: 5. With facts: 5.

## `jobs.php`

- Id: `.github/workflows/ci.yml#jobs.php`
- Page: `/codebase/checking-and-shipping/github/workflows/ci/#fn-jobs-php` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/ci.mdx`)

Checks that every PHP file of the theme and plugin can be read by PHP, and runs `dev/checks.php`, once on PHP 8.0 and once on PHP 8.3.

- Runs when:
  - workflow `on: pull_request`: every new commit of a pull request; a newer commit cancels the older run
  - workflow `on: workflow_dispatch`: Run workflow, on any branch
  - workflow `on: workflow_call`: from the Release workflow's `checks` job
- Called by:
  - `.github/workflows/release.yml#jobs.checks`
- Reads:
  - file `careers-industry/**/*.php`: and `careers-industry-core/**/*.php`: every PHP file, through `php -l`
  - file `dev/checks.php`: run with `php dev/checks.php`
- Sends:
  - log `php -l and dev/checks.php output`: in the job's log; the job fails on the first failing step
- Assumes:
  - Runs twice, as a matrix: PHP 8.0 (the `Requires PHP` of the theme and plugin) and PHP 8.3, each on a fresh `ubuntu-latest` runner.
  - The token can only read the repository (`permissions: contents: read`).

## `jobs.phpcs`

- Id: `.github/workflows/ci.yml#jobs.phpcs`
- Page: `/codebase/checking-and-shipping/github/workflows/ci/#fn-jobs-phpcs` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/ci.mdx`)

Checks the theme's and plugin's PHP against the WordPress coding standards, the formatting and security rules set in `.phpcs.xml.dist`.

- Runs when:
  - workflow `on: pull_request`
  - workflow `on: workflow_dispatch`
  - workflow `on: workflow_call`: from the Release workflow's `checks` job
- Called by:
  - `.github/workflows/release.yml#jobs.checks`
- Reads:
  - file `careers-industry/**/*.php`: and `careers-industry-core/**/*.php`: the folders `.phpcs.xml.dist` names
  - file `composer.json`
  - file `composer.lock`: `composer install` installs the coding standards at these versions into `vendor/`
  - file `.phpcs.xml.dist`: `vendor/bin/phpcs` reads its folders and rules
- Sends:
  - http `Composer's package servers`: `composer install` downloads the tools
  - log `phpcs report`: every line that breaks a rule; fails the job

## `jobs.site`

- Id: `.github/workflows/ci.yml#jobs.site`
- Page: `/codebase/checking-and-shipping/github/workflows/ci/#fn-jobs-site` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/ci.mdx`)

Checks that the theme's and plugin's copies of the update checker match, that they agree on the oldest WordPress, that every script can be read, and that each file a tool makes is up to date; then makes sure the release's smaller files can be built.

- Runs when:
  - workflow `on: pull_request`
  - workflow `on: workflow_dispatch`
  - workflow `on: workflow_call`: from the Release workflow's `checks` job
- Called by:
  - `.github/workflows/release.yml#jobs.checks`
- Reads:
  - file `careers-industry/inc/updater.php`: `diff` against `careers-industry-core/inc/updater.php`, and its `MIN_WP`
  - file `careers-industry-core/inc/updater.php`
  - file `careers-industry/style.css`: `Requires at least`
  - file `careers-industry-core/careers-industry-core.php`: ` * Requires at least`
  - file `package-lock.json`: `npm ci --ignore-scripts`
  - file `careers-industry/inc/site-text.json`: `node tools/site-text.js --check` compares it with what the code would make; `tools/guide-capture.js --validate` reads its design types
  - file `careers-industry/assets/data/pg-layout-*.json`: `node tools/guide-capture.js --validate`
  - file `careers-industry/inc/copy-migration.json`: `node tools/copy-migration.js --check` compares it with what the old and new wording defaults make
  - file `careers-industry/patterns/*.php`: `python3 tools/patterns.py --check` builds them in a temporary folder and compares
  - file `careers-industry/assets/js/**/*.js`: `node --check`, `tools/prune-sections.js --check` and `tools/build-assets.sh` (with `careers-industry/assets/css/*.css`)
- Writes:
  - file `careers-industry/assets/**/*.min.js`: and `.min.css`, by `bash tools/build-assets.sh`; on the runner only, thrown away with it
- Sends:
  - http `the npm registry`: `npm ci` downloads the build tools
  - log `theme <T>, plugin <P>, updater <U>`: the three oldest-WordPress versions it compared
- Assumes:
  - Runs `node --check` on `careers-industry/assets/js/*.js`, `careers-industry/assets/js/sections/*.js`, `careers-industry-core/assets/*.js` and `tools/*.js`, then `node tools/prune-sections.js --check`, `node tools/site-text.js --check`, `node tools/guide-capture.js --validate`, `python3 tools/patterns.py --check` and `bash tools/build-assets.sh`. These scripts' top-level code is not a unit, so they are not in `calls`.
  - No setup step for Node or Python: it uses the versions preinstalled on `ubuntu-latest`.
  - The oldest-WordPress step fails when the theme's `Requires at least` is empty, or the plugin's or `MIN_WP` differs from it.

## `jobs.audit`

- Id: `.github/workflows/ci.yml#jobs.audit`
- Page: `/codebase/checking-and-shipping/github/workflows/ci/#fn-jobs-audit` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/ci.mdx`)

Asks npm and Composer whether any tool the checks and tests use, at the exact version installed, has a known security problem.

- Runs when:
  - workflow `on: pull_request`
  - workflow `on: workflow_dispatch`
  - workflow `on: workflow_call`: from the Release workflow's `checks` job
- Called by:
  - `.github/workflows/release.yml#jobs.checks`
- Reads:
  - file `package-lock.json`: `npm audit --audit-level=high`
  - file `composer.lock`: `composer audit --locked`
- Sends:
  - http `npm's and Composer's security advisory services`: the locked packages and versions
  - log `audit report`: npm fails only on high or critical; Composer on any advisory it reports
- Assumes:
  - Nothing is installed first: both audits read the lockfiles. npm is the one preinstalled on the runner.
  - Can fail with no change to the code, when a new advisory is published for a locked version.

## `jobs.docs`

- Id: `.github/workflows/ci.yml#jobs.docs`
- Page: `/codebase/checking-and-shipping/github/workflows/ci/#fn-jobs-docs` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/ci.mdx`)

Checks this Learn site in `docs/site/`: that its agent reference is up to date, that it builds, and that its own tests pass.

- Runs when:
  - workflow `on: pull_request`
  - workflow `on: workflow_dispatch`: unless the `docs` input is unticked (it defaults to true)
  - workflow `on: workflow_call`: when the caller passes `docs: true` (or, by the `if:`, when the caller's own run was started by a pull request; none is now). The Release workflow passes nothing and is started by a push or Run workflow, so it is skipped there
- Called by:
  - `.github/workflows/release.yml#jobs.checks`
- Reads:
  - file `docs/site/package-lock.json`: `npm ci` and the npm cache key
  - file `docs/agents/`: `npm run agents -- --check` compares it with what the pages, facts and notes make
  - file `docs/site/coverage.config.json`: `strict`, through `npm run check`'s coverage step
- Sends:
  - http `the npm registry`: `npm ci`; and Playwright's download of Chromium
  - log `coverage summary`: the coverage script appends it to the run's summary page
- Assumes:
  - Runs `npm run agents -- --check` and then `npm run check`, which runs the same agents check again before it builds and tests the site.
  - PHP 8.3 is installed because the Learn site's index uses PHP's tokenizer to find PHP functions; Node is 24.
  - Stopped after 20 minutes (`timeout-minutes: 20`).
