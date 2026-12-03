# Learn the code: a docs site for the theme, plugin, tests and tooling

Settled in conversation on 2026-12-03. Terms of the site itself: [`CONTEXT.md`](../../../CONTEXT.md).

## Who it is for

1. A reader with **no knowledge of programming or WordPress** who wants to **learn to code**, using this repository as the course material.
2. They finish able to read any file here, say what each function does and when it runs, and predict what a change would do.

## What it is

3. A separate **website** built from `docs/site/`, with its own `package.json`. The existing `docs/*.md`, `docs/adr/`, `docs/superpowers/` and `docs/ideas/` stay where they are and are not part of it.
4. Two halves, linked to each other:
   - **Learn**: ordered lessons in parts. 0 Foundations · 1 HTML & CSS · 2 JavaScript · 3 PHP basics · 4 WordPress · 5 How this site's features work (one guided tour each: Events, Expo, Reviews, Accounts, Advising, Privacy, Partners) · 6 Checking & shipping. Each lesson teaches through real code from the repository and ends with a "predict what happens" quiz.
   - **Codebase**: the reference. **Every file and every function** in `careers-industry/` (theme), `careers-industry-core/` (plugin), and, in their own section **Checking & shipping**, `tests/`, `tools/`, `dev/`, `.github/workflows/` and the root config files, all at the same depth.
5. **Start here** (a primer: how to use the site) and a **Glossary** of technical terms with short and long definitions. Domain words (Event, Partner Organization…) link to `CONTEXT.md`'s meaning and are not redefined.
6. **Reference page template.** One page per file; a file over about 800 lines is split into sub-pages by section. A file page has: what the file is for, in plain words; where it fits (a small diagram); "before reading this" (lessons it depends on). Then, for each function: a one-sentence summary; **when it runs** (what triggers it); what goes in and what comes out; a step-by-step annotated walkthrough of the real code; "what would happen if you changed this"; related functions. Data files (JSON) get a walkthrough of their structure instead of per-entry prose.

## Interactivity

7. Annotated code walkthroughs everywhere: the real code beside the explanation; choosing a step highlights its lines.
8. Live sandboxes (edit HTML, CSS or JavaScript, see the result at once) in HTML, CSS and JavaScript lessons.
9. Step-through flow diagrams for the main journeys (a visitor loads a page, a form is sent).
10. WordPress Playground: the real theme and plugin running in the reader's browser, for "try it yourself".
11. Quizzes at the end of Learn lessons.

## Staying true to the code

12. Code shown on the site is **read from the repository when the site is built**, never pasted.
13. A **coverage check** lists every file and function with no doc entry, every doc entry whose code no longer exists, and every entry whose code changed since it was written. It **warns** until coverage reaches 100%, then **fails** CI.

## Look and voice

14. Starlight's layout with the site's colours (`careers-industry/assets/css/tokens.css`) and fonts (Fraunces, Inter Tight), light and dark.
15. Friendly, second person ("you"), US English. Every technical term is defined at first use and carries a glossary tooltip. Short sections, one idea each, everyday analogies.

## Hosting

16. Astro **Starlight**, deployed to **Cloudflare Pages** by GitHub Actions on merge to `main`; pull requests get private preview deploys.
17. Private behind **Cloudflare Access** (one-time PIN by email): `@illinois.edu` addresses and the owner's own address. The Playground's theme and plugin zips are served behind the same login.

## How it is made

18. **Pilot** by hand: the site frame, deploy and Access instructions, excerpt-from-source, the coverage check, the glossary, all of Foundations, and **Events** end to end (its tour and the reference pages for `careers-industry-core/inc/events.php`, `careers-industry-core/inc/events/`, `careers-industry/inc/event-page.php`, `careers-industry/assets/js/sections/events.js` and `event-pages.js`).
19. The owner reviews the pilot; template and voice are adjusted.
20. The rest is produced in batches by a multi-agent workflow (one agent drafts each page, a second checks every claim against the code), with the owner's go-ahead before each batch.

## Useful to agents (added after the pilot)

Settled in conversation on 2026-12-03, after the pilot and batch 1 (Reviews).

21. The agents meant are **coding agents working in this repository**. As a cheap extra, the site also serves `llms.txt` and plain Markdown copies for agents that get past Access.
22. Every `<Function>` entry has a **facts block** that the build validates. It records:
    - what triggers the function (hooks, filters, REST routes, cron, admin actions, page loads, JS events, direct callers);
    - what it calls;
    - what it reads and writes (database tables, options, user and post meta, transients, files, request data, the DOM);
    - what it sends (emails, HTTP requests, redirects, responses);
    - what it assumes is always true.

    "Called by" is worked out from everyone's "calls" and is never written by hand. Readers see the block as a short "At a glance" box. A fact that names a function that doesn't exist fails the build.
23. An **agent reference** is generated from the pages and the facts: one compact Markdown file per documented source file (summaries, facts and notes, with none of the teaching prose), plus indexes of callers, hooks, tables and options. It is committed under `docs/agents/`, and CI fails if it is out of date. A root `AGENTS.md`, which a `CLAUDE.md` imports, points agents to it, to `CONTEXT.md` and to `docs/developing.md`, and says that coverage is still partial.
24. **Code notes.** Possible bugs, comments or text that disagree with the code, dead code and similar findings live in one list, `src/data/code-notes.json`. Each note is tied to a function and the hash of its code at the time, and has a status: open, intended or fixed. It shows as "Known quirk" on the function's page and is included in the agent reference. Coverage reports a note whose function has changed or no longer exists.
25. Order: the infrastructure first, then the facts and notes are backfilled for Events and Reviews, then Expo. Every later batch writes facts and notes as it goes, and its checker verifies them.
26. Feature tours (Learn part 5) may run to about 2,500 words. Other lessons keep 800–1,500.
