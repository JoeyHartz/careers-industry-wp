# careers-industry/assets/js/sections/pathways.js

The Pathways page's sections, drawn in the browser, and the tick boxes a student uses to save their Career Interests.

The Pathways page shows where a Graphic Design or Industrial Design degree can lead. This file holds its five sections, drawn in the browser by the theme's JavaScript: the page heading, how job titles grow, the two programs with their Pathways, Role Titles and Industries, the strip of names, and three buttons.

Page: `/codebase/careers-industry/assets/js/sections/pathways/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/pathways.mdx`)

Documented: 6. With facts: 6.

## `mine`

- Id: `careers-industry/assets/js/sections/pathways.js#mine`
- Page: `/codebase/careers-industry/assets/js/sections/pathways/#fn-mine` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/pathways.mdx`)

Finds the signed-in student's Career Interests, and the first time it finds them, makes this page's own copy, `LIST`.

- Runs when:
  - page-load `the pathways.programs section`: once each time it is drawn, first thing
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `CI_SITE.CI.editor`: through `A.CI`; in the block editor there are no ticks
  - global `window.CI_INTERESTS`: kept as `I` when the file loads; missing when `interests.js` is not loaded
  - global `CI_SITE.ME.careerInterests`: a student's ticks and major, set by the plugin only for someone who may change Career Interests; `null` for anyone else
- Writes:
  - other `LIST`: the file's own copy of the ticks, made from the account the first time only
- Assumes:
  - `careerInterests` holds `pathways` and `industries` as lists of IDs, and `major`.

## `pickEntry`

- Id: `careers-industry/assets/js/sections/pathways.js#pickEntry`
- Page: `/codebase/careers-industry/assets/js/sections/pathways/#fn-pickEntry` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/pathways.mdx`)

Looks up a Pathway or Industry by its name in the site's list of what can be ticked, and hands back its entry: its ID, name, majors and page address.

- Runs when:
  - page-load `the pathways.programs section`: through `pickName` and `pickBox`, once for each Pathway and Industry name drawn
- Called by:
  - `careers-industry/assets/js/sections/pathways.js#pickBox`
  - `careers-industry/assets/js/sections/pathways.js#pickName`
- Reads:
  - global `CI_SITE.SITE.pathwayPick`: through `A.SITE`; `{ pathways, industries }` from `cic_ci_options`, each `{ id, name, majors, url }`
- Assumes:
  - A Pathway is matched by its name and the program's major; an Industry by its name alone.

## `pickName`

- Id: `careers-industry/assets/js/sections/pathways.js#pickName`
- Page: `/codebase/careers-industry/assets/js/sections/pathways/#fn-pickName` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/pathways.mdx`)

Writes a Pathway's or Industry's name: as a link to its own page when it has one, or as plain text.

- Runs when:
  - page-load `the pathways.programs section`: for every Pathway and Industry name when the viewer is not a student with ticks, and inside `pickBox` for a name that has a page
- Calls:
  - `careers-industry/assets/js/sections/pathways.js#pickEntry`
  - `careers-industry/assets/js/site.js#window.CI_SITE.attr`
  - `careers-industry/assets/js/site.js#window.CI_SITE.safeUrl`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
- Called by:
  - `careers-industry/assets/js/sections/pathways.js#pickBox`
- Sends:
  - output `a.pw-name`: returned HTML: a link to the name's own page when it Has a page, or the name as escaped text

## `pickBox`

- Id: `careers-industry/assets/js/sections/pathways.js#pickBox`
- Page: `/codebase/careers-industry/assets/js/sections/pathways/#fn-pickBox` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/pathways.mdx`)

Writes a student's tick box for a Pathway or Industry, ticked when it is already in their Career Interests, with its name beside it or inside its label.

- Runs when:
  - page-load `the pathways.programs section`: for every Pathway and Industry name, when `mine` found a student's ticks
  - test `tests/e2e/specs/38-career-interests.spec.js`: a student ticks Pathways and Industries and they are saved; faculty, partners, alumni and staff see no ticks
- Calls:
  - `careers-industry/assets/js/sections/pathways.js#pickEntry`
  - `careers-industry/assets/js/sections/pathways.js#pickName`
  - `careers-industry/assets/js/site.js#window.CI_SITE.esc`
  - `careers-industry/assets/js/site.js#window.CI_SITE.attr`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `LIST`: whether this box starts ticked
- Sends:
  - output `input.pw-tick`: returned HTML: a tick box with `data-kind` and `data-id`, beside the linked name or wrapped round the name; the bare name when the site's list does not have it
- Assumes:
  - `LIST` is set: only called after `mine` found a student's ticks.

## `pickLine`

- Id: `careers-industry/assets/js/sections/pathways.js#pickLine`
- Page: `/codebase/careers-industry/assets/js/sections/pathways/#fn-pickLine` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/pathways.mdx`)

Writes the line above the programs that tells a student what they have ticked, like "2 Pathways and 1 Industry ticked."

- Runs when:
  - page-load `the pathways.programs section`: for a student, the line `#pw-pick` above the programs
  - test `tests/e2e/specs/38-career-interests.spec.js`: checks the line before and after ticking, and the note past five Pathways
- Calls:
  - `careers-industry/assets/js/site.js#window.CI_SITE.T`
  - `careers-industry/assets/js/interests.js#over`
- Called by:
  - `careers-industry/assets/js/sections/pathways.js#pickSync`
- Reads:
  - other `LIST`
  - global `window.CI_INTERESTS.NOTE`: through `I`; added when more are ticked than is useful
- Assumes:
  - `LIST` and `I` are set: only called for a student with ticks.

Known quirks:

- **bug, open** (`pathways-pick-line-escaped-twice`, found batch 6 (theme JavaScript)): `pickLine` hands back `T` wording that is already HTML-ready (staff's `<` and `>` turned into `&lt;` and `&gt;`), but both callers treat it as plain text. A changed prompt containing `<` or `>` would show the entity text literally.

  Low stakes: only staff wording with angle brackets is affected, and the default has none. To fix it, don't escape the T branch a second time, or use a plain-text accessor.

  Evidence: pathways.js:52 returns `T('Pathways|Interests › Nothing ticked yet', …)`. site.js:87 `T` applies `plain()` (site.js:80: `v.replace(/</g, '&lt;').replace(/>/g, '&gt;')`) to staff's version, because the default has no tags. pathways.js:86 then writes `esc(pickLine())`, which escapes the `&` again and gives `&amp;lt;`. pathways.js:57 sets `el.textContent = pickLine()`.

## `pickSync`

- Id: `careers-industry/assets/js/sections/pathways.js#pickSync`
- Page: `/codebase/careers-industry/assets/js/sections/pathways/#fn-pickSync` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/sections/pathways.mdx`)

Makes every tick box on the page, and the line above the programs, match `LIST`.

- Runs when:
  - js-event `change on .pw-tick`: this file's document `change` listener: after the tick is made, again when the server's list arrives, and when a save fails and is undone
  - test `tests/e2e/specs/38-career-interests.spec.js`: a Pathway under both majors is one tick; a save that fails puts the box back
- Calls:
  - `careers-industry/assets/js/sections/pathways.js#pickLine`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `LIST`
  - dom `.pw-tick`: every tick box on the page, by its `data-kind` and `data-id`
- Writes:
  - dom `.pw-tick`: each box's `checked`
  - dom `#pw-pick`: its text, when it is on the page
