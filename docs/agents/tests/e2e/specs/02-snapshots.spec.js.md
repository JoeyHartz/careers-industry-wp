# tests/e2e/specs/02-snapshots.spec.js

The page snapshots spec. Rebuilding every snapshot from Site Content › Page snapshots gives visitors real content without JavaScript, with nothing personal in it, and saving a page in the block editor takes a new snapshot.

Most of the site's pages are drawn in the browser by `site.js`. Without help, the page the server sends has a `<main>` holding only a short note that the page needs JavaScript, which is all a search engine or a visitor whose script fails would see. A page snapshot fixes that: a copy of what `site.js` drew, stored with the page, which the server prints until the script runs. `inc/snapshot.php` explains how one is taken and kept.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/02-snapshotsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/02-snapshots.spec.mdx`)

Documented: 1. With facts: 1.

## `serverMain`

- Id: `tests/e2e/specs/02-snapshots.spec.js#serverMain`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/02-snapshotsspec/#fn-serverMain` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/02-snapshots.spec.mdx`)

Fetches a page as the server sends it, without running any script, and hands back its `<main id="view">` element as text.

- Runs when:
  - test `tests/e2e/specs/02-snapshots.spec.js`: both tests: the pages checked after Rebuild all, and the Contact page polled after an editor save
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET <path>`: with the header `Cache-Control: no-cache`, through a Playwright `request` (no tab, so no script runs)
- Assumes:
  - The page prints `<main id="view"` with `id` as the first attribute, as `ci_render_view` and the theme's other page code do; otherwise it hands back `''`.

Known quirks:

- **question, open** (`spec02-contact-title-not-restored`, found batch 8b (Checking & shipping: the end-to-end test specs)): Spec 02's "saving a page in the editor takes a new snapshot" renames the Contact page to "Contact us (e2e <time>)" and never changes it back. Later specs in shard 1 see the new title.

  The test calls `editPost({ title })` and `savePost()` on the Contact page and has no finally or restore. Shard 1 then runs 09-editing, which reads /contact/'s description, and 24-expo-registrations, 44-relationships-import and 47-people-known, among others, with that title. None of them checks the title today, so it is harmless now. It still leaks state between specs, which the suite's rule (every spec passes on a fresh site) is meant to avoid.

  Evidence: tests/e2e/specs/02-snapshots.spec.js:59-63 (no restore); tests/e2e/shard.sh ONE list: 01-public, 02-snapshots, then 09-editing, 18-layout, 24-expo-registrations, 40-copy-migration, 44-relationships-import, 47-people-known, 48-saved-jobs, 49-knowledge-pages
