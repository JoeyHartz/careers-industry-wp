# careers-industry-core/assets/relationships-knowledge.js

The Knowledge menu, drawn as a tab of the Relationships app. It lists the School's knowledge pages with a search and a segment for each kind, shows one page in place of the list, and adds, changes and deletes pages, each with its text in light formatting and its links to Events, Expos and Organizations.

A Knowledge page is a page of the School's know-how that staff write for each other: a How-to, a Policy or an Event wrap-up, linked to any number of Events, Expos and Organizations. The site keeps them and their rules on the server (`knowledge.php`). This file is where staff read and write them in the browser: Knowledge, a menu of its own in the admin (`admin.php?page=cic-knowledge`) that only staff with Manage relationships see. The Relationships app draws it as its `knowledge` tab.

Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Documented: 52. With facts: 52.

## `relKpFormat`

- Id: `careers-industry-core/assets/relationships-knowledge.js#relKpFormat`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-relKpFormat` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Turns a page's text into its HTML with the light formatting: paragraphs split on blank lines, `## ` headings, `- ` lists and web addresses as links, every piece of the text escaped.

- Runs when:
  - test `dev/checks.php`: lifted and run on headings, lists, links, <b>, javascript: and blank lines
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#relKpFormat.inline`
  - `careers-industry-core/assets/relationships-knowledge.js#relKpFormat.flush`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#openPage`
- Sends:
  - output `a page's text as HTML`: p with br, h3, ul and links that open apart; every piece of the text through relEsc
- Assumes:
  - Only http:// and https:// addresses become links.

Known quirks:

- **bug, open** (`knowledge-text-empty-heading-or-item`, found relationships phase 10, Task 4): A line of just "## " or "- " in a knowledge page's text draws an empty heading or list item.

  `relKpFormat()` tests a line with `/^## /` and `/^- /` and cuts the marker, so a line of only the marker and nothing after it gives an empty `<h3></h3>` or `<li></li>`. Nothing unsafe: it is only a gap in the reading view, and a screen reader may announce an empty heading.

  Evidence: careers-industry-core/assets/relationships-knowledge.js, `relKpFormat` (the `/^## /` and `/^- /` tests).

## `relKpFormat.inline`

- Id: `careers-industry-core/assets/relationships-knowledge.js#relKpFormat.inline`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-relKpFormat-inline` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Escapes one line of a page's text and makes each `http://` or `https://` address in it a link that opens in a new tab.

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#relKpFormat`
  - `careers-industry-core/assets/relationships-knowledge.js#relKpFormat.flush`
- Assumes:
  - Addresses are found in the raw line and each piece escaped after, so nothing is escaped twice.

## `relKpFormat.flush`

- Id: `careers-industry-core/assets/relationships-knowledge.js#relKpFormat.flush`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-relKpFormat-flush` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Writes out the paragraph and the list being collected in a block, then starts both again.

- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#relKpFormat.inline`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#relKpFormat`

## `relKpLinkLine`

- Id: `careers-industry-core/assets/relationships-knowledge.js#relKpLinkLine`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-relKpLinkLine` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Writes what a page is linked to as one line of text: its Events, then Expos, then Organizations, a deleted one as "a deleted Event", "a deleted Expo" or "a deleted Organization".

- Runs when:
  - test `dev/checks.php`: lifted and run
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#relKpLinkLine.list`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#relKpMatch`
  - `careers-industry-core/assets/relationships-knowledge.js#row`
- Assumes:
  - It hands back text; the caller escapes it.

## `relKpLinkLine.list`

- Id: `careers-industry-core/assets/relationships-knowledge.js#relKpLinkLine.list`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-relKpLinkLine-list` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Reads one of a page's lists of links, or an empty list when it isn't one.

- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#relKpLinkLine`
- Facts: checked, nothing to record.

## `relKpUpdated`

- Id: `careers-industry-core/assets/relationships-knowledge.js#relKpUpdated`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-relKpUpdated` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Writes a page's updated line: "Updated May 2, 2026 by Dana Lee".

- Runs when:
  - test `dev/checks.php`: lifted and run
- Calls:
  - `careers-industry-core/assets/relationships.js#relDate`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#openPage`
  - `careers-industry-core/assets/relationships-knowledge.js#row`

## `relKpCount`

