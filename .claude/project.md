# Project config

<!-- Read by the dev-skills plugin. Keep facts here; keep instructions in the skills. -->

## Project

- Name: Careers & Industry website
- Kind: site
- Languages and frameworks: PHP 8.0–8.3 with WordPress (block theme `careers-industry/` and plugin `careers-industry-core/`), JavaScript, CSS, a little Python in `tools/`; an Astro (Starlight) docs site, the Learn site, in `docs/site/`
- Who reads the docs: the owner, a UX designer who is not a developer, plus coding agents
- Default branch: main
- Issue tracker: GitHub Issues in JoeyHartz/careers-industry-wp

## Checks

Cheapest first. Each row says what the check proves and which changes it is enough for.

| Layer | Command | Proves | Enough for | Time |
| --- | --- | --- | --- | --- |
| Static | `find careers-industry careers-industry-core -name '*.php' -print0 \| xargs -0 -n1 php -l` and `vendor/bin/phpcs` | PHP syntax; WordPress coding and security standards | comments, copy in PHP, formatting | seconds |
| Static (site) | the `site` job in `.github/workflows/ci.yml`: `node --check` on the theme, plugin and tools JS, then `node tools/prune-sections.js --check`, `node tools/site-text.js --check`, `node tools/guide-capture.js --validate`, `python3 tools/patterns.py --check`, `bash tools/build-assets.sh` | JS syntax; generated sections, site text, guides and patterns match their sources; assets build | JS, CSS, site text, patterns | seconds |
| Unit | `php dev/checks.php` | pure rules and source checks, without WordPress | logic inside pure functions | seconds |
| Docs | `cd docs/site && npm run index && npm run coverage && npm run agents -- --check` | every file and function has a current entry; `docs/agents/` is up to date | every code change (AGENTS.md) | seconds |
| Feature | `npx playwright test --config tests/e2e/playwright.config.js {specs}` | a feature works in a real WordPress site | changes inside one feature | minutes |
| Full | `npm run e2e`, and `cd docs/site && npm run check` for the Learn site | everything works together | shared code, test setup, releases | long |

- Set up the test environment: `npm ci`, `composer install` (as root, set `COMPOSER_ALLOW_SUPERUSER=1` or the WordPress standards are not registered and PHPCS fails with "Referenced sniff does not exist"), `cd docs/site && npm ci`; for end-to-end, `npm run e2e:start` (needs Docker)
- Tear it down: `npm run e2e:stop`
- Required checks on pull requests: the `php`, `phpcs`, `site`, `audit` and `docs` jobs in `ci.yml` (workflow "Checks"), and the `e2e` job in `e2e.yml` (workflow "End-to-end"). `main` has no branch protection or rulesets, so nothing on GitHub enforces this; agents do.

## Domain and docs

- Glossary: CONTEXT.md
- Voice and tone: docs/voice.md
- Decision records: docs/adr/ (amended in place with dated banners)
- Developer reference: docs/developing.md; code reference in docs/agents/ (start at docs/agents/README.md)
- Living docs: yes (see AGENTS.md, "Every code change updates the docs"; writing rules in docs/site/WRITING.md)
  - Index units: `cd docs/site && npm run index`
  - Coverage report: `cd docs/site && npm run coverage`
  - Stamp a checked page: `cd docs/site && node scripts/stamp.mjs {page}`; for a code note, `npm run stamp-notes -- {id}`
  - Regenerate agent docs: `cd docs/site && npm run agents`
  - Unit extractors: PHP `docs/site/scripts/units/php-units.php`; JavaScript `js-units.mjs`; Python `py-units.py`; shell `sh-units.mjs`; YAML `yml-units.mjs`
  - Exclude from coverage: careers-industry/assets/js/qr.js should be (a bundled third-party QR code library the project calls but does not maintain), but `inScope()` in `docs/site/scripts/index-source.mjs` does not exclude it yet, so today it is still covered
- Prose that no check covers, to sweep after a change: `docs/site/src/content/docs/` overviews, tours, lessons and quizzes; `docs/site/src/data/glossary.json`; `docs/*.md`; the READMEs; CONTEXT.md
- Generated files, never edited by hand: `docs/agents/`: `cd docs/site && npm run agents`

## Workflow

