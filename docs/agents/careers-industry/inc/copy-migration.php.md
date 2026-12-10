# careers-industry/inc/copy-migration.php

The one-time copy migration. When the site's default wording changes, it moves wording that pages saved, and that still equals the old default, to the new default, and keeps everything Joey edited by hand.

Most of the site's wording has a default in the code, and a page shows the default until someone edits it. When a developer changes a default, every field nobody edited shows the new wording at once. Some wording, though, was saved in the page itself, so the new default never reaches it:

Page: `/codebase/careers-industry/inc/copy-migration-php/` (`docs/site/src/content/docs/codebase/careers-industry/inc/copy-migration-php.mdx`)

Documented: 12. With facts: 12.

## `ci_copy_map`

- Id: `careers-industry/inc/copy-migration.php#ci_copy_map`
- Page: `/codebase/careers-industry/inc/copy-migration-php/#fn-ci_copy_map` (`docs/site/src/content/docs/codebase/careers-industry/inc/copy-migration-php.mdx`)

Reads the map, `inc/copy-migration.json`, and hands it back as an array, or an empty array when the file is missing or isn't JSON.

- Runs when:
  - hook `init`: the file's anonymous function, at priority 40, only while `CI_COPY_FINAL` is true and `ci_copy_v` differs from `CI_COPY_VERSION`
  - rest `POST /ci-e2e/v1/copy-migrate/proof`: the test site's proof route: the old defaults it saves on the proof pages, and the map it runs
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `careers-industry/inc/copy-migration.json`
- Assumes:
  - A missing or unreadable file gives `[]`, which `ci_copy_should_run()` treats as nothing to do.
  - A site whose `ci_copy_v` equals `CI_COPY_VERSION`, or while `CI_COPY_FINAL` is false, never reads it.

## `ci_copy_same`

- Id: `careers-industry/inc/copy-migration.php#ci_copy_same`
- Page: `/codebase/careers-industry/inc/copy-migration-php/#fn-ci_copy_same` (`docs/site/src/content/docs/codebase/careers-industry/inc/copy-migration-php.mdx`)

Says whether two saved values are the same wording: the same text, or lists and objects with the same contents. The order of an object's keys doesn't matter; the order of a list does.

- Called by:
  - `careers-industry/inc/copy-migration.php#ci_copy_migrate_blocks`
  - `careers-industry/inc/copy-migration.php#ci_copy_migrate_option`
  - `careers-industry/inc/copy-migration.php#ci_copy_step`
- Assumes:
  - PURE. An array whose keys aren't 0, 1, 2… in order is an object: its keys are sorted before comparing, at every level; a list keeps its order.
  - Compares with `===`, so the text `'1'` and the number `1` differ.

## `ci_copy_attrs`

- Id: `careers-industry/inc/copy-migration.php#ci_copy_attrs`
- Page: `/codebase/careers-industry/inc/copy-migration-php/#fn-ci_copy_attrs` (`docs/site/src/content/docs/codebase/careers-industry/inc/copy-migration-php.mdx`)

Writes a block's attributes as WordPress writes them inside a block comment, so a changed block reads like one the editor saved.

- Called by:
  - `careers-industry/inc/copy-migration.php#ci_copy_migrate_blocks`
- Assumes:
  - PURE. Writes `--`, `<`, `>`, `&` and `\"` as `\u` codes, as WordPress's `serialize_block_attributes()` does.

## `ci_copy_pairs`

- Id: `careers-industry/inc/copy-migration.php#ci_copy_pairs`
- Page: `/codebase/careers-industry/inc/copy-migration-php/#fn-ci_copy_pairs` (`docs/site/src/content/docs/codebase/careers-industry/inc/copy-migration-php.mdx`)

Collects the strings to replace in converted pages, old to new, from the map's `text` lists, leaving out any that are too short or would grow on each run.

- Called by:
  - `careers-industry/inc/copy-migration.php#ci_copy_migrate_blocks`
- Assumes:
  - PURE. Keeps a `[ old, new ]` pair from a field's `text` only when the old string is 20 characters or more (`mb_strlen`) and the new string doesn't hold it.
  - A later pair with the same old string replaces an earlier one.

## `ci_copy_html`

