# careers-industry-core/assets/relationships-saved.js

Jobs › Saved and Jobs › New prospects, the Relationships app's saved tab. Saved shows, for each Organization, how many students saved its postings, opening to the postings and then the students, and Export CSV downloads it; New prospects lists the job feed's employers that aren't Organizations, each with Add as prospect.

Students save jobs from the job board on their account. Staff want to know which employers those jobs belong to: an Organization whose postings many students saved is worth a call, and an employer students keep saving that isn't an Organization yet is worth adding. The site works this out on the server (`saved.php`). This file shows it in the browser, on two pages of the Jobs menu that only staff with Manage relationships see. Each page shows one part of the report:

Page: `/codebase/careers-industry-core/assets/relationships-saved-js/` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Documented: 25. With facts: 25.

## `relSjCount`

- Id: `careers-industry-core/assets/relationships-saved.js#relSjCount`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-relSjCount` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Writes Saved's count line: "1 student saved 2 postings.", "3 students saved 7 postings.", or "No saved jobs yet."

- Runs when:
  - test `dev/checks.php`: lifted and run on 1 and 2, 3 and 1, zeros and nothing
- Called by:
  - `careers-industry-core/assets/relationships-saved.js#draw`
  - `careers-industry-core/assets/relationships-saved.js#load`

## `relSjEmpCount`

- Id: `careers-industry-core/assets/relationships-saved.js#relSjEmpCount`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-relSjEmpCount` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Writes New prospects' count line: "2 employers in the job feed aren’t Organizations yet.", "1 employer in the job feed isn’t an Organization yet." or "Every employer in the job feed is an Organization.", and nothing when the job feed couldn't be read.

- Runs when:
  - test `dev/checks.php`: lifted and run on two, one and no employers, and with the feed failed (empty) and stale
- Called by:
  - `careers-industry-core/assets/relationships-saved.js#draw`
  - `careers-industry-core/assets/relationships-saved.js#load`

## `relSjFeedLine`

- Id: `careers-industry-core/assets/relationships-saved.js#relSjFeedLine`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-relSjFeedLine` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Writes the line about the job feed over New prospects: "From the job feed as of \{date\}." when the feed is an old copy, a line saying it couldn't be read, or nothing when it is fine.

- Runs when:
  - test `dev/checks.php`: lifted and run on stale, failed and ok
- Called by:
  - `careers-industry-core/assets/relationships-saved.js#bars`

## `relSjKey`

- Id: `careers-industry-core/assets/relationships-saved.js#relSjKey`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-relSjKey` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

An employer's key on New prospects: its name lowercased, spaces at either end dropped and each run of spaces made one.

- Runs when:
  - test `dev/checks.php`: lifted and run
- Called by:
  - `careers-industry-core/assets/relationships-saved.js#add`
  - `careers-industry-core/assets/relationships-saved.js#empRow`
  - `careers-industry-core/assets/relationships-saved.js#employers`
  - `careers-industry-core/assets/relationships-saved.js#redrawRow`

## `relSjStudent`

- Id: `careers-industry-core/assets/relationships-saved.js#relSjStudent`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-relSjStudent` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Builds a student's line: their name as a link to their account, then their program and class year, whichever are there ("Graphic Design, 2027").

- Runs when:
  - test `dev/checks.php`: lifted and run with a name holding `<b>`
- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-saved.js#relSjPostings`
- Assumes:
  - A student row has no email: the report never sends one.

## `relSjPostings`

- Id: `careers-industry-core/assets/relationships-saved.js#relSjPostings`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-relSjPostings` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Builds a list of postings: each a button, "\{title\} · \{n\} students", with " (no longer in the job feed)" when it isn't in today's feed, that opens the students who saved it, one per line.

- Runs when:
  - test `dev/checks.php`: lifted and run
- Calls:
  - `careers-industry-core/assets/relationships-saved.js#relSjStudent`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#saved~2`
  - `careers-industry-core/assets/relationships-saved.js#orgRow`
- Sends:
  - output `a list of postings`: each a button with `aria-expanded` and `aria-controls`, its students' list `hidden`; every value through relEsc
- Assumes:
  - `id` is unique on the page, so the lists' IDs are.

## `$`

- Id: `careers-industry-core/assets/relationships-saved.js#$`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Finds the first element matching a selector, in the tab or in the element given.

