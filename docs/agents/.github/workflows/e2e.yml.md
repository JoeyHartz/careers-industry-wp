# .github/workflows/e2e.yml

The End-to-end workflow. Runs the end-to-end suite on the newest WordPress unless a pull request changes only docs, reports the required check "e2e (passed)", and, when every shard passed on the same version, records which code passed so the Release workflow can skip testing it again.

This file is the workflow GitHub calls End-to-end. It runs the end-to-end tests, the ones that try the theme and plugin in a real WordPress site, and keeps a record when they all pass.

Page: `/codebase/checking-and-shipping/github/workflows/e2e/` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/e2e.mdx`)

Documented: 3. With facts: 3.

## `jobs.changes`

- Id: `.github/workflows/e2e.yml#jobs.changes`
- Page: `/codebase/checking-and-shipping/github/workflows/e2e/#fn-jobs-changes` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/e2e.mdx`)

Decides whether there is anything to test: not when every file a pull request changes is under `docs/` or ends in `.md`, which are words for people the tests could not catch.

- Runs when:
  - workflow `on: pull_request`: every pull request, no `paths-ignore`; a newer commit cancels the older run
  - workflow `on: workflow_dispatch`: Run workflow, on any branch
  - workflow `on: workflow_call`: from the Release workflow's `e2e` job
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `git diff --no-renames --name-only HEAD^1 HEAD`: on a pull request only: the files it changes, from its merge commit and `main`; a moved file is listed under its old and its new path
- Writes:
  - other `output test`: `false` only when every changed file is under `docs/` or ends in `.md`; always `true` on a run that isn't a pull request
- Sends:
  - log `Only docs/** and *.md files changed: nothing for the end-to-end tests to catch.`: on the run's summary page
- Assumes:
  - Needs no token permission beyond `contents: read`: a workflow the Release one calls can't have more than Release grants.

## `jobs.newest`

- Id: `.github/workflows/e2e.yml#jobs.newest`
- Page: `/codebase/checking-and-shipping/github/workflows/e2e/#fn-jobs-newest` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/e2e.mdx`)

Runs the whole end-to-end suite on the newest WordPress, by calling `e2e-suite.yml`.

- Runs when:
  - workflow `needs: jobs.changes`: skipped unless `test` is `true`
- Calls:
  - `.github/workflows/e2e-suite.yml#jobs.shards`
- Called by:
  - `.github/workflows/release.yml#jobs.e2e`
- Assumes:
  - Passes `wp: newest`; nothing calls the suite with `oldest`.

## `jobs.e2e`

- Id: `.github/workflows/e2e.yml#jobs.e2e`
- Page: `/codebase/checking-and-shipping/github/workflows/e2e/#fn-jobs-e2e` (`docs/site/src/content/docs/codebase/checking-and-shipping/github/workflows/e2e.mdx`)

The required check "e2e (passed)". Passes when there was nothing to test, fails when the suite didn't pass, and otherwise checks that all four shards left a note, on one WordPress version, then records the code's tree and that version as the artifact `wp-tested-<tree>-newest`.

- Runs when:
  - workflow `needs: jobs.changes, jobs.newest`: `!cancelled()`: runs whatever they did, so the required check always reports
- Called by:
  - `.github/workflows/release.yml#jobs.e2e`
- Reads:
  - other `artifacts wp-shard-<tree>-newest-*`: from this run; fails unless all four exist and name one WordPress version
- Writes:
  - env `TREE`: the commit's tree hash, through `$GITHUB_ENV`; only when the suite passed
  - file `wp-version.txt`: the one WordPress version
  - other `artifact wp-tested-<tree>-newest`: `wp-version.txt`, kept 14 days; searched for by release.yml's `plan` and read by its `release` job
- Sends:
  - log `Nothing to test: only docs/** and *.md files changed.`: on the run's summary page; the check passes
  - log `::error::The end-to-end tests didn't pass (changes: <result>, suite: <result>)`: the check fails, which blocks the merge
  - log `Every shard passed on WordPress <version>`: on the run's summary page
  - log `::error::Shard <n> has no result`: or `The shards ran on different WordPress versions`
- Assumes:
  - The tree of the commit checked out here is the tree the shards tested: both check out the same commit of the same run.
