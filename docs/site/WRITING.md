# Writing for the Learn site

This guide is for anyone who writes or updates a page on this site: a lesson under Learn, or a reference page under Codebase. Follow it exactly. Every page should read as if one person wrote the whole site.

Read these first:

- [`src/content/docs/contributing/components.mdx`](src/content/docs/contributing/components.mdx): how every component works (`<Code>`, `<Walkthrough>`/`<Step>`, `<Function>`, `<Summary>`, `<Term>`, `<Sandbox>`, `<Flow>`/`<Stage>`, `<Quiz>`/`<Choice>`, `<Playground>`, `<RepoTree>`). Use them exactly as it shows.
- [`src/content/docs/contributing/coverage.mdx`](src/content/docs/contributing/coverage.mdx): what the coverage check counts.
- [`../../CONTEXT.md`](../../CONTEXT.md): the careers office's own words (Event, Organization, Published, and so on). The site shows them on its [Domain words](src/content/docs/domain-words/index.mdx) page, made from this file at build time.
- [`../voice.md`](../voice.md): how the site speaks to visitors. Words visitors read follow it, shown on the [Writing for visitors](src/content/docs/contributing/voice.mdx) page. This guide is only for the Learn site's own voice.
- The lessons in `src/content/docs/learn/00-foundations/`: worked examples of everything below.

## 1. Who you are writing for

The reader has never written code and has never used WordPress. They want to learn to code, and this repository is their course book. By the end they should be able to open any file here, say what each function does and when it runs, and predict what a change would do.

So:

- Assume nothing. If a word would puzzle someone who has only used a phone and a web browser, it needs a `<Term>` (section 4) or a plain explanation.
- Teach with the real code. Every example comes from this repository, read at build time (section 5). Never invent a toy example when a real one will do. A sandbox may hold a small piece of hand-written HTML around a real rule, but say which parts are real.
- One idea per section. If a section needs two headings' worth of ideas, split it.

## 2. Voice

| Rule | Do | Don't |
|---|---|---|
| Talk to the reader as "you". | You can open this file in your code editor. | The user can open this file. / We can open this file. |
| US English. The one exception is a word the code and CONTEXT.md spell their own way: an Event is **Cancelled**. | color, behavior, center | colour, behaviour, centre |
| Never "simply", "just" or "obviously" (not even "just" meaning "a moment ago"), and never call a step easy or "of course". They make a stuck reader feel slow. Saying a mistake is easy to make is fine: it is kind. | Add the date to the end. / The names are close, which makes this easy to mix up. | Just add the date. / Obviously this adds the date. / This part is easy. |
| Short sentences. One clause, or two joined by "and" or "but". | The browser asks for the page. The server sends it back. | The browser, having been given the address, which it reads from the bar, sends a request that the server, once it has built the page, answers. |
| Everyday analogies, once, then the real thing. | A function is like a recipe card: it has a name, it needs ingredients, and it hands you a dish. In code, the ingredients are called arguments. | Long, stretched analogies that the code later contradicts. |
| Say what happens, not what "is used". | `cic_event_upkeep_slug` asks `cic_event_slug` for the address. | The slug function is used for addressing. |
| Name things the way the code and CONTEXT.md do. | a Published Event, an Organization | a live event, a company |
| Present tense, active voice. | WordPress saves the post. | The post will be saved by WordPress. |
| Headings are plain statements or questions, sentence case. | ## What a function is made of | ## Function Anatomy 101 |
| No emojis, no exclamation marks in prose. | | |

When you finish a page, read it as the reader: someone who knows only the earlier lessons. Mark every word or step they couldn't follow and fix it.

## 3. Never link to a page that doesn't exist yet

Links are checked when the site is built (`starlight-links-validator`), and a broken one stops the build. Link only to pages that are in `src/content/docs/` now. If a later lesson or a Codebase page isn't written yet, name it in words ("Part 3 covers PHP"), with no link, and leave the linking to whoever writes that page. `<Code>` and `<Walkthrough>` link a file name to its Codebase page by themselves, and only once that page exists.