- Called by:
  - `careers-industry-core/assets/relationships-saved.js#bars`
  - `careers-industry-core/assets/relationships-saved.js#draw`
  - `careers-industry-core/assets/relationships-saved.js#exportCsv`
  - `careers-industry-core/assets/relationships-saved.js#load`
  - `careers-industry-core/assets/relationships-saved.js#redrawRow`
  - `careers-industry-core/assets/relationships-saved.js#show`
- Facts: checked, nothing to record.

## `$$`

- Id: `careers-industry-core/assets/relationships-saved.js#$$`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-$$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Finds every element matching a selector, as a list.

- Called by:
  - `careers-industry-core/assets/relationships-saved.js#rowOf`
- Facts: checked, nothing to record.

## `count`

- Id: `careers-industry-core/assets/relationships-saved.js#count`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-count` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Writes a number and a word, the word plural unless the number is 1: "1 student", "2 students".

- Called by:
  - `careers-industry-core/assets/relationships-saved.js#empRow`
  - `careers-industry-core/assets/relationships-saved.js#orgRow`
- Facts: checked, nothing to record.

## `frame`

- Id: `careers-industry-core/assets/relationships-saved.js#frame`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-frame` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Draws the page's frame once: Export CSV (on Saved only), the feed line, the count line and an empty list.

- Called by:
  - `careers-industry-core/assets/relationships-saved.js#show`
- Reads:
  - other `S.seg`: Export CSV only on Saved (`report`)
- Writes:
  - dom `#cic-rel-saved`: Export CSV (on Saved only), the feed line, the count line (`role="status"`) and the list

Known quirks:

- **dead-code, open** (`saved-jobs-csv-hidden-rule-unused`, found IA phase 2 docs (2026-12-15)): `relationships.css` still has `.cic-rel .cic-rel-sj__csv[hidden] { display: none; }`, but nothing hides Export CSV any more: since 15 December 2026 `frame` leaves the button out on New prospects instead.

  The rule made `hidden` win over WordPress's `.button` display while Export CSV was hidden on the old Not yet Organizations segment. The phone rule `.cic-rel-sj__csv { margin-top: 8px; }` still spaced the button under the segments, which are gone too.

  Evidence: careers-industry-core/assets/relationships.css (`.cic-rel-sj__feed[hidden], .cic-rel .cic-rel-sj__csv[hidden]` and, under `max-width: 782px`, `.cic-rel-sj__csv { margin-top: 8px; }`) against careers-industry-core/assets/relationships-saved.js#frame (Export CSV drawn only when `S.seg === 'report'`) and `bars`, which no longer touches `[data-sj-csv]`.

## `orgRow`

- Id: `careers-industry-core/assets/relationships-saved.js#orgRow`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-orgRow` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Builds one Organization's row on Saved: its name, which opens its panel, "\{n\} students · \{m\} postings", and "Postings and students", which opens its postings.

- Calls:
  - `careers-industry-core/assets/relationships-saved.js#count`
  - `careers-industry-core/assets/relationships-saved.js#relSjPostings`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-saved.js#draw`
- Sends:
  - output `one Organization's row`: its name a `data-open="org"` button, which relationships.js opens

## `noneRow`

- Id: `careers-industry-core/assets/relationships-saved.js#noneRow`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-noneRow` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Builds Saved's last row, for saved postings that match no Organization: "Not an Organization yet", the companies' names, and "Add them from New prospects.", a link to Jobs › New prospects.

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-saved.js#draw`
- Sends:
  - output `the report's last row`: a link to `admin.php?page=cic-jobs&tab=prospects` (New prospects)

Known quirks:

- **question, open** (`saved-jobs-prospects-link-no-size-rule`, found IA phase 2 docs (2026-12-15)): The last row's "New prospects" link has no size rule, though the comment over the saved jobs styles says every control in a row is at least 24 px; the old button it replaced matched `.cic-rel-sj__list .cic-rel__link`.

  The link is inside the sentence "Add them from New prospects.", which WCAG 2.2's target-size rule (2.5.8) excepts, so this may be fine as it is; the comment then overstates. Spec 48's phone test measures buttons only (`#cic-rel-saved button`), so it doesn't check the link.

  Evidence: careers-industry-core/assets/relationships-saved.js#noneRow (`<a href="' + relEsc(PROSPECTS) + '">New prospects</a>`, no class) against careers-industry-core/assets/relationships.css (`.cic-rel-sj__list .cic-rel__name, .cic-rel-sj__list .cic-rel__link, … { min-height: 24px; min-width: 24px; }` and the comment "every control in it is at least 24 px").

