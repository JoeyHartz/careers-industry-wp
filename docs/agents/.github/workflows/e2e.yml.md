# .github/workflows/e2e.yml

The End-to-end workflow. Runs the end-to-end suite on the newest WordPress and, when every shard passed on the same version, records which code passed so the Release workflow can skip testing it again.

This file is the workflow GitHub calls End-to-end. It runs the end-to-end tests, the ones that try the theme and plugin in a real WordPress site, and keeps a record when they all pass.

Page: `/codebase/checking-and-shipping/github/workflows/e2e/` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/e2e.mdx`)

Documented: 2. With facts: 2.

## `jobs.newest`

- Id: `.github/workflows/e2e.yml#jobs.newest`
- Page: `/codebase/checking-and-shipping/github/workflows/e2e/#fn-jobs-newest` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/e2e.mdx`)

Runs the whole end-to-end suite on the newest WordPress, by calling `e2e-suite.yml`.

- Runs when:
  - workflow `on: pull_request`: `paths-ignore`: not when every changed file matches `docs/**` or `**/*.md`; a newer commit cancels the older run
  - workflow `on: workflow_dispatch`: Run workflow, on any branch
  - workflow `on: workflow_call`: from the Release workflow's `e2e` job
- Calls:
  - `.github/workflows/e2e-suite.yml#jobs.shards`
- Called by:
  - `.github/workflows/release.yml#jobs.e2e`
- Assumes:
  - Passes `wp: newest`; nothing calls the suite with `oldest`.

## `jobs.e2e`

- Id: `.github/workflows/e2e.yml#jobs.e2e`
- Page: `/codebase/checking-and-shipping/github/workflows/e2e/#fn-jobs-e2e` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/e2e.mdx`)

Checks that all four shards left a note, on one WordPress version, then records the code's tree and that version as the artifact `wp-tested-<tree>-newest`.

- Runs when:
  - workflow `needs: jobs.newest`: skipped unless every shard passed
- Called by:
  - `.github/workflows/release.yml#jobs.e2e`
- Reads:
  - other `artifacts wp-shard-<tree>-newest-*`: from this run; fails unless all four exist and name one WordPress version
- Writes:
  - env `TREE`: the commit's tree hash, through `$GITHUB_ENV`
  - file `wp-version.txt`: the one WordPress version
  - other `artifact wp-tested-<tree>-newest`: `wp-version.txt`, kept 14 days; searched for by release.yml's `plan` and read by its `release` job
- Sends:
  - log `Every shard passed on WordPress <version>`: on the run's summary page
  - log `::error::Shard <n> has no result`: or `The shards ran on different WordPress versions`
- Assumes:
  - The tree of the commit checked out here is the tree the shards tested: both check out the same commit of the same run.
