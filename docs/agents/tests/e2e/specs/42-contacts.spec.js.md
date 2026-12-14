# tests/e2e/specs/42-contacts.spec.js

The end-to-end test of Contacts. A Contact is on no public page, feed, sitemap, search or REST answer, only an Administrator given Manage relationships can open one, and an account connects to it without seeing anything staff-only.

This file holds the end-to-end test of Contacts, staff's private record of a person. It makes one Contact with a Tag and looks for it everywhere a visitor, a student or the wrong staff member could see it, tests the staff screens, and then connects Contacts to accounts: by exact email, by staff confirming a near match, never for a student, one Contact to one account, kept when the account is deleted, and still holding its account from the trash. Its first comment says so in four lines. The file is serial, with a clean-up before and after.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Documented: 14. With facts: 14.

## `givePermission`

- Id: `tests/e2e/specs/42-contacts.spec.js#givePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-givePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Gives the signed-in `admin` Manage relationships through Settings › Team and access, as spec 41 does.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: once, before the list is checked as a manager
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-settings&tab=team`: the Manage relationships form on Settings › Team and access

## `openContacts`

- Id: `tests/e2e/specs/42-contacts.spec.js#openContacts`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-openContacts` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Opens Organizations › Contacts, from its own address or from the WordPress table's old one, and waits for the list to be drawn.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: in the first test (from the WordPress table's address) and the two connecting tests that read the list
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `#cic-rel-count`: "{n} of {m} Contacts", once the list is drawn
- Assumes:
  - The person signed in has Manage relationships, so the table's address redirects.

## `contactRow`

- Id: `tests/e2e/specs/42-contacts.spec.js#contactRow`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-contactRow` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Finds the row of Organizations › Contacts that has a Contact's name.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: in the first test and the near-match test
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - dom `.cic-rel__row`: the row holding a `.cic-rel__name` with the name

## `refused`

- Id: `tests/e2e/specs/42-contacts.spec.js#refused`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-refused` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Checks that the signed-in person can't see Contacts: no menu link to the WordPress table or to Organizations › Contacts, and the table and the Contact's edit screen both refuse them.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: for `admin` without the permission, with it but the module off, and for `editor`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The person is signed in, and `id` is a Contact that exists.

## `f`

- Id: `tests/e2e/specs/42-contacts.spec.js#f`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-f` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

The input or select in the Contact box for one field, found by the name the box gives it.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: the second and third tests, and the read-only check after connecting
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The name matches the one cic_contact_box gives each field.

## `save`

- Id: `tests/e2e/specs/42-contacts.spec.js#save`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-save` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Presses Publish or Update on a Contact's edit screen and waits for the saved page to load.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: the second and third tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/post.php`: the Contact edit form, through the Publish or Update button

## `formNonce`

- Id: `tests/e2e/specs/42-contacts.spec.js#formNonce`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-formNonce` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

A valid nonce for a staff form or link, for the person signed in, from the helper route `nonce`, as spec 41 forges its forms.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: trashing an Organization, and the forged form of a connected Contact
- Calls:
  - `tests/e2e/helpers.js#restNonce`
- Called by:
  - `tests/e2e/specs/42-contacts.spec.js#postAction`
- Sends:
  - http `GET /wp-json/ci-e2e/v1/nonce`: with the signed-in person's X-WP-Nonce

## `edit`

- Id: `tests/e2e/specs/42-contacts.spec.js#edit`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-edit` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

A Contact's edit screen address.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: the connecting tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `getContact`

- Id: `tests/e2e/specs/42-contacts.spec.js#getContact`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-getContact` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Everything stored about a Contact, read through the helper route `contact`.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: the connecting tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-json/ci-e2e/v1/contact`

## `makeContact`

- Id: `tests/e2e/specs/42-contacts.spec.js#makeContact`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-makeContact` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Makes a Contact through the helper route `contact-make` and hands back its ID.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: the connecting tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/contact-make`
- Assumes:
  - The helper route does not run cic_contact_saved, so the match happens when the account is made.

## `makeAccount`

- Id: `tests/e2e/specs/42-contacts.spec.js#makeAccount`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-makeAccount` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Makes an account through the helper route `contact-account`, its role set last as approval sets it, and hands back `{ id, login }`.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: the connecting tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/contact-account`
- Assumes:
  - The route sets the role last, so set_user_role runs the match as approval does.

## `postAction`

- Id: `tests/e2e/specs/42-contacts.spec.js#postAction`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-postAction` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Follows WordPress's own Trash or Restore link for a post, with a valid nonce, inside the trash test.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: a Contact in the trash still holds its account
- Calls:
  - `tests/e2e/specs/42-contacts.spec.js#formNonce`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `GET /wp-admin/post.php?action=trash|untrash`

## `priv`

- Id: `tests/e2e/specs/42-contacts.spec.js#priv`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-priv` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Runs the `cic-contacts` exporter or eraser for an email through the helper route `contact-privacy`.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: the privacy tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-json/ci-e2e/v1/contact-privacy`

## `pairs`

- Id: `tests/e2e/specs/42-contacts.spec.js#pairs`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-pairs` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Turns an exported item's list of names and values into an object, so a test can look a field up by its name.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: the privacy tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
