# Working in this repository

The Careers & Industry website: a WordPress block theme (`careers-industry/`) and its plugin (`careers-industry-core/`), with checks in `dev/`, end-to-end tests in `tests/e2e/`, build tools in `tools/` and CI in `.github/workflows/`. `README.md` covers releasing.

## Where to look

- **Domain words** (Event, Published, Partner Organization, Review Session…): `CONTEXT.md`. Use its words and spellings in code, comments and docs.
- **Code reference**: `docs/agents/`. Start at `docs/agents/README.md`; open `docs/agents/<source path>.md` for a file's functions (summary, what triggers each, calls, callers, data read and written, emails and responses sent, known quirks). `hooks.md`, `data.md`, `callers.md` and `notes.md` index them. Coverage is **partial**: a function or caller missing there may still exist, so confirm with grep before relying on an absence.
- **Running and testing**: `docs/developing.md` (layout, conventions, `dev/checks.php`, PHPCS, the end-to-end suite).
- **Editing the Learn site** (`docs/site/`, the human version of the reference): follow `docs/site/WRITING.md`.

## After changing product code

A change to the theme, plugin, tests, tools or workflows can make the docs stale: page entries and code notes record a hash of the function they describe, and facts describe what it does.

1. `cd docs/site && npm run index && npm run coverage`: lists each stale entry, stale note and orphan.
2. Read each listed function again and update its page entry, facts (`docs/site/src/data/facts/`) or note (`docs/site/src/data/code-notes.json`) to match the code. Then record that you checked: `node scripts/stamp.mjs <page.mdx>` for pages, `npm run stamp-notes -- <note-id>` for notes.
3. If you changed any page, facts or note, run `npm run agents` to regenerate `docs/agents/`, and commit it. CI fails while it is out of date. A code change alone leaves it as it is: it holds no line numbers or hashes.

When the code disagrees with a page, a comment or the site's own wording, the code is the truth: add a code note (WRITING.md, section 10) rather than bending the prose to what the code seems meant to do.