Never link to `CONTEXT.md` itself (on GitHub or anywhere else): a reader would leave the Learn site for a raw file, and the links checker can't check a heading there. Link a careers office word to its heading on the Domain words page instead (section 4). The links checker checks the part after `#` too, so a word that isn't in `CONTEXT.md` stops the build.

## 4. Technical words: `<Term>`

Wrap every technical word in `<Term>` the **first time it appears on each page**, and not again on that page. Headings and the frontmatter don't count: put the `<Term>` in the first sentence of prose that uses the word, even if a heading used it earlier.

```mdx
import Term from '../../../../components/Term.astro';

The <Term k="browser">browser</Term> sends a <Term k="request">request</Term>.
```

- `k` is the key in `src/data/glossary.json`. The text inside can be any form of the word (`<Term k="function">functions</Term>`).
- An unknown key stops the build and names the key and the page.
- If the word has no entry, add one (components.mdx, "Add a glossary entry", says how). Its `short` must make sense to someone who knows no other entry: a unit test fails if a short uses another entry's word, except a few everyday ones. Then run `npm run test`.
- The careers office's own words (Event, Member, Organization, Expo, Published, Draft, Cancelled, Past, Series…) are **not** glossary words, and pages don't define them again. Link the first use on a page to the word's heading on the Domain words page (`/domain-words/`), which is made from `CONTEXT.md` at build time:

```mdx
an [Event](/domain-words/#event), two [Review Sessions](/domain-words/#review-session)
```

  The part after `#` is the word as `CONTEXT.md` writes it, lowercase, with spaces as dashes (github-slugger, as for page addresses), and always the word's own form, whatever form the link text takes. A word missing from `CONTEXT.md` stops the build. If a page needs a word `CONTEXT.md` doesn't have, ask the owner to add it there; don't define it on the page. components.mdx, "Domain words", has the details.

- Code in backticks (`cic_event_slug`) is not a Term. Explain it in the sentence.

## 5. Every claim is checked against the code

A page is only useful if it is true. Before you write a sentence about this repository, open the file it is about and read it.

- **Show code with the components, never paste it.** `<Code file name>` and `<Walkthrough file name>` read the code from the repository at build time. A fenced code block may only hold MDX examples, made-up text for the reader to type, or output; never a copy of repository code.
- **Read the whole function**, then the functions it calls, then grep for the places that call it:
  `grep -rn "cic_event_slug" careers-industry careers-industry-core dev tests tools`
- **"When it runs" must name the real trigger**: the `add_action`/`add_filter` line and its hook name, the JavaScript event, the workflow's `on:`, or the functions that call it. Find it with grep, don't guess from the name.
- **"If you changed this" must follow the change to what a visitor or staff member would see.** Check whether anything stores or caches the result (post meta, options, transients like `cic_ev_site`), because then the change reaches some things only later.
- **Numbers and lists** (how many files, which pages, which hooks) come from the code or from a component that reads it (`<RepoTree>` reads the source index). Never count by hand into prose.
- **Behavior you describe should match a test where one exists.** `dev/checks.php` checks many pure functions with real inputs (for example `cic_event_slug( 'Resume Clinic', … ) === 'resume-clinic-2027-02-09'`). Quote those inputs and outputs, with one caveat. `dev/checks.php` runs without WordPress, against stand-ins in `dev/wp_shim.php`, and some stand-ins behave differently from WordPress (its `sanitize_title` is simpler than the real one: `checks.php` expects `window-x-1clinic-…` where real WordPress gives `window-x1clinic-…`). So when the function calls WordPress, confirm the output against WordPress's real behavior (read WordPress's code, or find an end-to-end test in `tests/e2e/`) before you quote it.
- **Comments in the code are claims too.** If a comment and the code disagree, the code wins; mention it to the owner.
- **Never say a line number in prose.** Lines move. Say "the first line of the function" or point to a `<Step>`.
- If you can't confirm something, leave it out, or say plainly that you're not sure and ask.

## 6. The lesson template (Learn)