- Specs and briefs: docs/superpowers/specs/
- Plans: docs/superpowers/plans/
- Progress log: docs/superpowers/specs/<program>-progress.md
- Plan review: pr
- Merge: auto
- Changes that always wait for the owner: none
- Fix rounds before stopping on a failing check: 3
- Model tiers: strongest for data models, security and copy the spec fixes word for word; mid-tier for mechanical edits

## Versioning

- Scheme: size
- Release version lives in: VERSION. The release workflow stamps it into the theme and plugin headers inside the release zip only, so the headers in the repo stay behind; leave them alone.
- Release trigger: a change to VERSION on main (`.github/workflows/release.yml`)
- Size rules (scheme: size):
  - Major: substantial changes that significantly touch every aspect of the release.
  - Minor: substantial changes to a feature; new features; substantial changes to the user interface or backend; substantial security or bug fixes. Triggers: a new screen, new stored data, a new email or notification, a new route or endpoint, any security fix.
  - Patch: any small change to any part of a release, such as wording, styling, or a small behavior change inside an existing feature.

## Features

Draft map, confirmed by the owner as a draft on 2026-12-08; the audit skill checks it. Specs are in `tests/e2e/specs/`, named `NN-name.spec.js`.

| Feature | Source paths | Specs | Version |
| --- | --- | --- | --- |
| Accounts | careers-industry-core/inc/accounts/** | 04-accounts, 05-permissions | 1.0.0 |
| Events | careers-industry-core/inc/events/**, careers-industry-core/inc/{events,ics}.php, careers-industry/inc/event-page.php | 33-site-events, 34-event-sign-ups, 36-series-and-site-calendar, 46-event-plans | 1.0.0 |
| Portfolio reviews | careers-industry-core/inc/reviews/** | 22-portfolio-reviews, 35-review-events-on-events | 1.0.0 |
| Expo | careers-industry-core/inc/expo/**, careers-industry/inc/expo-pages.php | 24-expo-registrations through 31-expo-return | 1.0.0 |
| Relationships | careers-industry-core/inc/relationships/** | 32-partner-orgs, 41-relationships, 42-contacts, 43-relationships-page, 44-relationships-import, 45-staff-tasks | 1.0.0 |
| Pathways | careers-industry-core/inc/{pathways,pathway-pages}.php, careers-industry/inc/pathway-page.php | 37-pathways, 38-career-interests, 39-pathway-pages | 1.0.0 |
| Jobs | careers-industry-core/inc/jobs.php | 40-job-pay | 1.0.0 |
| Advising | careers-industry-core/inc/advising.php | 23-meetings | 1.0.0 |
| Site building | careers-industry/inc/{blocks,block-styles,sections,section-patterns,parts,pages,menus,convert*}.php | 12-blocks, 13-features-in-blocks, 14-site-parts, 15-convert, 18-layout, 19-features, 20-patterns, 21-motion | 1.0.0 |
| Editing and admin | careers-industry-core/inc/{admin*,inquiries-admin}.php | 06-admin, 09-editing, 11-admin-workflow | 1.0.0 |

- Shared paths (run everything): careers-industry-core/inc/{helpers,security,privacy,emails,site-data,collections,seed,contact,updater,uninstall-wipe}.php, careers-industry-core/*.php, careers-industry-core/assets/**, careers-industry/inc/{setup,shared-text,site-text,chrome,snapshot,snippet,guide-layout,updater}.*, careers-industry/*.php, careers-industry/assets/**, careers-industry/{parts,patterns,templates}/**, careers-industry/{theme.json,style.css}, tools/**, tests/e2e/* (setup, helpers, fixtures, config, mu-plugins)
- Smoke specs (always run): 01-public, 02-snapshots, 03-forms, 07-accessibility, 08-security, 10-emails, 16-privacy, 17-scripts

## Stack notes

- The end-to-end suite needs Docker. When Docker is unavailable (as in cloud sessions so far), say the suite did not run; never report it as passing. CI runs it on every pull request.
- `dev/checks.php` runs without WordPress (it uses `dev/wp_shim.php`): put new rules in pure functions so it can test them.
- `careers-industry/inc/updater.php` and `careers-industry-core/inc/updater.php` must stay identical; the `site` job diffs them.
- Each code change updates the docs in the same pull request; see AGENTS.md, "Every code change updates the docs".
