# tests/e2e/specs/40-copy-migration.spec.js

The end-to-end tests of the one-time copy migration. On a real page, wording saved as the old default moves to the new one, wording edited by hand stays, a converted paragraph gets its new text, and a second run changes nothing. Then the proof that the release's map leaves no old wording on any page built from the old defaults.

When the site's default wording changes, the copy migration moves wording pages saved from the old default to the new one, and leaves wording Joey edited. `dev/checks.php` checks its functions one case at a time; this file holds the end-to-end tests that run it in a real WordPress and look at the page a visitor sees. The first checks each kind of change on one page. The second is the release's proof: every page of the site, built from the old defaults, has none of the old wording once the real map has run.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migrationspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migration.spec.mdx`)

Documented: 5. With facts: 5.

## `attrs`

- Id: `tests/e2e/specs/40-copy-migration.spec.js#attrs`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migrationspec/#fn-attrs` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migration.spec.mdx`)

Writes a block's attributes as WordPress writes them inside a block comment.

- Runs when:
  - test `tests/e2e/specs/40-copy-migration.spec.js`: once, building `CONTENT`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE.

## `json`

- Id: `tests/e2e/specs/40-copy-migration.spec.js#json`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migrationspec/#fn-json` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migration.spec.mdx`)

Reads a JSON file of the repository.

- Called by:
  - `tests/e2e/specs/40-copy-migration.spec.js#oldStrings`
- Reads:
  - file `<path>`: a file of the repository, from `ROOT`

## `strings`

- Id: `tests/e2e/specs/40-copy-migration.spec.js#strings`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migrationspec/#fn-strings` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migration.spec.mdx`)

Every string in a default: the default itself when it's a string, or every string in its lists and objects, at any depth.

- Called by:
  - `tests/e2e/specs/40-copy-migration.spec.js#norm`
  - `tests/e2e/specs/40-copy-migration.spec.js#oldStrings`
- Assumes:
  - PURE.

## `norm`

- Id: `tests/e2e/specs/40-copy-migration.spec.js#norm`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migrationspec/#fn-norm` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migration.spec.mdx`)

Turns saved wording, a page's content or a page's text into the words a visitor reads, so the same words compare equal however they were saved.

- Calls:
  - `tests/e2e/specs/40-copy-migration.spec.js#strings`
- Called by:
  - `tests/e2e/specs/40-copy-migration.spec.js#oldStrings`
- Assumes:
  - PURE.
  - Block comments are WordPress's, with attributes that end right before `-->` or `/-->`.

## `oldStrings`

- Id: `tests/e2e/specs/40-copy-migration.spec.js#oldStrings`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migrationspec/#fn-oldStrings` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migration.spec.mdx`)

Works out the old wording the proof looks for, from the defaults before the copy revision and today's, without the map.

- Runs when:
  - test `tests/e2e/specs/40-copy-migration.spec.js`: the test "every page built from the old defaults shows no old wording after the migration; hand edits stay", once at its start
- Calls:
  - `tests/e2e/specs/40-copy-migration.spec.js#json`
  - `tests/e2e/specs/40-copy-migration.spec.js#strings`
  - `tests/e2e/specs/40-copy-migration.spec.js#norm`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `tools/data/site-text-before-copy-2026-12.json`: through `json`
  - file `careers-industry/inc/site-text.json`: through `json`
- Assumes:
  - Both files list fields as `{ k, d }`, each key once.