Lessons live in `src/content/docs/learn/<part>/`, one file each, named with a two-digit number so they sort in order: `01-what-is-a-website.mdx`. The parts:

| Sidebar label | Folder |
|---|---|
| Part 0: Foundations | `learn/00-foundations` |
| Part 1: HTML & CSS | `learn/01-html-and-css` |
| Part 2: JavaScript | `learn/02-javascript` |
| Part 3: PHP basics | `learn/03-php-basics` |
| Part 4: WordPress | `learn/04-wordpress` |
| Part 5: How this site's features work | `learn/05-features` |
| Part 6: Checking & shipping | `learn/06-checking-and-shipping` |

Every lesson has this shape, in this order:

```mdx
---
title: What a function is              # a plain statement, sentence case
description: One sentence saying what the reader will be able to do after this lesson.
---

import Term from '../../../../components/Term.astro';
{/* import only the components the page uses */}

A short opening paragraph (2 to 4 sentences): where we are, and why this idea matters for reading this repository.

## What you'll learn

- 2 to 4 bullets, each something the reader can *do* ("Read a function's first line and say what it needs").

## One section per idea

Explain, then show the real code or an interactive component, then say what to notice.

## …

## Check your understanding

<Quiz question="…">…</Quiz>          {/* 2 or 3 <Quiz> blocks */}

## Next

One or two sentences on what comes next, naming the next lesson (link it if it exists).
```

Rules for the parts:

- **At least one interactive component** per lesson: `<Walkthrough>`, `<Sandbox>`, `<Flow>`, `<Playground>` or `<RepoTree>`. Each one is introduced by a sentence saying what to do with it ("Choose each step in turn and watch which part of the line lights up").
- **Quizzes test understanding, not trivia.** Ask the reader to predict, explain or choose ("What would the address be if the title were empty?"), never to recall a name or a number ("What line is the function on?"). Ideally one question asks "what happens if…".
- **Every `<Choice>` has a `why`**, the right one included. A wrong answer's `why` names the misunderstanding kindly and gives the correct picture ("That's a common guess, because… In fact…"). Never "Wrong." or "No."
- **Next** names what follows. If the next lesson doesn't exist yet, name it in words, with no link (section 3).
- Keep a lesson to roughly 800 to 1,500 words. If it grows past that, it is two lessons. The one exception is a feature tour (Part 5), which follows a whole feature through the code and may run to about 2,500 words.

## 7. The reference template (Codebase)

The Codebase section explains **every file and every function** in the codebase. One page per file. The page path mirrors the file's path without its extension:

| Source file | Page |
|---|---|
| `careers-industry-core/inc/events/rules.php` | `src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx` |
| `careers-industry/assets/js/sections/events.js` | `src/content/docs/codebase/careers-industry/assets/js/sections/events.mdx` |
| `tests/e2e/helpers.js` | `src/content/docs/codebase/checking-and-shipping/tests/e2e/helpers.mdx` |
| `.github/workflows/ci.yml` | `src/content/docs/codebase/checking-and-shipping/github/workflows/ci.mdx` |
| `.gitignore` | `src/content/docs/codebase/checking-and-shipping/gitignore.mdx` |

The rule, in one place (`codebasePath` in `src/lib/source.mjs`). A page's file path is the repository path with its extension removed:

- Theme and plugin files (`careers-industry/…`, `careers-industry-core/…`) go under `src/content/docs/codebase/`.
- Everything else (`tests/`, `tools/`, `dev/`, `.github/workflows/` and the root files) goes under `src/content/docs/codebase/checking-and-shipping/`, with a leading dot dropped from each part of the path.

Astro then makes the page's address by passing each part of that path through github-slugger's `slug` rule: lowercase, with dots and most punctuation removed. `codebasePath` applies the same rule, so its link matches the page.

One exception: a folder's own overview page is `<folder>/index.mdx`, which Astro addresses as the folder itself (`/codebase/careers-industry/templates/`). So a **file** whose name comes out as `index` gets the page `index-<its extension>.mdx` instead: `careers-industry/templates/index.html` is explained on `codebase/careers-industry/templates/index-html.mdx`, at `/codebase/careers-industry/templates/index-html/`. `codebasePath` does this too.

