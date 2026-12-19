# Working on the code

How the theme and plugin fit together, and how to change them. For editing the site in WordPress, see [editing.md](editing.md).

This page covers what every change needs: the layout, the design system, personal data, the docs site, and building and testing. Each feature's notes are in their own file under [developing/](developing/); read the one for the feature you are changing.

| Read | When you change |
|---|---|
| [site-building.md](developing/site-building.md) | Sections and their wording, where sections live, features, section patterns, motion, page snapshots, fonts, speed |
| [events.md](developing/events.md) | Events, sign-ups, Review Events on Events, Series and the Site calendar |
| [portfolio-reviews.md](developing/portfolio-reviews.md) | Portfolio reviews |
| [expo.md](developing/expo.md) | The Illinois Design Expo |
| [relationships/](developing/relationships/) | Partner Organizations and the Relationships module: [organizations on public pages](developing/relationships/organizations-on-public-pages.md), [the module](developing/relationships/module.md), [Contacts](developing/relationships/contacts.md), [touchpoints](developing/relationships/touchpoints.md), [import and export](developing/relationships/import-export.md), [staff tasks](developing/relationships/staff-tasks.md), [Event plans](developing/relationships/event-plans.md), [people the site knows](developing/relationships/people-known.md), [saved jobs](developing/relationships/saved-jobs.md), [knowledge pages](developing/relationships/knowledge-pages.md), [Bulk actions](developing/relationships/bulk-actions.md) |
| [pathways.md](developing/pathways.md) | Pathways, the Site Content › Pathways screen, Pathway and Industry pages, Career Interests |
| [jobs.md](developing/jobs.md) | Jobs stored from the feed (Jobs › Active and Closed); Jobs › Application tracking; Jobs › Trends; pay on submitted jobs |
| [analytics.md](developing/analytics.md) | PostHog analytics |
| [coming-soon.md](developing/coming-soon.md) | Coming Soon mode: the setting, who is let in, the page gate and what stays open, what the open pages' `window.CI` keeps, the coming-soon page, where sign-in lands, the data gate (the REST route table, feeds, embeds, the sitemap) |
| [site-tour.md](developing/site-tour.md) | The Site tour: who gets it and what loads, the `cic_site_tour` setting and its rules, the `me/site-tour` route and its five events, the panel's behaviour, the account menu link, the stops and their wording, adding a role's stops, tests |
| [admin-look.md](developing/admin-look.md) | The look of the staff screens: the admin design system, light and dark mode, the admin color scheme |
| [copy-migration.md](developing/copy-migration.md) | The copy migration |
| [audit-fixes.md](developing/audit-fixes.md) | Behaviour the November 2026 audit fixes changed |

## Layout

| Path | What it is |
|---|---|
| `careers-industry/` | Block theme. `templates/` and `parts/` (header, footer), `patterns/`, `inc/` (PHP), `assets/js/site.js` (draws the section blocks), `assets/css/` (`tokens.css`, `site.css`, `blocks.css`). |
| `careers-industry-core/` | Plugin: the job feed, Events (`inc/events/`), advising, inquiries, accounts, emails, personal data (`inc/privacy.php`), uninstall (`uninstall.php`, `inc/uninstall-wipe.php`). |
| `tools/` | `build-assets.sh` (minified files), `site-text.js` (wording list), `patterns.py` (block patterns), fonts, `admin-scheme/` (the admin color scheme). |
| `dev/checks.php` | Pass/fail checks without WordPress, run by CI. A PHP warning or notice, or a run that stops before its summary line, fails it too. |
| `tests/e2e/` | Playwright tests in a real WordPress (Docker). |

## The design system

- **Tokens** are CSS variables in `careers-industry/assets/css/tokens.css`; theme.json's colors, sizes, spacing and shadows point at them (`var(--…)`), so dark mode follows. Heading size slugs are `heading-small`, `heading-medium`, `heading-large` and `page-title` (a slug like `h1` breaks: WordPress names its variable `--h-1`).
- **Block styles**: add the name to `CI_BLOCK_STYLES` in `inc/block-styles.php` and its CSS to `assets/css/blocks.css`. Base styles for pages built from blocks are scoped to `.ci-native` and `.editor-styles-wrapper`, and leave section blocks alone (`:not(.ci-mount *, .ci-sec *)`).
- **Headings have no italic accent.** `assets/css/site.css` and `blocks.css` draw an `<i>` or `<em>` inside a heading upright (`font-style: normal`), and a saved value for a heading, headline or eyebrow field loses its `<i>`/`<em>` tags (`ci_text_unitalic()` in `inc/site-text.php`, and `T()` in `site.js`), whatever its default holds. Saving a heading's default unchanged stores no edit, even when the default still has `<i>` (`ci_text_save()`). The hero's third line (written `<em>` by the converter) keeps its orange swash underline but is upright. Converting a page drops `<i>`/`<em>` from the wording of every heading, headline or eyebrow field and from an Event page's Get involved heading (`ci_conv_wording()`, `convert-sections.php`); the only other `<em>` a converted heading holds is in the Expo page's Recap and Questions headings, written in `inc/expo-pages.php` ("Last year in <em>photos</em>", "Good to <em>know</em>").
- **Patterns** are generated: edit `tools/patterns.py`, then run `python3 tools/patterns.py` (and delete a pattern file it no longer makes). CI runs it with `--check`, which fails when a file differs from what it builds or has no generator. `12-blocks.spec.js` checks each is valid in the editor.

