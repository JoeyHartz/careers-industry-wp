# tools/copy-migration.js

The tool that writes careers-industry/inc/copy-migration.json, the map of every wording default that changed since the copy revision began, or checks that the saved map is current.

When a wording default changes, pages that saved the old default keep showing it. The theme's one-time copy migration moves that saved wording to the new default, and it needs a map of what changed. This tool writes that map, `careers-industry/inc/copy-migration.json`.

Page: `/codebase/checking-and-shipping/tools/copy-migration/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Documented: 6. With facts: 6.

## `defaults`

- Id: `tools/copy-migration.js#defaults`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-defaults` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Reads a list of defaults and hands back each wording key with its default.

- Called by:
  - `tools/copy-migration.js#build`
- Reads:
  - file `tools/data/site-text-before-copy-2026-12.json`
  - file `careers-industry/inc/site-text.json`
- Assumes:
  - The file has a `fields` list of `{ k, d }`; anything else throws.

## `strings`

- Id: `tools/copy-migration.js#strings`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-strings` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Collects every piece of text in a default, however deep it sits in lists and objects.

- Called by:
  - `tools/copy-migration.js#build`
- Assumes:
  - PURE. An object's keys are left out: only its values are wording.

## `changed`

- Id: `tools/copy-migration.js#changed`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-changed` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Lists the pieces of text that differ between an old default and a new one, compared place by place.

- Called by:
  - `tools/copy-migration.js#build`
- Assumes:
  - PURE. Compares lists by place and objects by key; values of different kinds make no pair.

## `count`

- Id: `tools/copy-migration.js#count`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-count` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Counts how often a string appears in a list of texts.

- Called by:
  - `tools/copy-migration.js#build`
- Assumes:
  - PURE. Counts appearances that don't overlap.

## `sorted`

- Id: `tools/copy-migration.js#sorted`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-sorted` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Hands back a copy of a value with every object's keys in alphabetical order, at every level. Lists keep their order.

- Called by:
  - `tools/copy-migration.js#build`
- Assumes:
  - PURE. Lists keep their order.

## `build`

- Id: `tools/copy-migration.js#build`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-build` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Works out the map: for each key whose default changed, its old and new default, and the strings safe to replace in converted pages. Hands it back as the text of the file.

- Runs when:
  - cli `node tools/copy-migration.js`: also `npm run copy-map`; with `--check` in the Checks and Release workflows
- Calls:
  - `tools/copy-migration.js#defaults`
  - `tools/copy-migration.js#strings`
  - `tools/copy-migration.js#changed`
  - `tools/copy-migration.js#count`
  - `tools/copy-migration.js#sorted`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `careers-industry/inc/copy-migration.json`: the text the top-level code writes, or compares with `--check`
- Assumes:
  - A key in only one of the two lists is left out: keys are never renamed.
  - A `text` pair's old string is 20 characters or more, appears once in all the old defaults and nowhere in the new ones.