## `empRow`

- Id: `careers-industry-core/assets/relationships-saved.js#empRow`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-empRow` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Builds one employer's row on New prospects from the tab's state alone: its name, "\{n\} open postings · \{n\} saves" and its domain, its status line with the result of an Add, and "Add as prospect" unless the Add worked, off while its request is out.

- Calls:
  - `careers-industry-core/assets/relationships-saved.js#relSjKey`
  - `careers-industry-core/assets/relationships-saved.js#count`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-saved.js#draw`
  - `careers-industry-core/assets/relationships-saved.js#redrawRow`
- Reads:
  - other `S.said and S.busy`: by the employer's key
- Sends:
  - output `one employer's row`: Add as prospect (off while busy, gone after a good Add) with the name in screen-reader text, and the status line with `tabindex="-1"`, the result and Open

## `employers`

- Id: `careers-industry-core/assets/relationships-saved.js#employers`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-employers` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

The employers New prospects draws: the report's, with each employer added as a Prospect in this visit put back where it was, since it has left the report.

- Calls:
  - `careers-industry-core/assets/relationships-saved.js#relSjKey`
- Called by:
  - `careers-industry-core/assets/relationships-saved.js#draw`
- Reads:
  - other `S.said`: the Adds that worked, with the employer and its place

## `rowOf`

- Id: `careers-industry-core/assets/relationships-saved.js#rowOf`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-rowOf` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Finds the row of the employer with a key, when it is on screen.

- Calls:
  - `careers-industry-core/assets/relationships-saved.js#$$`
- Called by:
  - `careers-industry-core/assets/relationships-saved.js#redrawRow`

## `redrawRow`

- Id: `careers-industry-core/assets/relationships-saved.js#redrawRow`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-redrawRow` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Draws one employer's row again from the state, when it is on screen, and with `focus` moves the focus to its status line.

- Calls:
  - `careers-industry-core/assets/relationships-saved.js#rowOf`
  - `careers-industry-core/assets/relationships-saved.js#relSjKey`
  - `careers-industry-core/assets/relationships-saved.js#empRow`
  - `careers-industry-core/assets/relationships-saved.js#$`
- Called by:
  - `careers-industry-core/assets/relationships-saved.js#add`
- Writes:
  - dom `the employer's row, and the focus on its status line`

## `more`

- Id: `careers-industry-core/assets/relationships-saved.js#more`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-more` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Builds "Show \{n\} more" under a list that has more rows than show: 25, or however many are left.

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-saved.js#draw`

## `bars`

- Id: `careers-industry-core/assets/relationships-saved.js#bars`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-bars` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Sets the feed line over the list: its words on New prospects once the report has loaded, none on Saved, and hidden while it is empty.

- Calls:
  - `careers-industry-core/assets/relationships-saved.js#relSjFeedLine`
  - `careers-industry-core/assets/relationships-saved.js#$`
- Called by:
  - `careers-industry-core/assets/relationships-saved.js#draw`
  - `careers-industry-core/assets/relationships-saved.js#load`
  - `careers-industry-core/assets/relationships-saved.js#show`
- Reads:
  - other `S.data and S.seg`
- Writes:
  - dom `.cic-rel-sj__feed`: its text on New prospects, hidden while empty

## `draw`

- Id: `careers-industry-core/assets/relationships-saved.js#draw`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-draw` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Draws the page's part from the report: its count line, its first rows, and "Show \{n\} more" when there are more.

- Runs when:
  - js-event `click on Show … more ([data-sj-more])`
- Calls:
  - `careers-industry-core/assets/relationships-saved.js#bars`
  - `careers-industry-core/assets/relationships-saved.js#employers`
  - `careers-industry-core/assets/relationships-saved.js#empRow`
  - `careers-industry-core/assets/relationships-saved.js#orgRow`
  - `careers-industry-core/assets/relationships-saved.js#noneRow`
  - `careers-industry-core/assets/relationships-saved.js#more`
  - `careers-industry-core/assets/relationships-saved.js#relSjCount`
  - `careers-industry-core/assets/relationships-saved.js#relSjEmpCount`
  - `careers-industry-core/assets/relationships-saved.js#$`
- Called by:
  - `careers-industry-core/assets/relationships-saved.js#load`