Another exception: when two files in the same folder have the same name once the extension is dropped, both pages keep the extension, joined with a dash. `careers-industry-core/assets/admin.css` and `admin.js` would both be `admin`, so they are explained on `codebase/careers-industry-core/assets/admin-css.mdx` and `admin-js.mdx`, at `/codebase/careers-industry-core/assets/admin-css/` and `/admin-js/`. The same goes for `careers-industry/inc/site-text.json` and `site-text.php`, and for `guide-layout.md` and `guide-layout.php`. `codebasePath` checks every file in the source index for this, so a new file that clashes with an old one changes the old one's address too: move its page.

One more exception, for the overview page: when a folder has a file beside it with the same name, that file's page already sits at the folder's address. `careers-industry-core/inc/events.php` is explained on `codebase/careers-industry-core/inc/events.mdx`, at `/codebase/careers-industry-core/inc/events/`, the address `inc/events/index.mdx` would have. So that folder's overview page is `<folder>/overview.mdx` instead: `codebase/careers-industry-core/inc/events/overview.mdx`, at `/codebase/careers-industry-core/inc/events/overview/`. Every other folder's overview stays `<folder>/index.mdx`.

Examples:

| Source file | Page file | Address |
|---|---|---|
| `VERSION` | `codebase/checking-and-shipping/VERSION.mdx` | `/codebase/checking-and-shipping/version/` |
| `.phpcs.xml.dist` | `codebase/checking-and-shipping/phpcs.xml.mdx` | `/codebase/checking-and-shipping/phpcsxml/` |
| `tests/e2e/playwright.config.js` | `codebase/checking-and-shipping/tests/e2e/playwright.config.mdx` | `/codebase/checking-and-shipping/tests/e2e/playwrightconfig/` |
| `.github/workflows/ci.yml` | `codebase/checking-and-shipping/github/workflows/ci.mdx` | `/codebase/checking-and-shipping/github/workflows/ci/` |
| `careers-industry/templates/index.html` | `codebase/careers-industry/templates/index-html.mdx` | `/codebase/careers-industry/templates/index-html/` |
| `careers-industry/inc/site-text.json` (beside `site-text.php`) | `codebase/careers-industry/inc/site-text-json.mdx` | `/codebase/careers-industry/inc/site-text-json/` |
| `careers-industry-core/inc/events/` (the folder, beside `inc/events.php`) | `codebase/careers-industry-core/inc/events/overview.mdx` | `/codebase/careers-industry-core/inc/events/overview/` |

`<Code>` and `<Walkthrough>` link a file's name to that address once the page exists, so put the page exactly there.

A file over about 800 lines is split into sub-pages, one per section of the file, in a folder named after the file (`…/site/` with `index.mdx` for the file as a whole).

### The page

```mdx
---
title: rules.php
description: The rules of Events: pure functions that clean an Event's facts and work out its address, state and dates.
source: careers-industry-core/inc/events/rules.php
---

import Term from '../../../../../../components/Term.astro';
import Function from '../../../../../../components/Function.astro';
import Summary from '../../../../../../components/Summary.astro';
import Walkthrough from '../../../../../../components/Walkthrough.astro';
import Step from '../../../../../../components/Step.astro';

## What this file is for

In plain words, two to four sentences: the job the file does and who it does it for.

## Where it fits

A small diagram: a `<Flow>` of the journey this file takes part in, or a short list of which files use it and which it uses.

## Before reading this

The lessons it depends on, as links if they exist, in words if not.

## Functions

<Function …>…</Function>   {/* one entry per function, in file order */}
```

- `source` is the file's path from the top of the repository. The coverage check reads it to count the file as covered. A picture or font page uses `covers:` with a list of patterns instead (see coverage.mdx).
- A data file (JSON, YAML settings) gets a walkthrough of its structure, section by section, instead of an entry per value.
- Workflow jobs are units too (`jobs.<id>`), each with its own `<Function>` entry.

### One function's entry