- Id: `careers-industry/inc/copy-migration.php#ci_copy_html`
- Page: `/codebase/careers-industry/inc/copy-migration-php/#fn-ci_copy_html` (`docs/site/src/content/docs/codebase/careers-industry/inc/copy-migration-php.mdx`)

Replaces each old string in a piece of a page's HTML with its new one, both as it was typed and as a converted page saved it, and counts the replacements.

- Called by:
  - `careers-industry/inc/copy-migration.php#ci_copy_migrate_blocks`
- Assumes:
  - PURE, apart from adding to `$n`, which it takes by reference.
  - For an old string without `<`, also replaces its escaped forms (`htmlspecialchars` with and without quotes), as `convert.php` writes plain wording; a new string with `<` goes in as written.

## `ci_copy_eyebrow`

- Id: `careers-industry/inc/copy-migration.php#ci_copy_eyebrow`
- Page: `/codebase/careers-industry/inc/copy-migration-php/#fn-ci_copy_eyebrow` (`docs/site/src/content/docs/codebase/careers-industry/inc/copy-migration-php.mdx`)

In an eyebrow paragraph, turns the em-dash after what a converter wrote first (a section number, "Illinois Design Expo", "Events" or a page's group label such as "Partners") into a middle dot ("01 — For students" becomes "01 · For students"), and counts each change.

- Called by:
  - `careers-industry/inc/copy-migration.php#ci_copy_migrate_blocks`
- Assumes:
  - PURE, apart from adding to `$n`, which it takes by reference.
  - Only a `<p>` whose `class` attribute holds `is-style-eyebrow`, and only an em-dash (typed, `&mdash;` or `&#8212;`) right after, at the start of its text, a number such as `01` or `2.3`, "Illinois Design Expo", "Events" or one of `$labels` (as given, decoded, or escaped with or without quotes).
  - When `preg_replace_callback` fails it hands back the HTML unchanged and counts nothing; the pattern has no `u` flag, so invalid UTF-8 doesn't make it fail.

## `ci_copy_eyebrow_labels`

- Id: `careers-industry/inc/copy-migration.php#ci_copy_eyebrow_labels`
- Page: `/codebase/careers-industry/inc/copy-migration-php/#fn-ci_copy_eyebrow_labels` (`docs/site/src/content/docs/codebase/careers-industry/inc/copy-migration-php.mdx`)

The group labels a converted page may have written first in its eyebrow: the map's `eyebrows` and any "› Group" label saved in the `ci_site_text` option.

- Called by:
  - `careers-industry/inc/copy-migration.php#ci_copy_migrate_run`
- Reads:
  - option `ci_site_text`: passed in by the caller as `$saved`, its values for keys ending in ` › Group`
- Assumes:
  - PURE. Only the map's `eyebrows` and saved ` › Group` values are labels; nothing else becomes an anchor.

## `ci_copy_step`

- Id: `careers-industry/inc/copy-migration.php#ci_copy_step`
- Page: `/codebase/careers-industry/inc/copy-migration-php/#fn-ci_copy_step` (`docs/site/src/content/docs/codebase/careers-industry/inc/copy-migration-php.mdx`)

Moves one guide step's old wording to the new. It finds the old step this one came from and that step's new one; if the step is unchanged it becomes the new step, and if Joey edited it, only the fields he left alone move.

- Calls:
  - `careers-industry/inc/copy-migration.php#ci_copy_same`
- Called by:
  - `careers-industry/inc/copy-migration.php#ci_copy_migrate_blocks`
- Assumes:
  - PURE, apart from adding to `$n`.
  - Only map fields whose key starts with the guide's group (`Resume guide|`, `Portfolio guide|`) and whose old default is a list are searched.
  - With no match, or two old steps scoring the same, the step is handed back unchanged.
  - The new step is the one with the same `k`; for a step without `k`, the place the field's `steps` names (`null`: none), or without `steps` the one new step with the same `n`, or the same place when the old and new lists are as long.

## `ci_copy_migrate_blocks`

- Id: `careers-industry/inc/copy-migration.php#ci_copy_migrate_blocks`
- Page: `/codebase/careers-industry/inc/copy-migration-php/#fn-ci_copy_migrate_blocks` (`docs/site/src/content/docs/codebase/careers-industry/inc/copy-migration-php.mdx`)

Moves a page's saved wording from the old defaults to the new: section fields equal to their old default are removed, guide steps go through `ci_copy_step`, and the HTML of other blocks gets the map's string replacements and the eyebrow rule (`ci_copy_eyebrow`). It hands back the new content and the number of changes.

- Runs when:
  - test `dev/checks.php`: the `copy migration` checks
- Calls:
  - `careers-industry/inc/copy-migration.php#ci_copy_pairs`
  - `careers-industry/inc/copy-migration.php#ci_copy_html`
  - `careers-industry/inc/copy-migration.php#ci_copy_eyebrow`
  - `careers-industry/inc/copy-migration.php#ci_copy_same`
  - `careers-industry/inc/copy-migration.php#ci_copy_step`
  - `careers-industry/inc/copy-migration.php#ci_copy_attrs`
- Called by:
  - `careers-industry/inc/copy-migration.php#ci_copy_migrate_run`
- Assumes:
  - PURE. Works on the saved text, not on `parse_blocks()`: only `ci/section` and `ci/guide-step` comments are rewritten, and only when they changed, so every other block stays byte for byte.
  - HTML inside an open `ci/section` block is skipped.
  - A `ci/guide-step` block without `kind` is a resume step (`kind`'s default, which the editor doesn't save).

## `ci_copy_migrate_option`

- Id: `careers-industry/inc/copy-migration.php#ci_copy_migrate_option`
- Page: `/codebase/careers-industry/inc/copy-migration-php/#fn-ci_copy_migrate_option` (`docs/site/src/content/docs/codebase/careers-industry/inc/copy-migration-php.mdx`)

Removes from the `ci_site_text` option each piece of wording that equals its key's old default, so the new default shows. Everything else stays.

- Runs when:
  - test `dev/checks.php`: the `copy migration` checks
- Calls:
  - `careers-industry/inc/copy-migration.php#ci_copy_same`
- Called by:
  - `careers-industry/inc/copy-migration.php#ci_copy_migrate_run`
- Assumes:
  - PURE. Removes a key only when the map has an `old` for it and the saved value equals it.

## `ci_copy_should_run`

- Id: `careers-industry/inc/copy-migration.php#ci_copy_should_run`
- Page: `/codebase/careers-industry/inc/copy-migration-php/#fn-ci_copy_should_run` (`docs/site/src/content/docs/codebase/careers-industry/inc/copy-migration-php.mdx`)

Says whether the `init` function should run the migration with a map: only a final map, with a version and fields, that the site hasn't run yet.

- Runs when:
  - hook `init`: the file's anonymous function, at priority 40, when `CI_COPY_FINAL` is true and `ci_copy_v` differs from `CI_COPY_VERSION`
  - test `dev/checks.php`: the `copy migration` checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE.
  - Only `"final": true` (the boolean) runs: a phase's partial map (`final` false) never marks a site migrated.
  - An empty map, one without a version, or one whose version equals `$done` doesn't run.

## `ci_copy_migrate_run`

- Id: `careers-industry/inc/copy-migration.php#ci_copy_migrate_run`
- Page: `/codebase/careers-industry/inc/copy-migration-php/#fn-ci_copy_migrate_run` (`docs/site/src/content/docs/codebase/careers-industry/inc/copy-migration-php.mdx`)

Runs the migration with a map: over the `ci_site_text` option, and over every page, in any status. It saves each page that changed and writes one line for it in the activity log.

- Runs when:
  - hook `init`: the file's anonymous function, once per map `version`, when `ci_copy_should_run()` says so (a final map with fields; `ci_copy_v` differs); it sets `ci_copy_v` first
  - rest `POST /ci-e2e/v1/copy-migrate`: the test site's route, with a test's map, whatever its `final`
  - rest `POST /ci-e2e/v1/copy-migrate/proof`: the test site's proof route, with the real map, over every page (the proof pages among them)
- Calls:
  - `careers-industry/inc/copy-migration.php#ci_copy_migrate_option`
  - `careers-industry/inc/copy-migration.php#ci_copy_eyebrow_labels`
  - `careers-industry/inc/copy-migration.php#ci_copy_migrate_blocks`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `ci_site_text`
  - post `page`: every page in any status
- Writes:
  - option `ci_site_text`: only when a key was removed
  - post `page`: `post_content` of each page that changed, with the kses filters off
- Sends:
  - log `copy_migrated`: one activity log line per changed page, as the System, when the plugin is on