- Writes:
  - dom `#cic-rel-sj-count text and #cic-rel-sj-list`
  - other `S.emp`: the employers as drawn, where add finds one by its key

## `load`

- Id: `careers-industry-core/assets/relationships-saved.js#load`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-load` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Fetches the report and draws the page's part, or, after an Add, sets only the counts and keeps the rows on screen.

- Calls:
  - `careers-industry-core/assets/relationships.js#R.api`
  - `careers-industry-core/assets/relationships-saved.js#draw`
  - `careers-industry-core/assets/relationships-saved.js#bars`
  - `careers-industry-core/assets/relationships-saved.js#relSjCount`
  - `careers-industry-core/assets/relationships-saved.js#relSjEmpCount`
  - `careers-industry-core/assets/relationships.js#relEsc`
  - `careers-industry-core/assets/relationships-saved.js#$`
- Called by:
  - `careers-industry-core/assets/relationships-saved.js#add`
  - `careers-industry-core/assets/relationships-saved.js#show`
- Writes:
  - other `S.data`
- Sends:
  - http `GET /wp-json/ci/v1/rel/saved`

## `show`

- Id: `careers-industry-core/assets/relationships-saved.js#show`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-show` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Shows the page's part: draws its frame the first time, then shows "Loading…" and loads the report again.

- Runs when:
  - call `careers-industry-core/assets/relationships.js`: showTab, as cicRel.saved.show, as a page opened on this tab starts
  - file-load `careers-industry-core/assets/relationships-saved.js`: when the page opened on the tab
- Calls:
  - `careers-industry-core/assets/relationships-saved.js#frame`
  - `careers-industry-core/assets/relationships-saved.js#bars`
  - `careers-industry-core/assets/relationships-saved.js#load`
  - `careers-industry-core/assets/relationships.js#relEsc`
  - `careers-industry-core/assets/relationships-saved.js#$`
- Called by:
  - `careers-industry-core/assets/relationships.js#showTab`

## `toggle`

- Id: `careers-industry-core/assets/relationships-saved.js#toggle`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-toggle` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Opens or closes what an opener controls: an Organization's postings, or a posting's students, in the tab or in the side panel.

- Runs when:
  - js-event `click on [data-sj-toggle] anywhere in #cic-rel`: the tab's openers and the panel's Saved jobs fold
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `the button's aria-expanded and its box's hidden`

## `exportCsv`

- Id: `careers-industry-core/assets/relationships-saved.js#exportCsv`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-exportCsv` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Downloads the report as a CSV file, `saved-jobs-\{date\}.csv`. Export CSV is off while the request is out.

- Runs when:
  - js-event `click on Export CSV ([data-sj-csv])`
- Calls:
  - `careers-industry-core/assets/relationships.js#R.api`
  - `careers-industry-core/assets/relationships-saved.js#download`
  - `careers-industry-core/assets/relationships-saved.js#$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci/v1/rel/saved/export`: logged by the site as saved_export

## `download`

- Id: `careers-industry-core/assets/relationships-saved.js#download`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-download` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Saves text as a file, through a link to it made in the browser, as the Import and export tab does.

- Called by:
  - `careers-industry-core/assets/relationships-saved.js#exportCsv`
- Sends:
  - other `a file download`: through a link to a Blob, text/csv

## `add`

- Id: `careers-industry-core/assets/relationships-saved.js#add`
- Page: `/codebase/careers-industry-core/assets/relationships-saved-js/#fn-add` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-saved-js.mdx`)

Adds an employer from the job feed as a Prospect, keeps the answer in the tab's state by the employer's key, and draws its row again from it: "Added \{name\} as a Prospect." with an Open button and the focus, or why it was refused.

- Runs when:
  - js-event `click on Add as prospect ([data-sj-add])`
- Calls:
  - `careers-industry-core/assets/relationships-saved.js#relSjKey`
  - `careers-industry-core/assets/relationships.js#R.api`
  - `careers-industry-core/assets/relationships-saved.js#redrawRow`
  - `careers-industry-core/assets/relationships-saved.js#load`
  - `careers-industry-core/assets/relationships.js#R.refresh`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `S.emp`: the employer by its key
- Writes:
  - other `S.busy and S.said`: by the employer's key
  - dom `the button off and the row busy while the request is out`
- Sends:
  - http `POST /wp-json/ci/v1/rel/saved/prospect`: { name }; the button is off while it is out
