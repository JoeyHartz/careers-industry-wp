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