- Id: `careers-industry-core/assets/relationships-knowledge.js#relKpCount`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-relKpCount` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Writes the list's count line: "1 knowledge page." or "12 knowledge pages."; with a search, "1 page matches “atrium”." or "3 pages match “atrium”.".

- Runs when:
  - test `dev/checks.php`: lifted and run with and without a search
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#drawList`

## `relKpMatch`

- Id: `careers-industry-core/assets/relationships-knowledge.js#relKpMatch`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-relKpMatch` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Says whether a page matches the search: every word is somewhere in its title, its text or what it is linked to, capitals aside.

- Runs when:
  - test `dev/checks.php`: lifted and run
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#relKpLinkLine`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#found`

## `$`

- Id: `careers-industry-core/assets/relationships-knowledge.js#$`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Finds the first element matching a selector, in the tab or in the element given.

- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#back`
  - `careers-industry-core/assets/relationships-knowledge.js#bars`
  - `careers-industry-core/assets/relationships-knowledge.js#cancel`
  - `careers-industry-core/assets/relationships-knowledge.js#drawList`
  - `careers-industry-core/assets/relationships-knowledge.js#load`
  - `careers-industry-core/assets/relationships-knowledge.js#openForm`
  - `careers-industry-core/assets/relationships-knowledge.js#openPage`
  - `careers-industry-core/assets/relationships-knowledge.js#pick`
  - `careers-industry-core/assets/relationships-knowledge.js#redrawPicker`
  - `careers-industry-core/assets/relationships-knowledge.js#remove`
  - `careers-industry-core/assets/relationships-knowledge.js#remove.gone`
  - `careers-industry-core/assets/relationships-knowledge.js#say`
  - `careers-industry-core/assets/relationships-knowledge.js#show`
  - `careers-industry-core/assets/relationships-knowledge.js#showList`
  - `careers-industry-core/assets/relationships-knowledge.js#values`
- Facts: checked, nothing to record.

## `$$`

- Id: `careers-industry-core/assets/relationships-knowledge.js#$$`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-$$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Finds every element matching a selector, as a list.

- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#bars`
  - `careers-industry-core/assets/relationships-knowledge.js#more~2`
  - `careers-industry-core/assets/relationships-knowledge.js#save`
- Facts: checked, nothing to record.

## `words`

- Id: `careers-industry-core/assets/relationships-knowledge.js#words`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-words` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

The search's words, lowercased, without empty ones.

- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#found`
- Reads:
  - other `S.q`

## `pageOf`

- Id: `careers-industry-core/assets/relationships-knowledge.js#pageOf`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-pageOf` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Finds a loaded page by its ID.

- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#cancel`
  - `careers-industry-core/assets/relationships-knowledge.js#edit`
  - `careers-industry-core/assets/relationships-knowledge.js#openPage`
  - `careers-industry-core/assets/relationships-knowledge.js#remove`
- Reads:
  - other `S.pages`

## `address`

- Id: `careers-industry-core/assets/relationships-knowledge.js#address`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-address` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Keeps the address in step with what shows: `#kn-{id}` while a page is open, nothing after `#` otherwise; with `drop`, it also takes out the `&kp_event`, `&kp_expo` and `&kp_org` the page was loaded with, leaving the Tasks tab's `&event` and `&expo`.

- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#openPage`
  - `careers-industry-core/assets/relationships-knowledge.js#route`
  - `careers-industry-core/assets/relationships-knowledge.js#showList`
- Writes:
  - other `the address`: #kn-{id} or no hash, through history.replaceState; with drop, &kp_event, &kp_expo and &kp_org taken out (the Tasks tab's &event and &expo stay)

## `say`

- Id: `careers-industry-core/assets/relationships-knowledge.js#say`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-say` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Writes the status line over a page or the form: "Saving…", "Saved.", "Deleting…" or why it didn't work.

- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#$`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#open`
  - `careers-industry-core/assets/relationships-knowledge.js#openForm`
  - `careers-industry-core/assets/relationships-knowledge.js#remove`
  - `careers-industry-core/assets/relationships-knowledge.js#remove.gone`
  - `careers-industry-core/assets/relationships-knowledge.js#save`
- Writes:
  - dom `#cic-rel-kp-status`: role="status"

## `segs`

- Id: `careers-industry-core/assets/relationships-knowledge.js#segs`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-segs` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Builds the segment buttons: All, then each kind, each with an empty place for its count.

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#frame`

Known quirks:

