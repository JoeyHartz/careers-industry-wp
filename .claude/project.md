# Project config

<!-- Read by the dev-skills plugin. Keep facts here; keep instructions in the skills. -->

## Project

- Name: Careers & Industry website
- Kind: site
- Public site: none
- Languages and frameworks: PHP 8.0–8.3 with WordPress (block theme `careers-industry/` and plugin `careers-industry-core/`), JavaScript, CSS, a little Python in `tools/`; an Astro (Starlight) docs site, the Learn site, in `docs/site/`
- Who reads the docs: the owner, a UX designer who is not a developer, plus coding agents
- Default branch: main
- Issue tracker: GitHub Issues in JoeyHartz/careers-industry-wp

## Checks

Cheapest first. Each row says what the check proves and which changes it is enough for.

| Layer | Command | Proves | Enough for | Time |
| --- | --- | --- | --- | --- |
| Static | `find careers-industry careers-industry-core -name '*.php' -print0 \| xargs -0 -n1 php -l` and `vendor/bin/phpcs` | PHP syntax; WordPress coding and security standards | comments, copy in PHP, formatting | seconds |
| Static (site) | the `site` job in `.github/workflows/ci.yml`: the theme, plugin and updater agree on the oldest WordPress supported, `node --check` on the theme, plugin and tools JS, then `node tools/prune-sections.js --check`, `node tools/site-text.js --check`, `node tools/copy-migration.js --check`, `node tools/guide-capture.js --validate`, `python3 tools/patterns.py --check`, `bash tools/build-assets.sh` | JS syntax; the updaters match; generated sections, site text, the copy migration map, guides and patterns match their sources; assets build | JS, CSS, site text, patterns | seconds |
| Unit | `php dev/checks.php` | pure rules and source checks, without WordPress, including the voice check | logic inside pure functions | seconds |
| Docs | `cd docs/site && npm run index && npm run coverage && npm run agents -- --check` | every file and function has a current entry; `docs/agents/` is up to date | every code change (AGENTS.md) | seconds |
| Feature | `npx playwright test --config tests/e2e/playwright.config.js {specs}` | a feature works in a real WordPress site | changes inside one feature | minutes |
| Full | `npm run e2e`, and `cd docs/site && npm run check` for the Learn site | everything works together | shared code, test setup, releases | long |

