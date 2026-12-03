# Learn docs site, pilot. Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A private docs site that teaches a complete beginner to code through this repository. The pilot ships the site's frame, its build-time code excerpts, the coverage check, the glossary, the interactive components, Cloudflare deploy, all of Foundations, and Events end to end.

**Architecture:** An Astro Starlight site in `docs/site/`. Before each build, `scripts/index-source.mjs` lists every in-scope repository file and every named function (PHP through PHP's own tokenizer, JavaScript through acorn, Python through `ast`, shell and workflow YAML by their structure) into `src/generated/source-index.json`. MDX components read code from the repository through that index, so nothing is pasted. `scripts/coverage.mjs` compares the index with what the pages document.

**Tech Stack:** Astro + `@astrojs/starlight` (MDX), `starlight-links-validator`, acorn + acorn-walk, `yaml`, `@wp-playground/client`, vitest, `@playwright/test` 1.63.0 (the root's version, so the pre-installed browser works), wrangler (Cloudflare Pages), GitHub Actions. Exact versions are pinned with `npm i --save-exact`, and `package-lock.json` is committed.

**Spec:** [`docs/superpowers/specs/2026-12-03-learn-docs-site-design.md`](../specs/2026-12-03-learn-docs-site-design.md). Domain terms: [`CONTEXT.md`](../../../CONTEXT.md).

## Global Constraints

- Everything new lives in `docs/site/`, except one job in `.github/workflows/ci.yml`, a new `.github/workflows/docs.yml`, `.gitignore` lines, and a paragraph in `docs/developing.md`. No file in `careers-industry/` or `careers-industry-core/` changes.
- **Scope of "the codebase"**: git-tracked files under `careers-industry/`, `careers-industry-core/`, `tests/`, `tools/`, `dev/`, `.github/workflows/`, plus the root files `composer.json`, `package.json`, `.phpcs.xml.dist`, `VERSION`, `.gitignore`, `.git-blame-ignore-revs`. Not `docs/`, not lockfiles (`composer.lock`, `package-lock.json`).
- **File kinds:** `code` (`.php .js .py .sh .yml .yaml`), `markup` (`.html .css .json .xml .conf .txt .md`, plus `VERSION` and the dotfiles), and `asset` (`.woff2 .ttf .png .jpg .jpeg .webp .svg .ico .gif`). Code and markup files need a page whose frontmatter `source` is that path. Asset files need a page whose `covers` globs match them.
- **Unit ids** (`file#name`): PHP functions `name` and methods `Class::method`. JavaScript names are qualified by their enclosing named functions, joined with `.`. JavaScript counts function declarations; variable, assignment-target and object-property functions with a static name (`A.expoMe`, `render`); and arrows. Anonymous callbacks passed as arguments do not count, and nor do functions that are properties of an object literal which is itself passed as an argument (`el('button', { onClick: function(){} })`). Neither do PHP closures in variables. All of these are explained inside their parent. If one scope still has two units with the same name, the second and later get `~2`, `~3` and so on, in file order. Python `def` names are qualified by their class (`Class.method`), shell functions use `name`, and workflow jobs use `jobs.<id>`.
- **Unit hash** = the first 10 hex characters of the SHA-256 of the unit's lines, each with trailing whitespace removed, joined with `\n`.
- **Doc entry markup** (what the coverage check reads): `<Function file="<path>" name="<name>" hash="<hash>">…</Function>`, with exactly these three string attributes.
- **Coverage mode** is set in `docs/site/coverage.config.json` as `{ "strict": false }`. When false, problems print as GitHub `::warning` lines and the exit code is 0. When true, they print as `::error` lines and the exit code is 1. Flip it only when coverage is 100%.
- **Voice:** "you", US English, short sections with one idea each. Every technical term is a `<Term>` at its first use on each page. Never say "simply", "just" or "obviously".
- **Cloudflare:** the Pages project is named `careers-industry-learn`, and the repo secrets are `CLOUDFLARE_API_TOKEN` and `CLOUDFLARE_ACCOUNT_ID`. Access allows `@illinois.edu` emails and the owner's own address (the owner enters it in the Cloudflare dashboard; it is never written in the repo).
- The site's design tokens and fonts come from `careers-industry/assets/css/tokens.css` and `careers-industry/assets/fonts/`, copied at build time and never duplicated by hand.
- Action versions are pinned by commit SHA with a version comment, as in the existing workflows.

## Review Focus

- **A JavaScript name reused in two scopes of one file** (`render` inside two different section functions) must give two distinct ids, never one id or a crash. Pinned in Task 2.
- **Code edited after its page was written**: the coverage check must call the entry stale, naming the page, file and function. Pinned in Task 4.
- **A walkthrough step pointing past the end of a function that has shrunk**: the build must fail and name the page and the step. It must not highlight nothing in silence. Pinned in Task 3.
- **A `<Term>` with a key the glossary doesn't have**: the build must fail and name the key. Pinned in Task 5.
- **The Playground cannot start** (zip missing, playground.wordpress.net unreachable): the reader sees a plain message saying what happened and what they can read instead, not an empty box. Pinned in Task 7.

---

### Task 1: The site's frame

**Files:**
- Create: `docs/site/package.json`, `docs/site/astro.config.mjs`, `docs/site/tsconfig.json`, `docs/site/src/content.config.ts`, `docs/site/src/styles/brand.css`, `docs/site/scripts/copy-brand.mjs`, `docs/site/src/content/docs/index.mdx`, `docs/site/playwright.config.mjs`, `docs/site/tests/e2e/frame.spec.mjs`
- Modify: `.gitignore`

**Interfaces:**
- Produces: the npm scripts `prebuild` (runs `copy-brand` and then `index`), `build`, `preview`, `test` (vitest), `e2e` (Playwright against `astro preview` on port 4321), and `check` (index, coverage, build, test, e2e). Sidebar groups, in order: Start here · Learn (Part 0 Foundations … Part 6, each autogenerated from `learn/<NN-part>/`) · Codebase (Theme `codebase/careers-industry/`, Plugin `codebase/careers-industry-core/`, Checking & shipping `codebase/checking-and-shipping/`) · Glossary · Contributing.
- `copy-brand.mjs` copies `tokens.css` to `src/styles/tokens.generated.css` and the four `.woff2` fonts to `public/fonts/`.

- [ ] **Step 1: Write the failing e2e test** `frame.spec.mjs`:
  - `home page renders with the site's fonts and colours`: the heading's computed font-family contains `Fraunces`, and `--sl-color-accent` resolves to a colour from tokens.css (`#c84500` in light mode).
  - `no horizontal scroll at 375px`: `document.documentElement.scrollWidth <= 375`.
  - `dark mode`: with `colorScheme: 'dark'`, the page background is not `rgb(255, 255, 255)`.
- [ ] **Step 2: Run** `cd docs/site && npm run build && npm run e2e`. Expected: FAIL (no site yet).
- [ ] **Step 3: Scaffold** Starlight with title "Learn the Careers & Industry code" and the sidebar above. Register `starlight-links-validator`. In `brand.css`, map Starlight's `--sl-color-*` and `--sl-font` variables to the tokens, for light and dark. Add the `.gitignore` lines `docs/site/dist/`, `docs/site/.astro/`, `docs/site/src/generated/`, `docs/site/src/styles/tokens.generated.css`, `docs/site/public/fonts/`, `docs/site/public/playground/*.zip` and `docs/site/test-results/`.
- [ ] **Step 4: Run** `npm run build && npm run e2e`. Expected: PASS.
- [ ] **Step 5: Commit** `feat(docs-site): the site's frame, colours and fonts`.

### Task 2: The source index

**Files:**
- Create: `docs/site/scripts/index-source.mjs`, `docs/site/scripts/units/php-units.php`, `docs/site/scripts/units/py-units.py`, `docs/site/scripts/units/js-units.mjs`, `docs/site/scripts/units/sh-units.mjs`, `docs/site/scripts/units/yml-units.mjs`, `docs/site/scripts/units/hash.mjs`, `docs/site/tests/unit/index-source.test.mjs`, fixtures in `docs/site/tests/fixtures/units/` (`sample.php`, `sample.js`, `sample.py`, `sample.sh`, `sample.yml`)

**Interfaces:**
- Produces `src/generated/source-index.json`:
  `{ files: [{ path, kind: 'code'|'markup'|'asset', lang, lines }], units: [{ id: '<path>#<name>', file, name, kind: 'function'|'method'|'job', lang, start, end, hash }] }`. Lines are 1-based and inclusive.
- Exports: `listUnits(path: string, text: string): Unit[]` (it dispatches on the file extension) and `unitHash(lines: string[]): string`. `index-source.mjs` takes an optional `--root <dir>` (default: the repository root), uses `git ls-files` for the scope, and runs `php` and `python3` as child processes.

- [ ] **Step 1: Write the failing tests:**
  - `php: functions and Class::method with line ranges`;
  - `php: a closure in a variable is not a unit`;
  - `js: nested names are qualified (outer.inner), A.expoMe and object-property functions count, an anonymous callback does not`;
  - `js: the same name in two scopes gives two ids` (fixture: `function a(){ function render(){} } function b(){ function render(){} }` gives `a.render` and `b.render`);
  - `py: Class.method`;
  - `sh: name() {` functions;
  - `yml: jobs.<id>` spans from the job's key to the line before the next job;
  - `hash ignores trailing whitespace` and is 10 hex characters;
  - `scope`: run on the real repository, the index has no path under `docs/` and no lockfile, it contains `careers-industry-core/inc/events/rules.php#cic_event_slug`, and `.woff2` files have kind `asset`.
- [ ] **Step 2: Run** `npx vitest run tests/unit/index-source.test.mjs`. Expected: FAIL.
- [ ] **Step 3: Implement.** PHP uses `token_get_all` (T_FUNCTION followed by T_STRING, with the enclosing class tracked by brace depth). JavaScript uses acorn `ecmaVersion: 'latest'`, `sourceType: 'script'`, falling back to `'module'`, with a walk that keeps a stack of named ancestors. Python uses `ast.walk` with `end_lineno`. Shell matches `^\s*(function\s+)?([A-Za-z_][\w-]*)\s*\(\)\s*\{` and the end is its matching `}`. YAML uses `yaml`'s `parseDocument` line positions.
- [ ] **Step 4: Run** the tests. Expected: PASS. Run `npm run index` on the repository; it prints the counts of files and units (expect about 2,700 units).
- [ ] **Step 5: Commit** `feat(docs-site): index every file and function the docs must cover`.

### Task 3: Code, Function and Walkthrough components

**Files:**
- Create: `docs/site/src/components/Code.astro`, `docs/site/src/components/Function.astro`, `docs/site/src/components/Walkthrough.astro`, `docs/site/src/components/Step.astro`, `docs/site/src/lib/source.mjs`, `docs/site/src/content/docs/contributing/components.mdx`, `docs/site/tests/unit/source.test.mjs`, `docs/site/tests/e2e/walkthrough.spec.mjs`

**Interfaces:**
- Consumes: `source-index.json` (Task 2).
- `src/lib/source.mjs` exports `getUnit(file, name): Unit` and `getCode(file, name?): { code, lang, start, end }`. Leaving out `name` returns the whole file. Both throw `Error("<file>#<name> is not in the source index (renamed or removed?)")`.
- `<Code file name? />` shows the real code with Expressive Code, its line numbers starting at the unit's `start`, and a link to the file's Codebase page.
- `<Function file name hash>`: a heading with the function's name and an anchor `#fn-<name>`, where dots become `-` and `::` becomes `--`. Writers put inside it: `<Summary>`, a "When it runs" paragraph, "What goes in / what comes out", a `<Walkthrough>`, "If you changed this", and "Related". The template is in `components.mdx`.
- `<Walkthrough file name>` with `<Step lines="a-b">prose</Step>` children. Lines count from 1 at the function's first line. Choosing a step (click, or Enter/Space when focused, or the Next and Back buttons) adds the class `is-active` to exactly those code lines. A range outside `1..(end-start+1)` throws at build: `Walkthrough <file>#<name>: step "<lines>" is outside the function's <n> lines`.

- [ ] **Step 1: Write the failing tests:**
  - unit: `getCode returns cic_event_slug's lines from rules.php`; `getUnit throws naming the id for a missing function`; `step range validation throws with the message above for lines="1-9999"`.
  - e2e on `/contributing/components/`: `choosing step 2 marks exactly its lines`; `Next moves to step 3`; `the steps work by keyboard`.
- [ ] **Step 2: Run** `npx vitest run tests/unit/source.test.mjs && npm run build && npx playwright test walkthrough`. Expected: FAIL.
- [ ] **Step 3: Implement** the components. `components.mdx` (Contributing › Components) shows each component on `careers-industry-core/inc/events/rules.php#cic_event_slug` and is the template writers copy.
- [ ] **Step 4: Run** the same commands. Expected: PASS.
- [ ] **Step 5: Commit** `feat(docs-site): show real code with annotated, step-through walkthroughs`.

### Task 4: The coverage check

**Files:**
- Create: `docs/site/scripts/coverage.mjs`, `docs/site/scripts/stamp.mjs`, `docs/site/coverage.config.json`, `docs/site/tests/unit/coverage.test.mjs`, fixtures in `docs/site/tests/fixtures/coverage/`

**Interfaces:**
- Consumes: `source-index.json`, and every `src/content/docs/**/*.mdx` (frontmatter `source: string`, `covers: string[]`, plus the `<Function …>` tags).
- `coverage.mjs` exports `checkCoverage(index, pages): { missingFiles, missingUnits, orphans, stale, percent }`. Its CLI prints one line per problem: `missing file <path>`, `missing <id>`, `orphan <page>: <id> no longer exists`, `stale <page>: <id> changed (was <old>, now <new>)`, and then `coverage: <n>% of <total> files and functions`. The exit code follows `coverage.config.json` (Global Constraints). It also writes `src/generated/coverage.json`, which the Contributing › Coverage page shows as a table by folder.
- `stamp.mjs <page.mdx>…` rewrites each `<Function>` tag's `hash` to the current hash. A writer runs it after checking the prose still matches the code.

- [ ] **Step 1: Write the failing tests:**
  - `a file with no page is missing`; `a function with no <Function> is missing`;
  - `an asset matched by covers is covered`;
  - `an entry whose function was removed is an orphan`;
  - `an entry whose hash differs is stale, naming the page, the file and the function`;
  - `the same source split across two pages counts once`;
  - `strict:false exits 0 with ::warning lines; strict:true exits 1 with ::error lines`;
  - `stamp updates only hash attributes and leaves the rest of the file byte for byte`.
- [ ] **Step 2: Run** `npx vitest run tests/unit/coverage.test.mjs`. Expected: FAIL.
- [ ] **Step 3: Implement.** Read frontmatter with `yaml`. Find `<Function` tags with a regex over the MDX source; the three attributes are plain strings by convention (Global Constraints).
- [ ] **Step 4: Run** the tests. Expected: PASS.
- [ ] **Step 5: Commit** `feat(docs-site): coverage check for missing, removed and changed code`.

### Task 5: Glossary and tooltips

**Files:**
- Create: `docs/site/src/data/glossary.json`, `docs/site/src/components/Term.astro`, `docs/site/src/content/docs/glossary.mdx`, `docs/site/src/lib/glossary.mjs`, `docs/site/tests/unit/glossary.test.mjs`, `docs/site/tests/e2e/term.spec.mjs`

**Interfaces:**
- `glossary.json` is `{ "<key>": { "term": "Hook", "short": "<one sentence>", "long": "<one paragraph, may use other keys as [[key]]>", "see": ["<key>"] } }`, with keys in lowercase-hyphenated form.
- `<Term k="hook">hooks</Term>` shows the text with a dotted underline. Hover or focus shows `short` in a tooltip, and clicking goes to `/glossary/#<key>`. An unknown key throws `Unknown glossary term "<key>"`. `[[key]]` inside `long` becomes a link.
- `glossary.mdx` lists every entry A to Z, with an anchor per key.
- Minimum entries: website, web page, browser, server, request, response, url, html, css, javascript, php, json, yaml, shell, code, programming-language, file, folder, repository, git, commit, branch, pull-request, function, argument, return-value, variable, string, number, boolean, array, condition, loop, wordpress, theme, plugin, hook, action, filter, database, table, post, post-type, post-meta, option, block, template, rest-api, rewrite-rule, redirect, query-variable, escape, nonce, timestamp, time-zone, cron, email, test, automated-test, ci, docker. Domain words are **not** entries. Pages link domain words to `CONTEXT.md` on GitHub instead.

- [ ] **Step 1: Write the failing tests:**
  - unit: `unknown key throws naming it`; `every [[key]] in a long definition exists`; `every "see" key exists`; `the minimum entries are present`.
  - e2e: `focusing a Term shows its short definition`; `clicking goes to its glossary anchor`.
- [ ] **Step 2: Run** them. Expected: FAIL.
- [ ] **Step 3: Implement** and write all the entries in the voice from Global Constraints. Each `short` is one sentence a beginner understands without any other entry.
- [ ] **Step 4: Run** them. Expected: PASS.
- [ ] **Step 5: Commit** `feat(docs-site): glossary with tooltips`.

### Task 6: Sandbox, Flow and Quiz

**Files:**
- Create: `docs/site/src/components/Sandbox.astro`, `docs/site/src/components/Flow.astro`, `docs/site/src/components/Stage.astro`, `docs/site/src/components/Quiz.astro`, `docs/site/src/components/Choice.astro`, `docs/site/tests/e2e/interactive.spec.mjs`; add each to `contributing/components.mdx`.

**Interfaces:**
- `<Sandbox html? css? js? from? height?>` shows three editable panes (only those given) and a preview `<iframe sandbox="allow-scripts">` with no same-origin access. The preview rebuilds 300 ms after typing stops. Reset restores the starting text. `from="<file>"` with `css-rule=".selector"` starts the CSS pane with that rule's real text from the repository.
- `<Flow title>` with `<Stage label who="browser|server|wordpress|plugin|theme|database">prose</Stage>` children shows the stages as boxes joined by arrows. Next and Back light one stage at a time, and the prose of the lit stage is shown. It works by keyboard and is announced through `aria-live`.
- `<Quiz question>` with `<Choice correct?>text<span slot="why">explanation</span></Choice>`. Choosing an answer marks it right or wrong and shows its `why`; another answer can then be tried.

- [ ] **Step 1: Write the failing e2e tests:**
  - `editing the CSS pane changes the preview`; `Reset restores the starting text`;
  - `sandbox script cannot read the parent page` (`window.parent.document` throws inside the frame);
  - `Flow Next lights stage 2 and shows its text`;
  - `choosing a wrong answer shows its explanation and allows another try`.
- [ ] **Step 2: Run** `npm run build && npx playwright test interactive`. Expected: FAIL.
- [ ] **Step 3: Implement** in plain TypeScript islands with no UI framework. The editor is a `<textarea>` with monospace type and tab-to-indent.
- [ ] **Step 4: Run** it. Expected: PASS.
- [ ] **Step 5: Commit** `feat(docs-site): live sandboxes, step-through flows and quizzes`.

### Task 7: WordPress Playground

**Files:**
- Create: `docs/site/src/components/Playground.astro`, `docs/site/scripts/build-zips.sh`, `docs/site/playground/seed.php`, `docs/site/tests/e2e/playground.spec.mjs`
- Modify: `docs/site/package.json` (`prebuild` also runs `build-zips.sh`)

**Interfaces:**
- `build-zips.sh` zips `careers-industry/` and `careers-industry-core/` unminified (the theme uses the source files when no `.min` file exists, `careers-industry/inc/setup.php:58`) into `public/playground/`.
- `<Playground land="/events/" caption>` shows a "Start the real site in your browser" button. Nothing loads until it is pressed. On press it fetches both zips and `seed.php` from the same site (so the Access login cookie is sent), then calls `startPlaygroundWeb({ iframe, remoteUrl: 'https://playground.wordpress.net/remote.html', blueprint })`. The blueprint uses `preferredVersions: { php: '8.3', wp: 'latest' }`, installs the theme and plugin from literal resources made from the fetched bytes, runs `seed.php`, and lands on `land`. The caption says the code runs only in the reader's browser.
- `seed.php` does what `tests/e2e/setup.sh` does for a fresh site: postname permalinks, timezone `America/Chicago`, the theme first with `ci_create_pages()`, then the plugin activated. It then creates three Events with `cic_event_apply()` (`careers-industry-core/inc/events/admin.php:158`): one upcoming with sign-up open, one past, one cancelled. Plain demo titles only.
- On any failure, the box shows: "The live site couldn't start here (<reason>). Everything it would show is explained in the pages above." The reason is "it couldn't be downloaded" for a missing zip and "Playground is unreachable" when the remote fails.

- [ ] **Step 1: Spike.** By hand in a scratch page, confirm the literal-resource install and `seed.php` work, and that the Events page lists the three Events. Record the client version used. If a step from this task's interface doesn't exist in that client version, use the nearest equivalent and note it in the commit.
- [ ] **Step 2: Write the failing e2e tests:**
  - `nothing loads before the button is pressed` (no request to playground.wordpress.net);
  - `a missing zip shows the "couldn't be downloaded" message` (the route is stubbed to 404).
- [ ] **Step 3: Run** `npx playwright test playground`. Expected: FAIL.
- [ ] **Step 4: Implement.**
- [ ] **Step 5: Run** it. Expected: PASS. Then check by hand that the real Playground starts and lands on Events.
- [ ] **Step 6: Commit** `feat(docs-site): run the real theme and plugin in the reader's browser`.

### Task 8: CI, deploy and access

**Files:**
- Modify: `.github/workflows/ci.yml` (a new job `docs`), `docs/developing.md` (a short "Docs site" section)
- Create: `.github/workflows/docs.yml`, `docs/site/DEPLOY.md`, `docs/site/README.md`

**Interfaces:**
- `ci.yml` job `docs`: checkout, then `cd docs/site && npm ci --no-audit --no-fund && npx playwright install --with-deps chromium && npm run check`. The coverage step prints warnings while not strict.
- `docs.yml`: on `push` to `main`, build and run `npx wrangler pages deploy dist --project-name=careers-industry-learn --branch=main`. On `pull_request` from this repository, deploy with `--branch=${{ github.head_ref }}` and write the preview URL to the step summary. `permissions: contents: read`. Credentials come from `secrets.CLOUDFLARE_API_TOKEN` and `secrets.CLOUDFLARE_ACCOUNT_ID`. Skip with a notice when the secrets are empty.
- `DEPLOY.md` gives the owner numbered steps:
  1. Create the Pages project `careers-industry-learn` (Direct Upload).
  2. Create an API token with "Cloudflare Pages: Edit".
  3. Add the two repo secrets.
  4. In Zero Trust, add an Access application for `careers-industry-learn.pages.dev` **and** `*.careers-industry-learn.pages.dev` (the previews), with a policy allowing emails ending in `@illinois.edu` plus the owner's address, and login by One-time PIN.
  5. Check that a private window gets the login page.
- `developing.md`: where the site lives, that code changes may leave entries stale, how to run `npm run check` in `docs/site`, and `stamp.mjs`.

- [ ] **Step 1: Validate** both workflows with `npx --yes @action-validator/cli .github/workflows/docs.yml .github/workflows/ci.yml` (or `actionlint` if available). Expected: no errors.
- [ ] **Step 2: Run** the `docs` job's commands locally from a clean `npm ci`. Expected: PASS, with coverage warnings.
- [ ] **Step 3: Commit** `ci(docs-site): check the docs on every pull request and deploy them to Cloudflare Pages`.

### Task 9: Start here and Foundations

**Files:**
- Create: `docs/site/WRITING.md` (the voice, the lesson template, the reference template from spec point 6, how to run `stamp.mjs`, and "check every claim against the code"), and in `docs/site/src/content/docs/`: `start-here.mdx`, `learn/00-foundations/01-what-is-a-website.mdx`, `02-browser-and-server.mdx`, `03-files-folders-and-this-repository.mdx`, `04-what-is-code.mdx`, `05-reading-a-function.mdx`, `06-what-is-wordpress.mdx`

**Interfaces:**
- Consumes: every component from Tasks 3, 5, 6 and 7.
- Every lesson starts with "What you'll learn" (2 to 4 bullets) and ends with a `<Quiz>` (2 or 3 questions) and "Next". It uses at least one interactive component:
  - 02: `<Flow>` of a visitor asking for the Events page;
  - 03: the repository's real top-level tree, from the source index;
  - 04: `<Sandbox>` with the HTML, CSS and JavaScript of a tiny button styled with real tokens;
  - 05: a `<Walkthrough>` of `cic_event_slug`;
  - 06: a `<Playground>`.
- `start-here.mdx`: who the site is for, how Learn and Codebase fit together, how tooltips and the glossary work, and the suggested route.

- [ ] **Step 1: Write** `WRITING.md`, then the lessons.
- [ ] **Step 2: Check accuracy.** Every claim about this repository is checked against the code it names. Have a fresh reviewer read each lesson as a beginner and list every word they couldn't follow, then fix those.
- [ ] **Step 3: Run** `npm run check`. Expected: PASS (links valid, Terms known).
- [ ] **Step 4: Commit** `docs(site): Start here and Part 0, Foundations`.

### Task 10: Events reference pages

**Files:**
- Create, in `docs/site/src/content/docs/codebase/`: `careers-industry-core/index.mdx` (the plugin overview), `careers-industry-core/inc/events.mdx`, `careers-industry-core/inc/events/index.mdx` (the folder: what each file does and how they call each other, as a diagram), `.../events/{rules,store,routes,lifecycle,booking,series,calendar,admin}.mdx`, `careers-industry/index.mdx` (the theme overview), `careers-industry/inc/event-page.mdx`, `careers-industry/assets/js/sections/events.mdx`, `careers-industry/assets/js/sections/event-pages.mdx`, `codebase/index.mdx`, `checking-and-shipping/index.mdx` (what the section will hold; its pages come in later batches)

**Interfaces:**
- Consumes: the reference template (`WRITING.md`, spec point 6) and the `<Function>` markup (Global Constraints).
- Each page has `source:` frontmatter and one `<Function>` per unit that the index lists for its file, in file order, stamped with `stamp.mjs`.

- [ ] **Step 1: Write** `rules.mdx` first (it's pure logic and the simplest), then stop for a self-check against `WRITING.md`. Then write the rest.
- [ ] **Step 2: Check accuracy.** A fresh reviewer compares every "When it runs", "goes in / comes out" and walkthrough step with the code, and checks each hook and caller named by searching for it. Fix every finding.
- [ ] **Step 3: Run** `node scripts/coverage.mjs`. Expected: no `missing`, `orphan` or `stale` line for any file listed under this task. Then run `npm run check`. Expected: PASS.
- [ ] **Step 4: Commit** `docs(site): Events reference, plugin and theme`.

### Task 11: The Events tour

**Files:**
- Create: `docs/site/src/content/docs/learn/05-features/01-events.mdx`

**Interfaces:**
- Consumes: the pages from Task 10, which it links to by function anchor (`#fn-<name>`).
- Sections:
  1. What an Event is (linking `CONTEXT.md` for Event, Event Type, Series).
  2. What staff do and what visitors see.
  3. `<Flow>` "A visitor opens an Event's page" (routes, store, theme `event-page.php`, `event-pages.js`).
  4. `<Flow>` "Staff save an Event" (admin `cic_event_apply`, rules `cic_event_clean`, store, lifecycle mails).
  5. Signing up and cancelling.
  6. Series and the site calendar.
  7. `<Playground land>` on the Events page.
  8. `<Quiz>` (3 questions).
- The tour may mention Parts 1 to 4, which don't exist yet, but must not link to them. Any term they would teach is a `<Term>`.

- [ ] **Step 1: Write** the tour.
- [ ] **Step 2: Check accuracy** as in Task 10, and have a beginner-read review as in Task 9.
- [ ] **Step 3: Run** `npm run check`. Expected: PASS.
- [ ] **Step 4: Commit** `docs(site): Events, a guided tour`. Then push `claude/keen-dirac-sjz2vr`.
