# tools/copy-migration.js

The tool that writes careers-industry/inc/copy-migration.json, the map of every wording default that changed since the copy revision began, or checks that the saved map is current.

When a wording default changes, pages that saved the old default keep showing it. The theme's one-time copy migration moves that saved wording to the new default, and it needs a map of what changed. This tool writes that map, `careers-industry/inc/copy-migration.json`.

Page: `/codebase/checking-and-shipping/tools/copy-migration/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Documented: 10. With facts: 10.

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

## `byHeadline`

- Id: `tools/copy-migration.js#byHeadline`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-byHeadline` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Pairs two lists of tiles by headline: for each old tile, the place of the new tile with the same `t`. Lists that aren't tiles, or that have one headline twice, get `null`, and `changed` pairs them by place.

- Calls:
  - `tools/copy-migration.js#byHeadline.ts`
- Called by:
  - `tools/copy-migration.js#changed`
- Assumes:
  - PURE. Hands back `null` (pair by place) unless both lists are non-empty lists of objects with a text `t`, with no `t` twice on either side.
  - An old item whose `t` is not in the new list gets -1.

## `byHeadline.ts`

- Id: `tools/copy-migration.js#byHeadline.ts`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-byHeadline-ts` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

A list's headlines, when every item is an object with a text `t`; otherwise `null`.

- Called by:
  - `tools/copy-migration.js#byHeadline`
- Assumes:
  - PURE. An empty list, or one with any item that is not an object with a text `t`, gives `null`.

## `changed`

- Id: `tools/copy-migration.js#changed`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-changed` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Lists the pieces of text that differ between an old default and a new one: compared place by place, except that two lists of tiles pair their tiles by headline.

- Calls:
  - `tools/copy-migration.js#byHeadline`
- Called by:
  - `tools/copy-migration.js#build`
- Assumes:
  - PURE. Compares lists by place and objects by key; values of different kinds make no pair.
  - Two lists whose items are all objects with a text `t`, each `t` once on both sides, pair by `t` (byHeadline); an old item whose `t` is gone pairs with nothing.

## `isStep`

- Id: `tools/copy-migration.js#isStep`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-isStep` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Says whether a value is a step: an object, not a list.

- Called by:
  - `tools/copy-migration.js#pairSteps`
- Assumes:
  - PURE.

## `pairSteps`

- Id: `tools/copy-migration.js#pairSteps`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-pairSteps` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

For a guide's list of steps without `k` (the Resume guide's), pairs each old step with its new one and hands back the new steps' places. It throws, naming the field and the step, when an old step can't be paired, so a map that would leave saved steps on the old wording without anyone knowing is never written.

- Calls:
  - `tools/copy-migration.js#isStep`
- Called by:
  - `tools/copy-migration.js#build`
- Reads:
  - global `STEP_MATCH`: what became of renamed or removed steps, by old name
- Assumes:
  - PURE, apart from reading `STEP_MATCH`.
  - Only `Resume guide|` and `Portfolio guide|` lists of steps without `k` are paired; anything else gives `null`.
  - Throws, naming the key and the old step, when an old step has no new step it can name, or two old steps would share one.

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
  - `tools/copy-migration.js#pairSteps`
  - `tools/copy-migration.js#sorted`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `careers-industry/inc/copy-migration.json`: the text the top-level code writes, or compares with `--check`
- Assumes:
  - A key in only one of the two lists is left out: keys are never renamed.
  - A `text` pair's old string is 20 characters or more, appears once in all the old defaults and nowhere in the new ones.
  - A guide's list of steps without `k` gets `steps`, from `pairSteps`; when that throws, the tool prints the message and exits 1 without writing.
  - The map's `final` is read from `CI_COPY_FINAL` in `copy-migration.php` (false until Phase 6 of the copy revision); the site runs only a final map.
