# Working in this repository

The Careers & Industry website: a WordPress block theme (`careers-industry/`) and its plugin (`careers-industry-core/`), with checks in `dev/`, end-to-end tests in `tests/e2e/`, build tools in `tools/` and CI in `.github/workflows/`. `README.md` covers releasing.

## Where to look

- **Domain words** (Event, Published, Organization, Review Session…): `CONTEXT.md`. Use its words and spellings in code, comments and docs.
- **Code reference**: `docs/agents/`. Start at `docs/agents/README.md`; open `docs/agents/<source path>.md` for a file's functions (summary, what triggers each, calls, callers, data read and written, emails and responses sent, known quirks). `hooks.md`, `data.md`, `callers.md` and `notes.md` index them. Coverage is **partial**: a function or caller missing there may still exist, so confirm with grep before relying on an absence.
- **Words visitors read** (page sections, guides, messages, account screens, emails): `docs/voice.md`. Follow it for every new or changed string a visitor sees.
- **Running and testing**: `docs/developing.md` (layout, conventions, `dev/checks.php`, PHPCS, the end-to-end suite). Each feature's developer notes are a separate file under `docs/developing/`, listed in its table; read only the one for the feature you are changing.
- **Editing the Learn site** (`docs/site/`, the human version of the reference): follow `docs/site/WRITING.md`.

## Every code change updates the docs

Every change to the theme, plugin, tests, tools or workflows updates the documentation in the same pull request: the change is done when the docs describe the new code. Update the docs once, after the code is finished and before the pull request, not after each commit. Page entries, Learn walkthroughs and code notes record a hash of the function they describe, facts describe what it does, and the prose around them explains it.

1. `cd docs/site && npm run index && npm run coverage`: lists each missing, orphan or stale entry, stale note and stale Learn walkthrough. CI fails on all of them except stale Learn walkthroughs, which are warnings: update a walkthrough when you work on its lesson, not for every code change.
2. For each one, read the function again and update its page entry (prose and walkthrough steps), its facts (`docs/site/src/data/facts/`) or the note (`docs/site/src/data/code-notes.json`) to match the code. Write entries and facts for new files and functions. A note whose problem the change fixed gets `"status": "fixed"`. Then record that you checked: `node scripts/stamp.mjs <page.mdx>` for Codebase and Learn pages, `npm run stamp-notes -- <note-id>` for notes.
3. Sweep the prose no hash covers: grep `docs/site/src/content/docs/` (overviews, other functions' entries, tours, lessons, quizzes), `docs/site/src/data/glossary.json`, `docs/*.md`, `docs/developing/`, the READMEs and `CONTEXT.md` for each changed function's name and for the behaviour you changed. Done when every sentence that mentions them describes the new code.
4. `npm run agents` to regenerate `docs/agents/`, and commit it (CI fails while it is out of date), then `npm run check`.

When the code disagrees with a page, a comment or the site's own wording, the code is the truth: add a code note (WRITING.md, section 10) rather than bending the prose to what the code seems meant to do.

## dev-skills

This repo uses the dev-skills plugin. Its config is `.claude/project.md`: read it before running any dev-skills skill, and update it with the setup-project skill when commands, paths or policies change.
