# tests/e2e/specs/40-copy-migration.spec.js

The end-to-end test of the one-time copy migration. On a real page, wording saved as the old default moves to the new one, wording edited by hand stays, a converted paragraph gets its new text, and a second run changes nothing.

When the site's default wording changes, the copy migration moves wording pages saved from the old default to the new one, and leaves wording Joey edited. `dev/checks.php` checks its functions one case at a time; this file holds the end-to-end test that runs it in a real WordPress and looks at the page a visitor sees.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migrationspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migration.spec.mdx`)

Documented: 1. With facts: 1.

## `attrs`

- Id: `tests/e2e/specs/40-copy-migration.spec.js#attrs`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migrationspec/#fn-attrs` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/40-copy-migration.spec.mdx`)

Writes a block's attributes as WordPress writes them inside a block comment.

- Runs when:
  - test `tests/e2e/specs/40-copy-migration.spec.js`: once, building `CONTENT`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE.
