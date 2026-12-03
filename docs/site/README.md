# Learn site

A private documentation site that teaches beginners to code using this repository (the Careers & Industry WordPress theme and plugin). It is built with [Astro](https://astro.build) and [Starlight](https://starlight.astro.build). Readers can run a live copy of the site in their browser with WordPress Playground.

## Run it on your computer

You need Node 24 or newer, PHP 8, Python 3 and `zip`.

```
cd docs/site
npm ci
npm run dev       # opens the site at http://localhost:4321
npm run check     # index, coverage, build, unit tests, browser tests
```

`npm run check` is what CI runs on every pull request. The first time you run the browser tests on your own computer, Playwright needs a Chromium browser installed.

## Where things live

| Path | What it is |
|---|---|
| `src/content/docs/` | The pages: `learn/` (lessons), `codebase/` (tours of the code), `glossary/`, `domain-words/` (made from the repository's `CONTEXT.md` at build time), `contributing/`. |
| `src/components/` | The page pieces (`<Term>`, `<Function>`, walkthroughs, the Playground). |
| `src/data/` | The glossary and other data the pages use. |
| `scripts/` | Build helpers: the code index, the coverage check, `stamp.mjs`, the Playground zips. |
| `playground/` | What the live Playground starts with. |
| `tests/` | Unit tests (`unit/`) and browser tests (`e2e/`). |
| `coverage.config.json` | Whether coverage problems are warnings (`strict: false`) or errors. |

## More

- [DEPLOY.md](DEPLOY.md): putting the site online and limiting who can see it (for the repository owner).
- [WRITING.md](WRITING.md): how to write and update pages.
- [../developing.md](../developing.md): the rest of the developer notes.
