# tests/e2e/specs/47-people-known.spec.js

The end-to-end tests of people the site already knows. After a seeded Expo is over, the run links a Representative whose email is a Contact's to that Contact, makes Contacts for the others, holds a near match with its suggestion and no touchpoint, skips a student even with a Contact of the same name, and gives each Exhibitor one Organization touchpoint and each Reviewer's Contact one touchpoint; a second run changes nothing; an Exhibitor touchpoint staff deleted isn't written again; an Erasure by a held person's email removes their held row; the To link routes list the held person, refuse anyone without Manage relationships, link, set aside and refuse as they should; and the To link list on the Relationships page shows its rows by event with Might be:, Compare and the Link buttons, answers Link, Not now and Create in the row with the focus there, still offers Create and Not now with no suggestion, and fits a 320-pixel phone; with one person held at two Expos and five suggestions, no two buttons share a name, and on a phone Compare shows one block per suggestion with no word broken; a Link or an Erasure between two events of one request isn't undone; one email in two roles is one person; an Administrator's email gets nothing; a connected Contact's locked and filled fields stay as they are; and Log who took part now says so when someone else holds the rows.

This file holds the end-to-end test of the run that links the people who took part in an Expo to Contacts and logs their Touchpoints. It has twenty-five tests: one run of a seeded Expo, a second run that must change nothing, a run after staff delete an Exhibitor's touchpoint, an Erasure, five of the staff routes for the "To link" list, six of that list on the Relationships page, one of two events run in one request, three of the plan's Review Focus (two roles, Administrators, locked fields), and six of the section on the Expo and Review Event screens. It calls the run through a helper route rather than a screen, and the staff routes and the page as a signed-in Administrator given Manage relationships. The file is serial, with a clean-up before and after.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Documented: 16. With facts: 16.

## `givePermission`

- Id: `tests/e2e/specs/47-people-known.spec.js#givePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-givePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Gives the signed-in `admin` Manage relationships through Settings › Team and access, as spec 45 does.

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: the test, after admin signs in
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-settings&tab=team`: the Manage relationships form on Settings › Team and access

## `rel`

- Id: `tests/e2e/specs/47-people-known.spec.js#rel`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-rel` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Calls a `ci/v1/rel/` route as whoever the page is signed in as, and hands back the response.

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: the answers the test expects to be refused
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `/wp-json/ci/v1/rel/…`: with the page's REST nonce as `X-WP-Nonce`

## `personKey`

- Id: `tests/e2e/specs/47-people-known.spec.js#personKey`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-personKey` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Works out a person's key at an event, as the plugin's `cic_people_key` does.

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: the tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The plugin's `cic_people_key` uses the same 12 hex characters of the md5 of the lowercased email.

## `state`

- Id: `tests/e2e/specs/47-people-known.spec.js#state`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-state` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Reads what the run left for the test's Expos: held rows, done keys, touchpoints, and which Contact has each test email.

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: each test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/people-state`: with the test emails

## `run`

- Id: `tests/e2e/specs/47-people-known.spec.js#run`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-run` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Runs the people run through the helper route and hands back its counts.

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: the run tests, and the first test of the page
- Called by:
  - `tests/e2e/specs/47-people-known.spec.js#seedTwice`
- Sends:
  - http `POST /wp-json/ci-e2e/v1/people-run`

## `apDate`

- Id: `tests/e2e/specs/47-people-known.spec.js#apDate`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-apDate` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Writes a date the way the page's `relDate` does, such as "Dec. 9, 2026", so the test can find it under the event's heading.

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: the first test of the page
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The page's `relDate` writes a date this way.

## `openToLink`

- Id: `tests/e2e/specs/47-people-known.spec.js#openToLink`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-openToLink` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Opens Relationships › Contacts › To link from the address and waits for its count line.

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: the tests of the page after the first
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-admin/admin.php?page=cic-relationships&tab=contacts&seg=tolink`

## `seedTwice`

- Id: `tests/e2e/specs/47-people-known.spec.js#seedTwice`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-seedTwice` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Holds one Reviewer, Dana, at two Expos that ended yesterday, each time with five suggested Contacts, the most the run keeps.

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: the test of the buttons' names
- Calls:
  - `tests/e2e/specs/47-people-known.spec.js#run`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/people-reset`
  - http `POST /wp-json/ci-e2e/v1/people-seed`: twice, the same Reviewer each time

## `buttonNames`

- Id: `tests/e2e/specs/47-people-known.spec.js#buttonNames`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-buttonNames` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Lists the name a screen reader hears for each button and Compare in the list.

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: the test of the buttons' names
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#cic-rel-list`: each button's and summary's aria-label or text

## `targetsOk`

- Id: `tests/e2e/specs/47-people-known.spec.js#targetsOk`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-targetsOk` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Checks that every visible button and Compare in the list is at least 24 by 24 pixels, the smallest target WCAG 2.2 allows (2.5.8).

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: the tests of the page
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#cic-rel-list button, summary`: each visible one's size on screen

## `axeOk`

- Id: `tests/e2e/specs/47-people-known.spec.js#axeOk`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-axeOk` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Runs axe's WCAG 2.0, 2.1 and 2.2 A and AA rules on the list and expects no problem.

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: the tests of the page
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#cic-rel-list`

## `seedOne`

- Id: `tests/e2e/specs/47-people-known.spec.js#seedOne`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-seedOne` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Makes one Expo for the test of two events in one request: a Reviewer to hold, with a Contact near them, and a Reviewer who gets a new Contact.

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: twice, in the test of two events in one request
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/people-seed`

## `stateOf`

- Id: `tests/e2e/specs/47-people-known.spec.js#stateOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-stateOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Reads what the run left for the test's Expos, like `state`, with the emails given.

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: the Review Focus tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/people-state`: with the emails given

## `seedOver`

- Id: `tests/e2e/specs/47-people-known.spec.js#seedOver`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-seedOver` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Makes an Expo that ended yesterday with only the people and Contacts given.

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: the Review Focus tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/people-seed`: with over, and empty lists unless given

## `contact`

- Id: `tests/e2e/specs/47-people-known.spec.js#contact`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-contact` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Reads the connected Contact as it is stored now.

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: the test of a Contact connected to an account
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/contact`

## `post`

- Id: `tests/e2e/specs/47-people-known.spec.js#post`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/47-people-knownspec/#fn-post` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/47-people-known.spec.mdx`)

Sends "Log who took part now" for one event with a valid nonce and expects the refusal, and never the notice that people were logged.

- Runs when:
  - test `tests/e2e/specs/47-people-known.spec.js`: the test of a form post for an event that is not over
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `the answer's page`: must hold the refusal and not "Logged who took part"
- Sends:
  - http `POST /wp-admin/admin-post.php`: action cic_people_run with a valid nonce