- Set up the test environment: `npm ci`, `composer install` (as root, set `COMPOSER_ALLOW_SUPERUSER=1` or the WordPress standards are not registered and PHPCS fails with "Referenced sniff does not exist"), `cd docs/site && npm ci`; for end-to-end, `npm run e2e:start` (needs Docker)
- Tear it down: `npm run e2e:stop`
- Required checks on pull requests: `php (8.0)`, `php (8.3)`, `phpcs`, `site`, `audit` and `docs` (jobs in `ci.yml`, workflow "Checks"), and `e2e (passed)` (`e2e.yml`, workflow "End-to-end"). `e2e (passed)` runs the full end-to-end suite (the Full row's `npm run e2e`, split into six shards by `e2e-suite.yml`) and reports on every pull request: it passes without testing when the pull request changes only `docs/**` or `*.md` files (the `changes` job skips the suite), and fails when any shard failed. The ruleset "Main" on `main` requires all seven, by their plain check-run names (not `checks / …`). It also blocks force pushes and deleting `main`, has no bypass list, and doesn't require branches to be up to date; auto-merge is on for the repo. Cloud sessions can't change the ruleset: the owner changes it in Settings → Rules → Rulesets.

## Domain and docs

- Glossary: CONTEXT.md
- Voice and tone: docs/voice.md
- Copy lives in: keyed defaults, `T('Group|Label', 'Text')`, `TD()` and `TR()` in `careers-industry/assets/js/site.js` and `assets/js/sections/*.js`, `ci_t()` in PHP, the guides in `assets/js/guides.js` and `assets/data/pg-examples.json`; all listed in `careers-industry/inc/site-text.json` (rebuilt by `node tools/site-text.js`). Patterns and emails hold their own wording in PHP.
- Voice check: `php dev/checks.php` (runs `dev/voice.php` over `site-text.json`; known problems not yet fixed are in the shrink-only `dev/voice-baseline.json`)
- Design file: docs/design.md
- Accessibility target: WCAG 2.2 AA
- Accessibility check: npx playwright test --config tests/e2e/playwright.config.js 07-accessibility
- Decision records: docs/adr/ (amended in place with dated banners)
- Review standards: docs/review-standards.md (judgment rules reviewers hold every change to)
- Invariants: none
- Locked decisions: none
- Shortcut log: none (code shortcuts are `shortcut:` markers)
- Debt baselines: dev/voice-baseline.json (voice problems; read by the voice check)
- Tried already: none
- Developer reference: docs/developing.md, with each feature's notes in its own file under docs/developing/ (listed in its table); code reference in docs/agents/ (start at docs/agents/README.md)
- Living docs: yes (see AGENTS.md, "Every code change updates the docs")
  - Writing guide: `docs/site/WRITING.md`
  - Entries: pages under `docs/site/src/content/docs/codebase/`, one per source file; each unit's entry is a `<Function>` tag with its file, name and hash; Learn walkthroughs under `docs/site/src/content/docs/learn/` carry a hash too
  - Facts: `docs/site/src/data/facts/<source path>.json`
  - Code notes: `docs/site/src/data/code-notes.json`
  - Index units: `cd docs/site && npm run index`
  - Coverage report: `cd docs/site && npm run coverage`
  - Strict: on (`docs/site/coverage.config.json`); a stale Learn walkthrough is only a warning
  - Stamp a checked page: `cd docs/site && node scripts/stamp.mjs {page}`
  - Stamp a code note: `cd docs/site && npm run stamp-notes -- {id}`
  - Regenerate agent docs: `cd docs/site && npm run agents`
  - Docs check: `cd docs/site && npm run index && npm run coverage && npm run agents -- --check`
  - Unit extractors: PHP `docs/site/scripts/units/php-units.php`; JavaScript `js-units.mjs`; Python `py-units.py`; shell `sh-units.mjs`; YAML `yml-units.mjs`
  - Exclude from coverage: careers-industry/assets/js/qr.js should be (a bundled third-party QR code library the project calls but does not maintain), but `inScope()` in `docs/site/scripts/index-source.mjs` does not exclude it yet, so today it is still covered
- Prose that no check covers, to sweep after a change: `docs/site/src/content/docs/` overviews, tours, lessons and quizzes; `docs/site/src/data/glossary.json`; `docs/*.md` and `docs/developing/`; the READMEs; CONTEXT.md
- Generated files, never edited by hand: `docs/agents/`: `cd docs/site && npm run agents`; `careers-industry/inc/site-text.json`: `node tools/site-text.js`; the copy migration map: `npm run copy-map`; minified assets: `bash tools/build-assets.sh`; block patterns: `python3 tools/patterns.py`

## Workflow

- Specs and briefs: docs/superpowers/specs/
- Plans: docs/superpowers/plans/
- Progress log: docs/superpowers/specs/<program>-progress.md
- Plan review: pr
- Merge: auto
- Merge method: merge
- Changes that always wait for the owner: none
- Fix rounds before stopping on a failing check: 3
- Model tiers: strongest for data models, security and copy the spec fixes word for word; mid-tier for mechanical edits

## Versioning

- Scheme: size
- Release version lives in: VERSION. The release workflow stamps it into the theme and plugin headers inside the release zip only, so the headers in the repo stay behind; leave them alone.
- Release trigger: a change to VERSION on main (`.github/workflows/release.yml`)
- Deploys: a release publishes a GitHub release that WordPress sites pick up through the updater within an hour (one click, or auto-updates). Every push to main also publishes the Learn site to Cloudflare Pages (`.github/workflows/docs.yml`), and each pull request from this repo gets a preview.
- Size rules (scheme: size):
  - Major: substantial changes that significantly touch every aspect of the release.
  - Minor: substantial changes to a feature; new features; substantial changes to the user interface or backend; substantial security or bug fixes. Triggers: a new screen, new stored data, a new email or notification, a new route or endpoint, any security fix.
  - Patch: any small change to any part of a release, such as wording, styling, or a small behavior change inside an existing feature.

## Features

Specs are in `tests/e2e/specs/`, named `NN-name.spec.js`.

| Feature | Source paths | Specs | Version |
| --- | --- | --- | --- |
| Accounts | careers-industry-core/inc/accounts/** | 04-accounts, 05-permissions, 60-account-overview, 61-account-tabs, 62-site-tour | 1.4.0 |
| Events | careers-industry-core/inc/events/**, careers-industry-core/inc/{events,ics}.php, careers-industry/inc/event-page.php | 33-site-events, 34-event-sign-ups, 36-series-and-site-calendar, 46-event-plans | 1.0.0 |
| Portfolio reviews | careers-industry-core/inc/reviews/** | 22-portfolio-reviews, 35-review-events-on-events | 1.0.4 |
| Expo | careers-industry-core/inc/expo/**, careers-industry/inc/expo-pages.php | 24-expo-registrations through 31-expo-return | 1.0.4 |
| Relationships | careers-industry-core/inc/relationships/** | 32-partner-orgs, 41-relationships, 42-contacts, 43-relationships-page, 44-relationships-import, 45-staff-tasks, 47-people-known, 48-saved-jobs, 49-knowledge-pages, 57-bulk-actions, 58-contact-bulk-actions | 1.6.0 |
| Pathways | careers-industry-core/inc/{pathways,pathway-pages,pathways-admin}.php, careers-industry/inc/pathway-page.php, careers-industry-core/data/pathways.json | 37-pathways, 38-career-interests, 39-pathway-pages, 52-pathways-admin | 1.0.0 |
| Jobs | careers-industry-core/inc/jobs*.php | 40-job-pay, 53-jobs-admin, 54-application-tracking, 55-trends | 1.0.1 |
| Advising | careers-industry-core/inc/advising.php | 23-meetings | 1.0.2 |
| Site building | careers-industry/inc/{blocks,block-styles,sections,section-patterns,parts,pages,menus,convert*,copy-migration}.php, careers-industry/inc/copy-migration.json | 12-blocks, 13-features-in-blocks, 14-site-parts, 15-convert, 18-layout, 19-features, 20-patterns, 21-motion, 40-copy-migration | 1.0.7 |
| Analytics | careers-industry-core/inc/analytics.php | 50-analytics | 1.0.2 |
| Editing and admin | careers-industry-core/inc/{admin*,inquiries-admin}.php | 06-admin, 07-admin-look, 09-editing, 11-admin-workflow, 51-home | 1.0.5 |
| Coming Soon mode | careers-industry-core/inc/coming-soon.php | 56-coming-soon | 1.0.1 |

- Shared paths (run everything): careers-industry-core/inc/{helpers,security,privacy,emails,site-data,collections,seed,contact,updater,uninstall-wipe}.php, careers-industry-core/*.php, careers-industry-core/assets/**, careers-industry/inc/{setup,shared-text,site-text,chrome,snapshot,snippet,guide-layout,updater}.*, careers-industry/*.php, careers-industry/assets/**, careers-industry/{parts,patterns,templates}/**, careers-industry/{theme.json,style.css}, tools/**, tests/e2e/* (setup, helpers, fixtures, config, mu-plugins)
- Smoke specs (always run): 01-public, 02-snapshots, 03-forms, 07-accessibility, 08-security, 10-emails, 16-privacy, 17-scripts

## Stack notes

- The end-to-end suite needs Docker. When Docker is unavailable, say the suite did not run; never report it as passing. CI runs it on every pull request. Docker can run in a cloud session: if `docker info` fails, start the daemon (`dockerd &`) before assuming it is missing. Docker Hub can refuse the image pull with 429 Too Many Requests; then the suite did not run. Before a full local run, restart the site (`npm run e2e:stop && npm run e2e:start`): leftover Review Events from earlier runs fail `22-portfolio-reviews`, and leftover Events fail `07-accessibility` and `15-convert` on contrast. The full suite takes about half an hour on one machine. Run one end-to-end run per site at a time: a subagent's run and the controller's on the same site collide and fail unrelated specs; give a parallel run its own site (`tests/e2e/sites.sh`) or wait.
- On a pull request that touches more than words for people, read the shard jobs (`newest / e2e (WordPress newest, N/6)`) when `e2e (passed)` fails, and fix or report the failure before merging. The suite fails on a test that only passes on retry (`failOnFlakyTests` in CI).
- `dev/checks.php` runs without WordPress (it uses `dev/wp_shim.php`): put new rules in pure functions so it can test them.
- `careers-industry/inc/updater.php` and `careers-industry-core/inc/updater.php` must stay identical; the `site` job diffs them.
- Each code change updates the docs in the same pull request; see AGENTS.md, "Every code change updates the docs".
