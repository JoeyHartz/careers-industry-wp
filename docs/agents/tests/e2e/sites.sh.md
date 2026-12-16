# tests/e2e/sites.sh

Starts, tests, logs and stops end-to-end test sites, one per shard, side by side when more than one shard is named. The End-to-end suite workflow runs it with one shard per job.

This shell script runs the end-to-end suite shard by shard, each shard on a test site of its own. You give it a command and one or more shard numbers:

Page: `/codebase/checking-and-shipping/tests/e2e/sites/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/sites.mdx`)

Documented: 6. With facts: 6.

## `site`

- Id: `tests/e2e/sites.sh#site`
- Page: `/codebase/checking-and-shipping/tests/e2e/sites/#fn-site` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/sites.mdx`)

Points the commands after it at the site of the k-th shard named, counting from 0, by setting its port and its Docker Compose project name.

- Runs when:
  - call `tests/e2e/sites.sh`: the `start` command's loop, which starts each site's containers one after another
- Called by:
  - `.github/workflows/e2e-suite.yml#jobs.shards`
  - `tests/e2e/sites.sh#each`
- Writes:
  - env `E2E_PORT`: 8888 plus the shard's place in the list
  - env `COMPOSE_PROJECT_NAME`: `ci-e2e` for the first, `ci-e2e-2`, `ci-e2e-3`… after
- Assumes:
  - It runs in a subshell, so the two variables reach only the commands of that one site.

## `each`

- Id: `tests/e2e/sites.sh#each`
- Page: `/codebase/checking-and-shipping/tests/e2e/sites/#fn-each` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/sites.mdx`)

Runs one of the file's functions for every shard at once, each on its own site, marks each line of output with its shard, and fails if any of them failed.

- Runs when:
  - call `tests/e2e/sites.sh`: the top-level `case`: `start` (with `setup`), `test` (`specs`), `logs` (`logs`) and `stop` (`down`)
  - cli `bash tests/e2e/sites.sh start|test|logs|stop <shard>…`: the End-to-end suite workflow's `shards` job runs `start`, `test`, and `logs` after a failure
- Calls:
  - `tests/e2e/sites.sh#site`
  - `tests/e2e/sites.sh#setup`
  - `tests/e2e/sites.sh#specs`
  - `tests/e2e/sites.sh#logs`
  - `tests/e2e/sites.sh#down`
- Called by:
  - `.github/workflows/e2e-suite.yml#jobs.shards`
- Sends:
  - output `[shard <n>] …`: every line the function prints, marked with its shard
- Assumes:
  - Its first argument names one of the file's functions; it runs that one, once per shard, all at the same time in the background.
  - It waits for every shard and fails if any one failed, so one shard's failure never stops the others early.

## `setup`

- Id: `tests/e2e/sites.sh#setup`
- Page: `/codebase/checking-and-shipping/tests/e2e/sites/#fn-setup` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/sites.mdx`)

Sets up one site with `setup.sh`: a fresh WordPress with the theme, plugin and test people.

- Runs when:
  - cli `bash tests/e2e/sites.sh start <shard>…`: the command hands `setup` to `each`
- Called by:
  - `.github/workflows/e2e-suite.yml#jobs.shards`
  - `tests/e2e/sites.sh#each`
- Reads:
  - env `E2E_PORT`: and `COMPOSE_PROJECT_NAME`, set by `site`, which `setup.sh` uses to pick the site
- Assumes:
  - The site's containers are already running (`start` brings them up first).

## `specs`

- Id: `tests/e2e/sites.sh#specs`
- Page: `/codebase/checking-and-shipping/tests/e2e/sites/#fn-specs` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/sites.mdx`)

Runs one shard's specs with Playwright, against that shard's site.

- Runs when:
  - cli `bash tests/e2e/sites.sh test <shard>…`: the command hands `specs` to `each`
- Called by:
  - `.github/workflows/e2e-suite.yml#jobs.shards`
  - `tests/e2e/sites.sh#each`
- Reads:
  - env `E2E_PORT`: read by `tests/e2e/site.js` inside Playwright, so the tests go to this shard's site and its results to its own folder
- Writes:
  - file `e2e-results*/`: and `e2e-report*/` in CI, through Playwright
- Sends:
  - output `Specs: <names>`: then Playwright's own report
- Assumes:
  - When `tests/e2e/shard.sh` fails (an unknown spec name, or nothing left for shard 6), the script's `set -e` and `pipefail` stop `specs` before Playwright starts, so it never runs the whole suite by mistake.

## `logs`

- Id: `tests/e2e/sites.sh#logs`
- Page: `/codebase/checking-and-shipping/tests/e2e/sites/#fn-logs` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/sites.mdx`)

Saves one site's web server log and PHP debug log to files at the top of the repository.

- Runs when:
  - cli `bash tests/e2e/sites.sh logs <shard>…`: the End-to-end suite workflow runs it only when a step failed
- Called by:
  - `.github/workflows/e2e-suite.yml#jobs.shards`
  - `tests/e2e/sites.sh#each`
- Reads:
  - other `the `wordpress` container's log`: `docker compose logs wordpress`: the web server's log
  - file `/var/www/html/wp-content/debug.log`: inside the `wordpress` container
- Writes:
  - file `wordpress-<shard>.log`
  - file `debug-<shard>.log`
- Assumes:
  - Never fails: each command ends with `|| true`, so a missing log leaves an empty or partial file.

## `down`

- Id: `tests/e2e/sites.sh#down`
- Page: `/codebase/checking-and-shipping/tests/e2e/sites/#fn-down` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/sites.mdx`)

Stops one site and deletes its data.

- Runs when:
  - cli `bash tests/e2e/sites.sh stop <shard>…`: the command hands `down` to `each`
- Called by:
  - `tests/e2e/sites.sh#each`
- Writes:
  - other `the site's containers and its `wp` volume`: removed by `docker compose down -v`; the database lives in memory and goes with its container
