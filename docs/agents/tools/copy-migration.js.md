# tools/copy-migration.js

The tool that writes careers-industry/inc/copy-migration.json, the map of every wording default that changed since the copy revision began, or checks that the saved map is current.

When a wording default changes, pages that saved the old default keep showing it. The theme's one-time copy migration moves that saved wording to the new default, and it needs a map of what changed. This tool writes that map, `careers-industry/inc/copy-migration.json`.

Page: `/codebase/checking-and-shipping/tools/copy-migration/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Documented: 15. With facts: 15.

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
  - `tools/copy-migration.js#unique`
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

## `unitalic`

- Id: `tools/copy-migration.js#unitalic`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-unitalic` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Hands back a piece of text without its italic tags (`<i>`, `<em>`); their text stays.

- Called by:
  - `tools/copy-migration.js#build`
- Assumes:
  - PURE. Removes `<i>`, `</i>`, `<em>`, `</em>`, with any attributes and in any case, as `ci_text_unitalic()` does; their text stays.

## `flatten`

- Id: `tools/copy-migration.js#flatten`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-flatten` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Hands back a piece of text as a converted page saves a plain field: each line break a space, every other tag removed, its text kept.

- Called by:
  - `tools/copy-migration.js#build`
- Assumes:
  - PURE. Each `<br>` with the spaces and tabs around it becomes one space, as `ci_text_plain()` does; every other tag is removed with its text kept; entities stay.

## `byOld`

- Id: `tools/copy-migration.js#byOld`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-byOld` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Orders two `[ old, new ]` pairs: by the old string, then by the new one.

- Called by:
  - `tools/copy-migration.js#build`
- Assumes:
  - PURE. Orders `[ old, new ]` pairs by old string, then by new, by code unit (not by locale).

## `unique`

- Id: `tools/copy-migration.js#unique`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-unique` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Says whether an old string can only be one field's wording: it occurs once in the old defaults, or every time it occurs it is a whole changed string, and all of those move to the same new string.

- Calls:
  - `tools/copy-migration.js#count`
- Called by:
  - `tools/copy-migration.js#build`
- Assumes:
  - PURE. Counts with `count`, so an occurrence inside a longer string counts too: a string that also appears inside another default is never unique.

## `inTheme`

- Id: `tools/copy-migration.js#inTheme`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-inTheme` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Says whether the theme writes a string into saved pages itself: whether it is in `THEME_TEXT`, the built-in pages' descriptions and the block patterns.

- Called by:
  - `tools/copy-migration.js#build`
- Reads:
  - file `careers-industry/inc/pages.php`: with `inc/expo-pages.php` and `patterns/*.php`, read once into `THEME_TEXT` when the file loads
- Assumes:
  - PURE over `THEME_TEXT`. A plain substring search over the whole PHP files, comments included.

## `build`

- Id: `tools/copy-migration.js#build`
- Page: `/codebase/checking-and-shipping/tools/copy-migration/#fn-build` (`docs/site/src/content/docs/codebase/checking-and-shipping/tools/copy-migration.mdx`)

Works out the map: for each key whose default changed, its old and new default, and the strings safe to replace in converted pages, with their italic-free and flattened pairs. Hands it back as the text of the file, with the counts `--report` prints.

- Runs when:
  - cli `node tools/copy-migration.js`: also `npm run copy-map`; with `--check` in the Checks and Release workflows; with `--report` by a developer, to print the counts
- Calls:
  - `tools/copy-migration.js#defaults`
  - `tools/copy-migration.js#strings`
  - `tools/copy-migration.js#unitalic`
  - `tools/copy-migration.js#flatten`
  - `tools/copy-migration.js#changed`
  - `tools/copy-migration.js#unique`
  - `tools/copy-migration.js#inTheme`
  - `tools/copy-migration.js#count`
  - `tools/copy-migration.js#byOld`
  - `tools/copy-migration.js#pairSteps`
  - `tools/copy-migration.js#sorted`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `careers-industry/inc/copy-migration.json`: the text the top-level code writes, or compares with `--check`
  - output `the --report counts`: eight lines on stdout, printed by the top-level code with `--report`, which writes nothing
- Assumes:
  - A key in only one of the two lists is left out: keys are never renamed.
  - A `text` pair's old string is 20 characters or more, is unique in the old defaults (once, or every occurrence a changed string moving to the same new one: `unique`) and isn't wording the theme writes into pages itself (`inTheme`), isn't held in its new string, and appears nowhere in the new defaults. A skipped pair is counted under the first of those reasons it fails.
  - A pair whose old string holds `<i>` or `<em>` also gives `[ unitalic(old), unitalic(new) ]` when unitalic(old) is 20 characters or more, differs from old and from unitalic(new), isn't held in unitalic(new), is unique in the unitalic old defaults and appears nowhere in the new defaults; one the theme writes itself (`inTheme`) is counted as not unique instead.
  - A pair whose old string holds `<br>` also gives `[ flatten(old), flatten(new) ]` (each `<br>` a space, other tags removed, as a converted page saves a plain field) under the same rules among the flattened old defaults.
  - A field's `text` is sorted by old string (then new), each pair once.
  - A guide's list of steps without `k` gets `steps`, from `pairSteps`; when that throws, the tool prints the message and exits 1 without writing.
  - The map's `final` is read from `CI_COPY_FINAL` in `copy-migration.php` (true since Phase 6 of the copy revision); the site runs only a final map.
  - The map's `eyebrows` is the sorted list of the old defaults (text, not blank) of every key ending in ` › Group`, each once.
