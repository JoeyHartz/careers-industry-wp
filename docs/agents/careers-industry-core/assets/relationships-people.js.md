# careers-industry-core/assets/relationships-people.js

The To link list of Organizations › Contacts. It shows the people who took part in a Review Event or Expo and might be a Contact the site already has, grouped by event, and lets staff link each one to a suggested Contact, create a new Contact or set them aside until the next run.

After a Review Event or an Expo is over, the site links each person who took part to a Contact and logs a Touchpoint. When it can't be sure who someone is, because a Contact is close but not the same (a dot or a `+tag` in the email, a letter or two apart, or the same name), it holds that person for staff instead. This file shows those people in the browser, as the Contacts tab's last segment, "To link".

Page: `/codebase/careers-industry-core/assets/relationships-people-js/` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Documented: 19. With facts: 19.

## `relPeopleCount`

- Id: `careers-industry-core/assets/relationships-people.js#relPeopleCount`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-relPeopleCount` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Writes the count line: "1 person to link", "\{n\} people to link", or "Nobody to link." when there is nobody.

- Runs when:
  - test `dev/checks.php`: lifted and run on 0, 1 and 62
- Called by:
  - `careers-industry-core/assets/relationships-people.js#act`
  - `careers-industry-core/assets/relationships-people.js#draw`
  - `careers-industry-core/assets/relationships-people.js#show`

## `relPeopleLine`

- Id: `careers-industry-core/assets/relationships-people.js#relPeopleLine`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-relPeopleLine` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Writes a person's role line: their roles joined with " and ", then " · " and their Organization, such as "Representative and Reviewer · Acme".

- Runs when:
  - test `dev/checks.php`: lifted and run
- Called by:
  - `careers-industry-core/assets/relationships-people.js#compare`
  - `careers-industry-core/assets/relationships-people.js#row`

## `relPeopleSame`

- Id: `careers-industry-core/assets/relationships-people.js#relPeopleSame`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-relPeopleSame` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Says whether a suggestion's field matches the person's, for Compare: the same apart from capitals and spaces at either end, and not empty.

- Runs when:
  - test `dev/checks.php`: lifted and run
- Called by:
  - `careers-industry-core/assets/relationships-people.js#cell`

## `relPeopleDone`

- Id: `careers-industry-core/assets/relationships-people.js#relPeopleDone`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-relPeopleDone` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Writes what a row says after staff chose: "Linked to \{name\}. Touchpoint logged.", "Created a Contact for \{name\}. Touchpoint logged." or "Not now. \{name\} comes back after the next run."

- Runs when:
  - test `dev/checks.php`: lifted and run on linked, created and later
- Called by:
  - `careers-industry-core/assets/relationships-people.js#act`

## `$$`

- Id: `careers-industry-core/assets/relationships-people.js#$$`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-$$` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Finds every element that matches a selector, in the list unless told where, as a plain list.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `people`

- Id: `careers-industry-core/assets/relationships-people.js#people`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-people` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Lists every held person with their event, in the order the list shows them.

- Called by:
  - `careers-industry-core/assets/relationships-people.js#byKey`
  - `careers-industry-core/assets/relationships-people.js#draw`
  - `careers-industry-core/assets/relationships-people.js#labels`
  - `careers-industry-core/assets/relationships-people.js#open`
- Reads:
  - other `S.events`: the events as `GET rel/people` gave them

## `byKey`

- Id: `careers-industry-core/assets/relationships-people.js#byKey`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-byKey` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Finds a held person by their key.

- Calls:
  - `careers-industry-core/assets/relationships-people.js#people`
- Called by:
  - `careers-industry-core/assets/relationships-people.js#act`

## `open`

- Id: `careers-industry-core/assets/relationships-people.js#open`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-open` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Counts the people still waiting: every row but those staff linked, created or set aside on this visit.

- Calls:
  - `careers-industry-core/assets/relationships-people.js#people`
- Called by:
  - `careers-industry-core/assets/relationships-people.js#act`
  - `careers-industry-core/assets/relationships-people.js#draw`
  - `careers-industry-core/assets/relationships-people.js#show`
- Reads:
  - other `S.said`: the rows staff acted on, with their status

## `who`

- Id: `careers-industry-core/assets/relationships-people.js#who`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-who` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Names a person: their name, or their email when the site has no name for them.

- Called by:
  - `careers-industry-core/assets/relationships-people.js#act`
  - `careers-industry-core/assets/relationships-people.js#labels`
  - `careers-industry-core/assets/relationships-people.js#row`
- Facts: checked, nothing to record.

## `labels`

- Id: `careers-industry-core/assets/relationships-people.js#labels`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-labels` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Gives each row a label, "\{person\} at \{event\}", that the row's buttons add to the names a screen reader hears, so no two buttons on the page sound the same.

- Calls:
  - `careers-industry-core/assets/relationships-people.js#people`
  - `careers-industry-core/assets/relationships-people.js#who`
  - `careers-industry-core/assets/relationships.js#relDate`
- Called by:
  - `careers-industry-core/assets/relationships-people.js#draw`

## `suggestion`

- Id: `careers-industry-core/assets/relationships-people.js#suggestion`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-suggestion` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Builds one suggestion under "Might be:": the Contact's name as a button that opens their panel, their email, their job title at their Organization, and why the site suggests them.

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-people.js#choices`
- Sends:
  - output `one suggestion's list item`: every value through relEsc; the name button carries `data-open="contact"` and an `aria-label` with the email and the row's label