- **bug, open** (`knowledge-segment-count-contrast`, found relationships phase 10, Task 4): The count in each segment button ("How-to 3") is drawn with `.cic-rel__n` at reduced opacity, which gives about 3.8:1 under the test admin colour scheme, below the 4.5:1 WCAG 2.2 AA asks for text.

  The same class is used for counts elsewhere in the Relationships app. The ratio depends on the admin colour scheme in use; 3.8:1 is what the end-to-end site's scheme gives.

  Evidence: careers-industry-core/assets/relationships.css (`.cic-rel__n`); careers-industry-core/assets/relationships-knowledge.js, `segs`.

## `frame`

- Id: `careers-industry-core/assets/relationships-knowledge.js#frame`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-frame` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Draws the tab's frame: the list's view (search, segments and Add a page, the count line and the list) and the view of one page or the form (All knowledge pages, the status line and the place for the page or form).

- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#segs`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#show`
- Writes:
  - dom `#cic-rel-knowledge`: the list's view (search, segments, Add a page, the count line role="status", the list) and the page's view (All knowledge pages, the status line role="status", #cic-rel-kp-main)

## `found`

- Id: `careers-industry-core/assets/relationships-knowledge.js#found`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-found` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

The loaded pages the search matches, in the route's order (updated last first).

- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#words`
  - `careers-industry-core/assets/relationships-knowledge.js#relKpMatch`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#bars`
  - `careers-industry-core/assets/relationships-knowledge.js#drawList`
  - `careers-industry-core/assets/relationships-knowledge.js#showList`

## `row`

- Id: `careers-industry-core/assets/relationships-knowledge.js#row`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-row` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Builds one page's row: its title (a button that opens it), its kind, its link line and, on the right, its updated line; the row last opened is marked.

- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#relKpLinkLine`
  - `careers-industry-core/assets/relationships-knowledge.js#relKpUpdated`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#drawList`
- Reads:
  - other `S.last`: the row last opened is marked is-current and aria-current

## `more`

- Id: `careers-industry-core/assets/relationships-knowledge.js#more`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-more` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Builds "Show \{n\} more" under a list with rows left to show, at most 25.

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#drawList`

## `bars`

- Id: `careers-industry-core/assets/relationships-knowledge.js#bars`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-bars` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Sets the segments: which one is pressed, and each one's count over the pages the search matches.

- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#found`
  - `careers-industry-core/assets/relationships-knowledge.js#$`
  - `careers-industry-core/assets/relationships-knowledge.js#$$`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#drawList`
  - `careers-industry-core/assets/relationships-knowledge.js#show`
- Writes:
  - dom `[data-kp-seg]`: aria-pressed and each segment's count

## `drawList`

- Id: `careers-industry-core/assets/relationships-knowledge.js#drawList`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-drawList` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Draws the count line and the list: the chosen segment's pages that the search matches, the first 25 (or more), with "Show \{n\} more".

- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#bars`
  - `careers-industry-core/assets/relationships-knowledge.js#found`
  - `careers-industry-core/assets/relationships-knowledge.js#row`
  - `careers-industry-core/assets/relationships-knowledge.js#more`
  - `careers-industry-core/assets/relationships-knowledge.js#relKpCount`
  - `careers-industry-core/assets/relationships-knowledge.js#$`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#load`
  - `careers-industry-core/assets/relationships-knowledge.js#more~2`
  - `careers-industry-core/assets/relationships-knowledge.js#showList`
- Writes:
  - dom `#cic-rel-kp-count and #cic-rel-kp-list`

Known quirks:

- **question, open** (`knowledge-search-lost-on-reload`, found relationships phase 10, Task 4): The Knowledge screen keeps the search and the segment only in memory, so a reload (or leaving the tab and coming back) starts again with All and no search.

  The search words, the segment and how many rows show are in the script's state, not in the address or the browser's storage. Only an open page (`#kn-{id}`) survives a reload. Decide whether the search should be kept the way the tab's other state is, or left as is.

  Evidence: careers-industry-core/assets/relationships-knowledge.js, `drawList`, `show` and `address` (the address carries only `#kn-{id}`).

## `view`

- Id: `careers-industry-core/assets/relationships-knowledge.js#view`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-view` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Shows the list's view, or the view of a page or the form, and hides the other.

- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#openForm`
  - `careers-industry-core/assets/relationships-knowledge.js#openPage`
  - `careers-industry-core/assets/relationships-knowledge.js#show`
  - `careers-industry-core/assets/relationships-knowledge.js#showList`
- Writes:
  - other `S.view`
  - dom `#cic-rel-kp-home and #cic-rel-kp-view`: hidden

## `links`

- Id: `careers-industry-core/assets/relationships-knowledge.js#links`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-links` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Builds a page's Linked to list: "Event: \{title\}", "Expo: \{title\}" and "Organization: \{name\}", the name a button that opens its panel; or "Not linked to an Event, Expo or Organization."

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#openPage`
- Reads:
  - global `cicRel.data.orgs`: an Organization in the index is a data-open="org" button

## `openPage`

- Id: `careers-industry-core/assets/relationships-knowledge.js#openPage`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-openPage` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Shows one page in place of the list: its heading (which takes the focus), kind and updated line, Edit and Delete, its text and Linked to, with `#kn-{id}` in the address.

- Runs when:
  - js-event `hashchange to #kn-{id}`: while the tab shows and the pages are loaded
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#pageOf`
  - `careers-industry-core/assets/relationships-knowledge.js#showList`
  - `careers-industry-core/assets/relationships-knowledge.js#view`
  - `careers-industry-core/assets/relationships-knowledge.js#relKpUpdated`
  - `careers-industry-core/assets/relationships-knowledge.js#relKpFormat`
  - `careers-industry-core/assets/relationships-knowledge.js#links`
  - `careers-industry-core/assets/relationships-knowledge.js#address`
  - `careers-industry-core/assets/relationships-knowledge.js#$`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#cancel`
  - `careers-industry-core/assets/relationships-knowledge.js#open`
  - `careers-industry-core/assets/relationships-knowledge.js#route`
  - `careers-industry-core/assets/relationships-knowledge.js#save`
- Writes:
  - dom `#cic-rel-kp-main`: the page; the focus to its heading

Known quirks:

- **question, open** (`knowledge-open-missing-page-moves-no-focus`, found relationships phase 10, Task 4): `openPage()` with an ID that isn't in the loaded list shows the list and the line "That page isn’t there any more." but moves no focus.

  A `#kn-{id}` in the address for a page that has gone, or a link to one, lands on the list with the line set in the count and the focus wherever it was. The callers that need a focus (back, delete) set it themselves; this path doesn't.

  Evidence: careers-industry-core/assets/relationships-knowledge.js, `openPage` (the `!p` branch).

## `showList`

- Id: `careers-industry-core/assets/relationships-knowledge.js#showList`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-showList` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Shows the list again; with an ID, the focus goes to that page's row, which is drawn even when it was past "Show … more". Says whether a row took the focus.

- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#view`
  - `careers-industry-core/assets/relationships-knowledge.js#address`
  - `careers-industry-core/assets/relationships-knowledge.js#found`
  - `careers-industry-core/assets/relationships-knowledge.js#drawList`
  - `careers-industry-core/assets/relationships-knowledge.js#$`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#back`
  - `careers-industry-core/assets/relationships-knowledge.js#cancel`
  - `careers-industry-core/assets/relationships-knowledge.js#openPage`
  - `careers-industry-core/assets/relationships-knowledge.js#remove.gone`
  - `careers-industry-core/assets/relationships-knowledge.js#route`

## `choices`

- Id: `careers-industry-core/assets/relationships-knowledge.js#choices`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-choices` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

The choices of one picker, as `[ id, label ]`: the Organizations of the page's index by name, or the Events and Expos from `cicRel.kp` as "\{title\}, \{date\}".

- Calls:
  - `careers-industry-core/assets/relationships.js#relDate`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#nameOf`
  - `careers-industry-core/assets/relationships-knowledge.js#picker`
  - `careers-industry-core/assets/relationships-knowledge.js#route`
- Reads:
  - global `cicRel.data.orgs`
  - global `cicRel.kp.events and cicRel.kp.expos`: from cic_rel_page_config()

## `nameOf`

- Id: `careers-industry-core/assets/relationships-knowledge.js#nameOf`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-nameOf` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

A chosen record's name for its chip: its picker's label, else the name the page had for it, else "a deleted Event", "a deleted Expo" or "a deleted Organization".

- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#choices`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#picker`
- Reads:
  - other `S.names`

## `opt`

- Id: `careers-industry-core/assets/relationships-knowledge.js#opt`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-opt` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Builds one option of a select, chosen or not.

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#openForm`
  - `careers-industry-core/assets/relationships-knowledge.js#picker`

## `picker`

- Id: `careers-industry-core/assets/relationships-knowledge.js#picker`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-picker` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Builds one picker of the form: a select of what isn't chosen yet ("Choose…" first) with Add, then each choice as a chip with Remove.

- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#choices`
  - `careers-industry-core/assets/relationships-knowledge.js#opt`
  - `careers-industry-core/assets/relationships-knowledge.js#nameOf`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#openForm`
  - `careers-industry-core/assets/relationships-knowledge.js#redrawPicker`
- Reads:
  - other `S.picks`

## `values`

- Id: `careers-industry-core/assets/relationships-knowledge.js#values`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-values` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

What the form holds: title, kind, text and the three lists of choices.

- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#$`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#openForm`
  - `careers-industry-core/assets/relationships-knowledge.js#save`
  - `careers-industry-core/assets/relationships-knowledge.js#typed`
- Reads:
  - dom `[data-kp-form]`
  - other `S.picks`

## `typed`

- Id: `careers-industry-core/assets/relationships-knowledge.js#typed`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-typed` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Says whether the form shows with changes not saved.

- Runs when:
  - js-event `beforeunload`: the listener asks the browser to check before leaving the page while the form has typed changes
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#values`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#leave`

## `leave`

- Id: `careers-industry-core/assets/relationships-knowledge.js#leave`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-leave` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Says whether it is fine to put the form away: nothing typed, or staff agree to "Leave without saving? What you typed will be lost."

- Runs when:
  - js-event `Cancel, All knowledge pages and a #kn-{id} address`: through back, cancel and the hashchange listener
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#typed`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#back`
  - `careers-industry-core/assets/relationships-knowledge.js#cancel`

## `openForm`

- Id: `careers-industry-core/assets/relationships-knowledge.js#openForm`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-openForm` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Opens the form in place of the list or page: for the open page (Edit) or a new one, chosen records filled in from a link; the Title field takes the focus.

- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#view`
  - `careers-industry-core/assets/relationships-knowledge.js#say`
  - `careers-industry-core/assets/relationships-knowledge.js#opt`
  - `careers-industry-core/assets/relationships-knowledge.js#field`
  - `careers-industry-core/assets/relationships-knowledge.js#picker`
  - `careers-industry-core/assets/relationships-knowledge.js#values`
  - `careers-industry-core/assets/relationships-knowledge.js#$`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#add`
  - `careers-industry-core/assets/relationships-knowledge.js#edit`
  - `careers-industry-core/assets/relationships-knowledge.js#route`
- Reads:
  - other `p.rev`: the page's revision, as [`cic_kp_row`](/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_row) sends it
- Writes:
  - dom `#cic-rel-kp-main`: the form; the focus to Title
  - other `S.cur, S.rev, S.picks, S.names and S.base`

## `field`

- Id: `careers-industry-core/assets/relationships-knowledge.js#field`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-field` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Builds a labeled field of the form, in a box named for the refusals.

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#openForm`

## `redrawPicker`

- Id: `careers-industry-core/assets/relationships-knowledge.js#redrawPicker`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-redrawPicker` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Draws one picker again after Add or Remove, the focus on its select.

- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#picker`
  - `careers-industry-core/assets/relationships-knowledge.js#$`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#pick`
  - `careers-industry-core/assets/relationships-knowledge.js#unpick`

## `load`

- Id: `careers-industry-core/assets/relationships-knowledge.js#load`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-load` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Loads every page from `GET rel/knowledge` and draws the list; only the latest load draws. It hands back whether it loaded.

- Calls:
  - `careers-industry-core/assets/relationships.js#R.api`
  - `careers-industry-core/assets/relationships-knowledge.js#drawList`
  - `careers-industry-core/assets/relationships-knowledge.js#$`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#remove.gone`
  - `careers-industry-core/assets/relationships-knowledge.js#save`
  - `careers-industry-core/assets/relationships-knowledge.js#show`
- Writes:
  - other `S.pages`
- Sends:
  - http `GET /wp-json/ci/v1/rel/knowledge`

## `keep`

- Id: `careers-industry-core/assets/relationships-knowledge.js#keep`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-keep` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Puts a saved page into the loaded pages, in the route's order: updated last first, then by title, then by ID.

- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#save`
- Writes:
  - other `S.pages`

## `save`

- Id: `careers-industry-core/assets/relationships-knowledge.js#save`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-save` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Saves the form, a new page or a change; on success shows the page with "Saved.", on a refusal marks the fields, when someone else saved the page first says so and keeps the form, and on any other failure says so with the focus back on its button.

- Runs when:
  - js-event `submit of [data-kp-form]`
  - test `dev/checks.php`: reads the file for the revision sent with a change and the 409 branch
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#values`
  - `careers-industry-core/assets/relationships-knowledge.js#say`
  - `careers-industry-core/assets/relationships.js#R.api`
  - `careers-industry-core/assets/relationships-knowledge.js#keep`
  - `careers-industry-core/assets/relationships-knowledge.js#openPage`
  - `careers-industry-core/assets/relationships-knowledge.js#load`
  - `careers-industry-core/assets/relationships-panel.js#relClearErrors`
  - `careers-industry-core/assets/relationships-panel.js#relShowErrors`
  - `careers-industry-core/assets/relationships-knowledge.js#$$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci/v1/rel/knowledge or /rel/knowledge/{id}`: { title, kind, text, events, expos, orgs }, each list as IDs joined with commas, and `rev` for a change
- Assumes:
  - A 404 is the page gone or a record newly linked gone (both cic_rel_missing), so it loads the list again rather than taking the page off it.
  - A 409 is someone else's save since the form opened (cic_rel_changed): the form stays, with the old revision, so a second save is refused too until the page is reloaded.

## `drop`

- Id: `careers-industry-core/assets/relationships-knowledge.js#drop`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-drop` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Takes a page off the list of pages: one deleted, or one found gone.

- Runs when:
  - call `careers-industry-core/assets/relationships-knowledge.js`: remove.gone
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#remove.gone`
- Writes:
  - global `the tab's list of pages (S.pages)`

## `remove`

- Id: `careers-industry-core/assets/relationships-knowledge.js#remove`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-remove` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Deletes the open page after "Delete “\{title\}”? This can’t be undone.", then shows the list with "Page deleted." and the focus on "Add a page"; a page already gone shows the list the same way, saying so.

- Runs when:
  - js-event `click on Delete ([data-kp="delete"])`
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#pageOf`
  - `careers-industry-core/assets/relationships-knowledge.js#say`
  - `careers-industry-core/assets/relationships.js#R.api`
  - `careers-industry-core/assets/relationships-knowledge.js#remove.gone`
  - `careers-industry-core/assets/relationships-knowledge.js#$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `DELETE /wp-json/ci/v1/rel/knowledge/{id}`: after window.confirm
- Assumes:
  - A 404 means the page is gone either way, so it shows the list as after a delete, saying "That page isn’t there any more."

## `remove.gone`

- Id: `careers-industry-core/assets/relationships-knowledge.js#remove.gone`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-remove-gone` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Shows the list once the open page is gone, with a line saying so and the focus on "Add a page".

- Runs when:
  - call `careers-industry-core/assets/relationships-knowledge.js`: remove, once the page is deleted or found gone
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#drop`
  - `careers-industry-core/assets/relationships-knowledge.js#say`
  - `careers-industry-core/assets/relationships-knowledge.js#showList`
  - `careers-industry-core/assets/relationships-knowledge.js#load`
  - `careers-industry-core/assets/relationships-knowledge.js#$`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#remove`

## `route`

- Id: `careers-industry-core/assets/relationships-knowledge.js#route`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-route` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Shows what the address asks for, once the pages and the index are in: Add a page with a record chosen (`&kp_event`, `&kp_expo` or `&kp_org`, on the visit the page was loaded with), a page (`#kn-{id}`), or the list.

- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#choices`
  - `careers-industry-core/assets/relationships-knowledge.js#address`
  - `careers-industry-core/assets/relationships-knowledge.js#openForm`
  - `careers-industry-core/assets/relationships-knowledge.js#openPage`
  - `careers-industry-core/assets/relationships-knowledge.js#showList`
- Called by:
  - `careers-industry-core/assets/relationships-knowledge.js#show`
- Reads:
  - request `kp_event, kp_expo and kp_org`: only from the address the page was loaded with, when it was the Knowledge menu (page=cic-knowledge); never the Tasks tab's event and expo
  - other `location.hash`: #kn-{id}

## `show`

- Id: `careers-industry-core/assets/relationships-knowledge.js#show`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-show` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

Shows the tab: draws its frame, starts the state again, shows "Loading…", then loads the pages and waits for the index before doing what the address asks.

- Runs when:
  - call `careers-industry-core/assets/relationships.js`: showTab, as cicRel.kp.show, as a page opened on Knowledge (page=cic-knowledge) starts
  - file-load `careers-industry-core/assets/relationships-knowledge.js`: when the page opened on the tab
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#frame`
  - `careers-industry-core/assets/relationships-knowledge.js#view`
  - `careers-industry-core/assets/relationships-knowledge.js#bars`
  - `careers-industry-core/assets/relationships-knowledge.js#load`
  - `careers-industry-core/assets/relationships-knowledge.js#route`
  - `careers-industry-core/assets/relationships-knowledge.js#$`
- Called by:
  - `careers-industry-core/assets/relationships.js#showTab`
- Reads:
  - global `cicRel.ready`: the index's first load

## `open`

- Id: `careers-industry-core/assets/relationships-knowledge.js#open`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-open` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

The `open` action: a row's title opens its page.

- Runs when:
  - js-event `click on a row's title ([data-kp="open"])`
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#say`
  - `careers-industry-core/assets/relationships-knowledge.js#openPage`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `back`

- Id: `careers-industry-core/assets/relationships-knowledge.js#back`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-back` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

The `back` action: "All knowledge pages" shows the list, the focus on the row last opened, or on "Add a page" when there is no such row.

- Runs when:
  - js-event `click on All knowledge pages ([data-kp="back"])`
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#leave`
  - `careers-industry-core/assets/relationships-knowledge.js#showList`
  - `careers-industry-core/assets/relationships-knowledge.js#$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `add`

- Id: `careers-industry-core/assets/relationships-knowledge.js#add`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-add` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

The `add` action: "Add a page" opens an empty form.

- Runs when:
  - js-event `click on Add a page ([data-kp="add"])`
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#openForm`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `edit`

- Id: `careers-industry-core/assets/relationships-knowledge.js#edit`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-edit` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

The `edit` action: Edit opens the form for the open page.

- Runs when:
  - js-event `click on Edit ([data-kp="edit"])`
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#pageOf`
  - `careers-industry-core/assets/relationships-knowledge.js#openForm`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cancel`

- Id: `careers-industry-core/assets/relationships-knowledge.js#cancel`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-cancel` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

The `cancel` action: Cancel puts the form away, back to the page it was editing, or to the list with the focus on "Add a page".

- Runs when:
  - js-event `click on Cancel ([data-kp="cancel"])`
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#leave`
  - `careers-industry-core/assets/relationships-knowledge.js#pageOf`
  - `careers-industry-core/assets/relationships-knowledge.js#openPage`
  - `careers-industry-core/assets/relationships-knowledge.js#showList`
  - `careers-industry-core/assets/relationships-knowledge.js#$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `more~2`

- Id: `careers-industry-core/assets/relationships-knowledge.js#more~2`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-more~2` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

The `more` action: "Show … more" shows 25 rows more and puts the focus on the first new one.

- Runs when:
  - js-event `click on Show … more ([data-kp="more"])`
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#drawList`
  - `careers-industry-core/assets/relationships-knowledge.js#$$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `pick`

- Id: `careers-industry-core/assets/relationships-knowledge.js#pick`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-pick` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

The `pick` action: a picker's Add adds the choice in its select as a chip.

- Runs when:
  - js-event `click on a picker's Add ([data-kp="pick"])`
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#redrawPicker`
  - `careers-industry-core/assets/relationships-knowledge.js#$`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `unpick`

- Id: `careers-industry-core/assets/relationships-knowledge.js#unpick`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-unpick` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

The `unpick` action: a chip's Remove takes the choice out.

- Runs when:
  - js-event `click on a chip's Remove ([data-kp="unpick"])`
- Calls:
  - `careers-industry-core/assets/relationships-knowledge.js#redrawPicker`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `hash`

- Id: `careers-industry-core/assets/relationships-knowledge.js#hash`
- Page: `/codebase/careers-industry-core/assets/relationships-knowledge-js/#fn-hash` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-knowledge-js.mdx`)

The address's `#` for what the tab shows: `#kn-{id}` while a page is open or being changed, otherwise nothing.

- Runs when:
  - call `careers-industry-core/assets/relationships-panel.js`: close, as cicRel.kp.hash, when the Organization panel closes
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: closing a panel opened from Linked to
- Called by:
  - `careers-industry-core/assets/relationships-panel.js#close`