Exactly this markup, in this order, with these labels. The three attributes on `<Function>` must be plain strings, written exactly like this, because the coverage check reads them:

```mdx
<Function file="careers-industry-core/inc/events/rules.php" name="cic_event_slug" hash="835ca16d64">
<Summary>One or two sentences: what the function does, in everyday words.</Summary>

**When it runs.** What makes it run: the hook it is added to, the button, the workflow trigger, or the functions that call it.

**What goes in / what comes out.** Each argument and what it means, and the return value.

<Walkthrough file="careers-industry-core/inc/events/rules.php" name="cic_event_slug">
  <Step lines="1">What the first line does.</Step>
  <Step lines="2-4">What these lines do.</Step>
</Walkthrough>

**If you changed this.** What a visitor or staff member would notice, what else would change with it (stored or cached copies), and which check to run.

**Related.** The functions it calls and the ones that call it, as links (`[cic_event_upkeep_slug](/codebase/careers-industry-core/inc/events/store/#fn-cic_event_upkeep_slug)`) when their pages exist, in backticks when they don't.
</Function>
```

- `name` is the unit's name in the source index: PHP functions by name, methods as `Class::method`, JavaScript names joined by `.` with their enclosing named functions (`A.expoMe`), a repeated name in one scope as `name~2`, Python as `Class.method`, workflow jobs as `jobs.<id>`. Look it up in `src/generated/source-index.json` (run `npm run index` first).
- `hash` comes from the same line of the index. Write it by hand the first time, or write any 10 characters and run `stamp.mjs` (section 8) once you have checked the entry.
- Leave an empty line after `</Summary>` and around each bold-labeled paragraph, or the paragraphs run together.
- Walkthrough steps: in the order the code runs, every line covered once, one idea per step. `lines` count from 1 at the function's first line.
- The entry's link is `#fn-` and the name, with `.` as `-` and `::` as `--` (`#fn-cic_event_slug`). Use it in "Related".
- Every entry also gets a **facts entry**, and any findings get **code notes** (section 10). They are not written in the page: `<Function>` reads them and shows an "At a glance" box and any "Known quirk" under the heading.

The filled-in example is on components.mdx, under "The template, filled in".

## 8. Hashes, stamping and coverage

Run these in `docs/site`:

```sh
npm run index        # rebuild src/generated/source-index.json from the repository
npm run coverage     # list every missing, orphan and stale entry, and every page MDX can't read; the last line gives the percentage
node scripts/stamp.mjs src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx
npm run stamp-notes -- event-slug-check-expects-stand-in-output   # a code note's hash (section 10)
npm run agents       # regenerate the agent reference in docs/agents/ (commit it)
```

- **New file.** The index lists only files git tracks, so `git add` a new file before `npm run index`; until then it has no units, and every `<Function>` for it is an orphan.
- **New entry.** Write it, check every claim (section 5), then run `stamp.mjs` on the page. It sets each `<Function>`'s `hash` to the function's current one and prints `stamped <page>` (or `unchanged <page>` when they already match).
- **Stale entry** (`npm run coverage` says the function changed since the entry was written). Read the function again and compare it with the entry, line by line. Update the prose and the walkthrough steps. Only then run `stamp.mjs`. Never stamp without reading: the hash is your promise that the prose matches the code.
- **Stale Learn walkthrough** (`stale learn/…`, a warning: it doesn't fail the check, so a code change needn't rewrite a lesson). A `<Walkthrough>` on a Learn page carries its own `hash`, because it counts its steps from the function's first line just as an entry does. Fix it when you work on the lesson. Check each step still points at the lines it describes and that the lesson's prose and quizzes still hold, then run `stamp.mjs` on the lesson. A new Learn walkthrough gets its `hash` the same way: `stamp.mjs` adds it.
- **Prose the check can't see.** Overviews, other functions' entries that mention the changed one, tours, lessons, the glossary and the guides in `docs/` hold no hash. After any change, search them for the function's name and for the behaviour you changed, and correct every sentence that now describes the old code.
- **Orphan entry** (its function was renamed or removed). Delete the entry, or point `name` at the new name and check it as a new entry.
- **Missing.** Write the entry.
- **Bad MDX** (`bad-mdx`, which fails the check even when not strict, as it would stop the build). MDX couldn't read the page, usually because prose holds a bare HTML tag, like a quoted "<b>", that MDX takes as an element left open. Put a tag you mean as text in backticks.
- **Facts and notes** have their own warnings (`no-facts`, `stale-note`, `orphan-note`, `orphan-facts`). They never count toward the percentage and never fail the check, even when strict. Section 10 says what to do about each.
- **The agent reference** (`docs/agents/`) is made from the pages, facts and notes only, with no line numbers or hashes, so a code change alone leaves it as it is. After any change to a page, facts or a note, run `npm run agents` and commit the result: `npm run check` and CI run `npm run agents -- --check`, which fails while the committed copy is out of date. To see what a code change made stale, run `npm run index && npm run coverage`.

Only pages under `codebase/` count. Learn and Contributing pages are never counted, so a `<Function>` on a lesson page covers nothing.

## 9. Before you hand a page in

1. Read it as the beginner (section 2) and fix every word they would stumble on.
2. Every claim about the repository: opened and checked (section 5).
3. Every technical word: a `<Term>` at its first use on the page. Every CONTEXT.md word: linked to its Domain words heading at its first use.
4. No link to a page that doesn't exist yet.
5. No "simply", "just", "obviously". `grep -nwiE 'simply|just|obviously' <page>` prints nothing.
6. Every `<Function>` entry has a facts entry, every fact checked against the code, and every finding is a code note (section 10).
7. Run `npm run agents` in `docs/site` and commit `docs/agents/`.
8. Run `npm run check` in `docs/site`. It rebuilds the index, runs coverage, builds the site (which fails on a broken link, an unknown Term, a missing function or a walkthrough step past the end), and runs the unit and browser tests. It must pass.

## 10. Facts and code notes

Each function's entry has two companions kept outside the page, so that a build can check them and the agent reference (`docs/agents/`, read by coding agents) can list them.

### The facts entry

One JSON file per source file, at the source file's path under `src/data/facts/` with `.json` added: the facts of `careers-industry-core/inc/events/rules.php` are in `src/data/facts/careers-industry-core/inc/events/rules.php.json`. The file is an object keyed by function name (the `name` of its `<Function>`). Every field is optional:

```json
{
 "cic_event_slug": {
  "triggers": [{ "kind": "test", "name": "dev/checks.php", "note": "the `event slug` checks" }],
  "calls": ["cic_event_times", "careers-industry-core/inc/events/store.php#cic_event_facts"],
  "reads": [{ "kind": "post-meta", "name": "cic_ev_old_slugs" }],
  "writes": [{ "kind": "option", "name": "cic_ev_site" }],
  "sends": [{ "kind": "email", "name": "Event changed" }],
  "assumes": ["The caller makes the result unique."]
 }
}
```

(An illustration of the shape: `cic_event_slug`'s real entry has only `triggers` and `assumes`.) What goes where:

- **`triggers`**: what makes it run. Each is `{ kind, name, note? }`. The kinds:

  | kind | name |
  |---|---|
  | `hook` | a WordPress action (`init`, `save_post_ci_event`), or the activation hook |
  | `filter` | a WordPress filter (`the_content`) |
  | `rest` | a REST route, method first (`POST /cic/v1/events/(?P<id>\d+)/book`) |
  | `cron` | a WordPress cron event's hook |
  | `admin` | an admin screen, menu page, meta box or `admin_post_` action |
  | `block` | a block's render callback (the block's name) |
  | `shortcode`, `ajax` | the shortcode or `wp_ajax_` action |
  | `page-load` | a page or section being drawn, or a script starting on a page |
  | `file-load` | the file being loaded (top-level code) |
  | `js-event` | a browser event (`click on .ev-book`, `submit`, an observer) |
  | `timer` | `setTimeout` or `setInterval` |
  | `cli` | a command line (`python3 tools/patterns.py`, an npm script, WP-CLI) |
  | `workflow` | a GitHub Actions trigger (`on: pull_request`, `needs: jobs.checks`) |
  | `test` | a test runner: a Playwright spec, `dev/checks.php` |
  | `call` | code that is not a function in the source index calls it directly: the **file**'s path |

- **`calls`**: the functions in this repository it calls, as unit ids (`file#name`), or a bare name for one in the same file. WordPress's and PHP's own functions are not listed. A name the source index doesn't have stops the build.
- **Called by is never written.** The build works it out from every other function's `calls`. A function called by another function is recorded in the caller's `calls`, never as a trigger here, and it shows once the caller has facts.
- **`reads`** and **`writes`**: data, as `{ kind, name, note? }`. Kinds: `table` (a database table), `post` (posts of a post type, by name), `option`, `user-meta`, `post-meta`, `transient`, `file`, `request` (a query or form field, a REST parameter), `cookie`, `session`, `dom` (the page in the browser), `storage` (`localStorage`, `sessionStorage`), `env` (an environment variable or workflow secret), `global`, `other`. Name it exactly as the code does (`cic_ev_old_slugs`).
- **`sends`**: what leaves the function, as `{ kind, name, note? }`. Kinds: `email` (name the email), `http` (an outgoing request), `redirect`, `response` (what a route or action answers), `header`, `output` (printed HTML or text), `event` (a browser event or WordPress action it fires), `log`, `other`.
- **`assumes`**: what it takes as always true and does not check (one sentence each): "The caller has checked the nonce."

Rules:

- Every fact is checked against the code, like prose (section 5). Leave out what you can't confirm.
- An empty entry, `{}`, means "checked, nothing to record". A function with no entry is reported as `no-facts` by the coverage check.
- Notes in `note` and `assumes` may use `` `code` ``, `**bold**` and links.
- The build checks every entry against this list: a misspelled kind or field, or a call to a function that doesn't exist, stops it and names the file, the function and the field. `npm run coverage` reports the same.
- **Orphan facts** (`orphan-facts`): the function was renamed or removed. Move the entry to the new name, or delete it. The build stops until you do.
- Facts carry no hash. When a page entry goes stale, check its facts with it.

### Code notes

A code note records something you found that the reader or the next developer should know, and that the page should not paper over: a possible bug, a security worry, words on the site or a comment that disagree with the code, code that never runs, a slow spot, or a question for the owner. Notes live in one list, `src/data/code-notes.json`:

```json
{
 "id": "event-slug-check-expects-stand-in-output",
 "unit": "careers-industry-core/inc/events/rules.php#cic_event_slug",
 "hash": "835ca16d64",
 "kind": "question",
 "status": "open",
 "summary": "One sentence saying what is wrong or odd.",
 "detail": "Optional Markdown: why, and how you know.",
 "found": "pilot (Events)"
}
```

- `id` is a short slug that never changes. `unit` is the function's id, and `hash` its hash when you wrote the note (from the source index).
- `kind`: `bug`, `security`, `text-mismatch` (words on the site), `comment-mismatch` (a comment in the code), `dead-code`, `performance` or `question`.
- `status`: `open` (not decided), `intended` (the owner says it is meant), or `fixed`. Open and intended notes show on the function's page as **Known quirk**. Fixed ones are kept in the agent reference's `notes.md` as history.
- `found` names the batch or piece of work that found it ("batch 1 (Reviews)").
- **Describe the code as it is.** When the code and what it seems meant to do disagree, the page says what the code does, and the note says what looks wrong. Never write the page to match the intent.
- **Stale note** (`stale-note`, which fails the check like a stale entry): the function changed after the note was written. Read it again: if the note still holds, run `npm run stamp-notes -- <id>`; if the change fixed it, set `status` to `fixed`, then stamp it. Fixing a bug a note describes always marks that note `fixed` in the same change.
- **Orphan note** (`orphan-note`): the function is gone. Point `unit` at its new name and stamp, or, if it went away with the problem, point it at the closest function and mark it `fixed`. The build stops until you do.
