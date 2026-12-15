# tests/e2e/specs/41-relationships.spec.js

The end-to-end tests of Relationships. The switch and the Manage relationships permission; Partner following the Partnership level; a Member joining a Prospect making it Engaged; the one-time upgrade giving every Organization a Relationship; and the Relationship box and the Relationship in the Organizations list, with forged saves.

This file holds the end-to-end tests of Relationships. The first checks the switch on Organizations › Settings and the Manage relationships section of Settings › Team and access; its first comment says so in three lines. The next three check the rules for each Organization's Relationship. The last three check the staff screens: the Relationship box on the Organization edit screen, the Relationship in the Organizations list, and forged saves; and a Prospect being on no public page. The file is serial, with a clean-up before and after.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/41-relationshipsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/41-relationships.spec.mdx`)

Documented: 6. With facts: 6.

## `relOrg`

- Id: `tests/e2e/specs/41-relationships.spec.js#relOrg`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/41-relationshipsspec/#fn-relOrg` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/41-relationships.spec.mdx`)

Makes a test Organization through the helper route `rel-org` and hands back its ID.

- Runs when:
  - test `tests/e2e/specs/41-relationships.spec.js`: the second, third and fourth tests, once for each Organization they make
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/rel-org`

## `relOf`

- Id: `tests/e2e/specs/41-relationships.spec.js#relOf`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/41-relationshipsspec/#fn-relOf` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/41-relationships.spec.mdx`)

Reads a test Organization's Relationship through the helper route `rel-org`.

- Runs when:
  - test `tests/e2e/specs/41-relationships.spec.js`: the second, third and fourth tests, after each change
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/rel-org`

## `listRow`

- Id: `tests/e2e/specs/41-relationships.spec.js#listRow`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/41-relationshipsspec/#fn-listRow` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/41-relationships.spec.mdx`)

Opens the Organizations list, searches for an Organization's name and hands back its row.

- Runs when:
  - test `tests/e2e/specs/41-relationships.spec.js`: in the fifth and sixth tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#cic-rel-count`: a number, then "for “{name}”" once the search has run
  - dom `.cic-rel__row`: the row whose `.cic-rel__name` is the whole name
- Assumes:
  - The admin is signed in, and the name holds no character a regular expression treats specially.

## `givePermission`

- Id: `tests/e2e/specs/41-relationships.spec.js#givePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/41-relationshipsspec/#fn-givePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/41-relationships.spec.mdx`)

Gives the signed-in Administrator Manage relationships through Settings › Team and access.

- Runs when:
  - test `tests/e2e/specs/41-relationships.spec.js`: the fifth, sixth and seventh tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `postOrgForm`

- Id: `tests/e2e/specs/41-relationships.spec.js#postOrgForm`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/41-relationshipsspec/#fn-postOrgForm` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/41-relationships.spec.mdx`)

Posts the Organization edit form as the screen would, with a Relationship choice, a valid form nonce, a Relationship nonce that is valid, missing or wrong, and, when asked, the Organization box's nonce and fields.

- Runs when:
  - test `tests/e2e/specs/41-relationships.spec.js`: the seventh test, for each forged save
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/post.php`: the Organization edit form, with the Relationship choice

## `postOrgForm.nonce`

- Id: `tests/e2e/specs/41-relationships.spec.js#postOrgForm.nonce`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/41-relationshipsspec/#fn-postOrgForm-nonce` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/41-relationships.spec.mdx`)

Asks the `nonce` helper route for a nonce for one action, as the signed-in person.

- Runs when:
  - test `tests/e2e/specs/41-relationships.spec.js`: inside `postOrgForm`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/nonce`
