# careers-industry/assets/js/interests.js

The small piece of JavaScript the Pathways page, the account page and a Pathway's or Industry's own page share to show and change a student's Career Interests, one tick at a time.

A student's Career Interests are the Pathways and Industries they ticked. Three places in the browser let them tick and untick: the Pathways page, the "My interests" part of their account page, and the "I'm interested" box on a Pathway's or an Industry's own page.

Page: `/codebase/careers-industry/assets/js/interests/` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/interests.mdx`)

Documented: 7. With facts: 7.

## `over`

- Id: `careers-industry/assets/js/interests.js#over`
- Page: `/codebase/careers-industry/assets/js/interests/#fn-over` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/interests.mdx`)

Says whether a student has ticked more than is useful: over 5 Pathways or over 8 Industries.

- Runs when:
  - call `careers-industry/assets/js/account.js`: a `change` listener on the setup questions (`#ac-ci-ask`), as `CI_INTERESTS.over`
  - test `dev/checks.php`: `interests.js: over only above 5 Pathways or 8 Industries`
- Called by:
  - `careers-industry/assets/js/account.js#ciMine`
  - `careers-industry/assets/js/sections/pathways.js#pickLine`
- Reads:
  - global `LIMITS`: 5 Pathways, 8 Industries
- Assumes:
  - The list has both arrays, `pathways` and `industries`.

## `toggle`

- Id: `careers-industry/assets/js/interests.js#toggle`
- Page: `/codebase/careers-industry/assets/js/interests/#fn-toggle` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/interests.mdx`)

Makes a new list with one Pathway or Industry ticked or unticked. The list it is given stays as it was.

- Runs when:
  - call `careers-industry/assets/js/sections/pathways.js`: a `change` listener on `.pw-tick` boxes, to show a tick and to undo one that failed
  - call `careers-industry/assets/js/account.js`: the click on `[data-ac=ci-remove]`, to remove and to put back on failure
  - test `dev/checks.php`: `interests.js: toggle adds once, removes, and leaves the list it was given alone`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - `kind` is `pathways` or `industries`; any other value throws.
  - PURE. The list it is given is copied, never changed.

## `sender`

- Id: `careers-industry/assets/js/interests.js#sender`
- Page: `/codebase/careers-industry/assets/js/interests/#fn-sender` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/interests.mdx`)

Makes a function that sends one tick or untick at a time to the server, in the order they happened, and knows how many are still waiting for an answer.

- Runs when:
  - call `careers-industry/assets/js/sections/pathways.js`: once, when `site.js` runs the Pathways sections file's function (`window.CI_SECS`), with `A.api`
  - call `careers-industry/assets/js/account.js`: once when the file loads, with its own `api`
  - test `dev/checks.php`: the `interests.js:` checks on sending, failing alone and `busy()`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`
- Assumes:
  - `api(path, { method, body })` returns a promise that fails when the server refuses.

## `sender.change`

- Id: `careers-industry/assets/js/interests.js#sender.change`
- Page: `/codebase/careers-industry/assets/js/interests/#fn-sender-change` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/interests.mdx`)

Sends one tick or untick, after every change before it has been answered, and hands back that change's own answer.

- Runs when:
  - call `careers-industry/assets/js/sections/pathways.js`: a `change` listener on `.pw-tick` boxes
  - call `careers-industry/assets/js/account.js`: the click on `[data-ac=ci-remove]` in My interests
- Calls:
  - `careers-industry/assets/js/interests.js#sender.change.done`
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`
- Writes:
  - global `n`: one more change waiting
  - global `chain`: the queue now ends after this change
- Sends:
  - http `POST /ci/v1/me/career-interests`: through the `api` it was given, body `{ kind, id, on }`, after every earlier change is answered
- Assumes:
  - Changes go out one at a time; a failed one does not stop the next.

## `sender.change.done`

- Id: `careers-industry/assets/js/interests.js#sender.change.done`
- Page: `/codebase/careers-industry/assets/js/interests/#fn-sender-change-done` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/interests.mdx`)

Counts one change as answered.

- Called by:
  - `careers-industry/assets/js/interests.js#sender.change`
- Writes:
  - global `n`: one fewer change waiting

## `sender.change.busy`

- Id: `careers-industry/assets/js/interests.js#sender.change.busy`
- Page: `/codebase/careers-industry/assets/js/interests/#fn-sender-change-busy` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/interests.mdx`)

Says how many changes have been sent or queued and are not answered yet.

- Runs when:
  - call `careers-industry/assets/js/sections/pathways.js`: before showing the server's list after an answer
  - call `careers-industry/assets/js/account.js`: before showing the server's list after a Remove
- Called by:
  - `careers-industry/assets/js/site.js#window.CI_SITE.pageTicks`
- Reads:
  - global `n`

## `order`

- Id: `careers-industry/assets/js/interests.js#order`
- Page: `/codebase/careers-industry/assets/js/interests/#fn-order` (`docs/site/src/content/docs/codebase/careers-industry/assets/js/interests.mdx`)

Puts the programs with the student's own major first on the Pathways page.

- Runs when:
  - call `careers-industry/assets/js/sections/pathways.js`: the `pathways.programs` section, for a signed-in student
  - test `dev/checks.php`: `interests.js: the student's own program comes first; Other leaves the order`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Each program's code is at position 5 of its array.
  - PURE. Returns a new array.
