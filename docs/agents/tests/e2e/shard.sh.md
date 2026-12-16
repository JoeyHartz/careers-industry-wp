# tests/e2e/shard.sh

Prints the spec files of one of the six end-to-end shards. Shards 1 to 5 are fixed lists balanced by time; shard 6 is every other spec, so a new spec is always run.

Run one after another, the end-to-end specs take about an hour on a CI runner. So the suite is cut into six shards: six groups of spec files, each run at the same time on a test site of its own. This shell script says which specs are in which shard. Given a shard's number, it prints that shard's spec names, one per line.

Page: `/codebase/checking-and-shipping/tests/e2e/shard/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/shard.mdx`)

Documented: 2. With facts: 2.

## `all`

- Id: `tests/e2e/shard.sh#all`
- Page: `/codebase/checking-and-shipping/tests/e2e/shard/#fn-all` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/shard.mdx`)

Prints the name of every spec file in the folder, without `.spec.js`.

- Runs when:
  - call `tests/e2e/shard.sh`: the top-level `case`, for shard 6: its list goes through `grep -vxF` to drop every spec named in `ONE` to `FIVE`
  - cli `bash tests/e2e/shard.sh 6`: run by `specs` in `tests/e2e/sites.sh`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `tests/e2e/specs/*.spec.js`: the file names only
- Sends:
  - output `spec names`: one per line, without `.spec.js`, in the shell's name order
- Assumes:
  - The script has already moved into `tests/e2e/specs/`.

## `pick`

- Id: `tests/e2e/shard.sh#pick`
- Page: `/codebase/checking-and-shipping/tests/e2e/shard/#fn-pick` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/shard.mdx`)

Prints each spec name in a list, after checking its file exists. A name with no file stops the script with an error.

- Runs when:
  - call `tests/e2e/shard.sh`: the top-level `case`, for shards 1 to 5, with `ONE`, `TWO`, `THREE`, `FOUR` or `FIVE`
  - cli `bash tests/e2e/shard.sh 1|2|3|4|5`: run by `specs` in `tests/e2e/sites.sh`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `tests/e2e/specs/<name>.spec.js`: only whether each named spec exists
- Sends:
  - output `spec names`: one per line, in the list's own order
  - log `No spec <name> (update tests/e2e/shard.sh)`: on standard error; the script then ends with exit code 1
- Assumes:
  - The list is one string of names separated by spaces, left unquoted so the shell splits it.