## `cell`

- Id: `careers-industry-core/assets/relationships-people.js#cell`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-cell` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Writes one suggestion's field for Compare: the value, with " (same)" when it matches the person's, or "None" when it is empty.

- Calls:
  - `careers-industry-core/assets/relationships-people.js#relPeopleSame`
- Called by:
  - `careers-industry-core/assets/relationships-people.js#compare`

## `pairs`

- Id: `careers-industry-core/assets/relationships-people.js#pairs`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-pairs` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Writes one of Compare's phone blocks' fields as a list of label and value pairs: "Name", then its value, and so on.

- Calls:
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-people.js#compare`

## `compare`

- Id: `careers-industry-core/assets/relationships-people.js#compare`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-compare` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Builds "Compare": the person beside each suggestion, field by field, with " (same)" at the end of each suggestion's field that matches the person's. It writes the same facts twice, as a table and as one block per column, and the stylesheet shows the table on a wide screen and the blocks on a phone.

- Calls:
  - `careers-industry-core/assets/relationships-people.js#relPeopleLine`
  - `careers-industry-core/assets/relationships-people.js#cell`
  - `careers-industry-core/assets/relationships-people.js#pairs`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-people.js#choices`
- Sends:
  - output `the Compare table and blocks`: every value through relEsc; the stylesheet shows the blocks below 782 px

## `choices`

- Id: `careers-industry-core/assets/relationships-people.js#choices`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-choices` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Builds the part of a row staff choose from: "Might be:", the suggestions and Compare when there are any, then the Link buttons, "Create a new Contact" and "Not now".

- Calls:
  - `careers-industry-core/assets/relationships-people.js#suggestion`
  - `careers-industry-core/assets/relationships-people.js#compare`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-people.js#row`
- Sends:
  - output `a row's choices`: Might be:, the suggestions, Compare and the buttons

## `row`

- Id: `careers-industry-core/assets/relationships-people.js#row`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-row` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Builds one person's row: their name, role line and email, their choices until staff have chosen, and the status line.

- Calls:
  - `careers-industry-core/assets/relationships-people.js#relPeopleLine`
  - `careers-industry-core/assets/relationships-people.js#who`
  - `careers-industry-core/assets/relationships-people.js#choices`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by:
  - `careers-industry-core/assets/relationships-people.js#draw`
- Reads:
  - other `S.said`: the row's status
  - other `S.labels`: the row's label for the buttons' names
- Sends:
  - output `one person's row`: with the status line, `role="status"`

## `draw`

- Id: `careers-industry-core/assets/relationships-people.js#draw`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-draw` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Draws the list: the first 100 rows (or more after "Show … more"), each under its event's title and date, then "Show \{n\} more" when there are more, and the count line.

- Runs when:
  - js-event `click on "Show … more" (data-pl-more)`
- Calls:
  - `careers-industry-core/assets/relationships-people.js#people`
  - `careers-industry-core/assets/relationships-people.js#labels`
  - `careers-industry-core/assets/relationships-people.js#row`
  - `careers-industry-core/assets/relationships-people.js#open`
  - `careers-industry-core/assets/relationships-people.js#relPeopleCount`
  - `careers-industry-core/assets/relationships.js#relEsc`
  - `careers-industry-core/assets/relationships.js#relDate`
- Called by:
  - `careers-industry-core/assets/relationships-people.js#show`
- Writes:
  - other `S.labels`: each row's label, from labels()
  - dom `#cic-rel-list`: the rows by event
  - dom `#cic-rel-count`: the count line

## `show`

- Id: `careers-industry-core/assets/relationships-people.js#show`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-show` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Shows "To link": fetches the held people and draws them, or, when the list already shows them, sets the count line only.

- Runs when:
  - js-event `the Contacts tab drawn with To link chosen`: from relationships.js's render, as `cicRel.people.show`
- Calls:
  - `careers-industry-core/assets/relationships-people.js#draw`
  - `careers-industry-core/assets/relationships-people.js#open`
  - `careers-industry-core/assets/relationships-people.js#relPeopleCount`
  - `careers-industry-core/assets/relationships.js#relEsc`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `#cic-rel-list`: the loading line, or the failure
  - dom `#cic-rel-count`
- Sends:
  - http `GET /wp-json/ci/v1/rel/people`: through cicRel.api, only when the list doesn't show it already
- Assumes:
  - `listEl` is `#cic-rel-list`, the list this file found when it loaded.

## `act`

- Id: `careers-industry-core/assets/relationships-people.js#act`
- Page: `/codebase/careers-industry-core/assets/relationships-people-js/#fn-act` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-people-js.mdx`)

Sends staff's choice for a row to the site, then says in the row what happened and moves the focus there, or says why it was refused.

- Runs when:
  - js-event `click on a Link button, Create a new Contact or Not now`: data-pl-link, data-pl-create, data-pl-later
- Calls:
  - `careers-industry-core/assets/relationships-people.js#relPeopleDone`
  - `careers-industry-core/assets/relationships-people.js#byKey`
  - `careers-industry-core/assets/relationships-people.js#who`
  - `careers-industry-core/assets/relationships-people.js#open`
  - `careers-industry-core/assets/relationships-people.js#relPeopleCount`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - dom `the row's status line`: and the focus
  - global `window.cicRel.data.toLink`
- Sends:
  - http `POST /wp-json/ci/v1/rel/people/{key}`: `action`, and `contact` for link, through cicRel.api