## Personal data

`careers-industry-core/inc/privacy.php`: `cic_priv_groups()` lists each group of personal data as [ label, export, erase ], and both WordPress tools are registered from it. Add a group there when the plugin starts keeping something new about a person, and add it to `16-privacy.spec.js`. Uninstall removes only what `inc/uninstall-wipe.php` lists; `dev/checks.php` checks it knows every table, post type and role.

## Docs site

The Learn site lives in `docs/site/` (see its [README](site/README.md)). Every code change updates these docs in the same pull request (the steps are in [AGENTS.md](../AGENTS.md)). Its Codebase entries, its lessons' walkthroughs and its code notes store a hash of the function each describes, so a code change can leave one stale. Run `npm run check` in `docs/site` to find them: it names the page, file and function. After you confirm the page's prose still matches the code, `node scripts/stamp.mjs <page.mdx>` refreshes the hashes. Each function also has facts (`src/data/facts/`) and may have code notes (`src/data/code-notes.json`); a stale note fails the check too (a stale Learn walkthrough is only a warning), and is refreshed with `npm run stamp-notes -- <note-id>` once re-checked (or marked `fixed` when the change fixed it) ([WRITING.md](site/WRITING.md), section 10). The site also generates the agent reference in `docs/agents/` from the pages, facts and notes, so after changing any of them run `npm run agents` in `docs/site` and commit the result: CI fails while it is out of date. It holds no line numbers or hashes, so a code change alone leaves it as it is; `cd docs/site && npm run index && npm run coverage` lists what the change made stale. CI runs the same check in the `docs` job on pull requests (coverage problems fail it, since `docs/site/coverage.config.json` sets `strict` to true; the Release workflow skips it, so a docs problem never holds a release back), and the Docs site workflow deploys it to Cloudflare Pages (setup: [DEPLOY.md](site/DEPLOY.md)).

## Build, test, release

- `npm run build` writes the minified files (the release does this too).
- `vendor/bin/phpcs` (WordPress coding and security standards), `php dev/checks.php`, `node tools/site-text.js --check`, `node tools/copy-migration.js --check`, `python3 tools/patterns.py --check`.
- The voice check (`dev/voice.php`, run by `php dev/checks.php`) fails any wording default in `careers-industry/inc/site-text.json` that breaks [voice.md](voice.md) (Careers staff, `[TBA]`, "tick", em-dashes, italics in a heading, all-caps labels, "10 am" times, `(123) 456-7890` phone numbers, "Thanks:", "dorm"), except the problems listed in `dev/voice-baseline.json`. The file is empty now, and a check fails while it lists anything; a problem that can't be fixed yet is added to it, and the change that fixes it removes its key; the check also fails while a listed problem is already fixed.
- End-to-end: `npm run e2e:start`, then `npx playwright test --config tests/e2e/playwright.config.js`; for the oldest supported WordPress, set `WP_IMAGE=wordpress:6.6-php8.1-apache CLI_IMAGE=wordpress:cli-php8.1` first. See [tests/e2e/README.md](../tests/e2e/README.md), including the visual parity suite. CI runs the suite on the newest WordPress and PHP 8.3 only, so the oldest supported WordPress is not tested, and PHP 8.0, the declared minimum, gets only `php -l` and `dev/checks.php`, never a run in a real WordPress.
- **Where the tests run.** GitHub runs the checks and the full end-to-end suite, on the newest WordPress, once per pull request commit (a newer commit cancels the older run; changes only to `docs/` or `.md` files skip the end-to-end tests; a file moved into `docs/` counts under its old path too, so moving shipped code there still runs them). The `e2e (passed)` job, which the ruleset on `main` requires, always reports: it fails when any shard failed, and passes when there was nothing to test. The suite runs as six shards, a job and a test site each (`tests/e2e/shard.sh` picks the specs, and also runs one shard locally: `npx playwright test --config tests/e2e/playwright.config.js $(bash tests/e2e/shard.sh 2)`), so a spec must pass on a fresh site on its own. When a spec grows much slower, move it in `shard.sh` to keep the shards about even. **Run workflow** on the Checks or End-to-end workflow runs them by hand on any branch. Before opening a pull request, run the specs the change touches on the newest WordPress (`npx playwright test --config tests/e2e/playwright.config.js 21-motion 02-snapshots`), plus PHPCS and `dev/checks.php`; leave the full suite to the pull request. Run the whole suite locally when a change reaches across many pages (the converter, `site.js`'s boot, layout CSS) or to debug a failure.
- Releasing: put the new version in `VERSION` and push to `main` (see the [README](../README.md)). The Release workflow runs the checks again, and the end-to-end tests only if no passing run tested this exact code: each passing run records the git tree it tested (artifact `wp-tested-<tree>-newest`, with the WordPress version), and a pull request's run tests the same tree its squash-merge puts on `main`. If `main` moved after the pull request was tested, the trees differ and the tests run in full. A push whose version is already released runs nothing.
