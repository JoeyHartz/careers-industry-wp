# tests/e2e/specs/42-contacts.spec.js

The end-to-end test of Contacts. A Contact is on no public page, feed, sitemap, search or REST answer, and only an Administrator given Manage relationships, with the module on, can list or open one.

This file holds the end-to-end test of Contacts, staff's private record of a person. It makes one Contact with a Tag and looks for it everywhere a visitor, a student or the wrong staff member could see it. Its first comment says so in four lines. The file is serial, with a clean-up before and after.

Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Documented: 4. With facts: 4.

## `givePermission`

- Id: `tests/e2e/specs/42-contacts.spec.js#givePermission`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-givePermission` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Gives the signed-in `admin` Manage relationships through Settings › Permissions, as spec 41 does.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: once, before the list is checked as a manager
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/admin.php?page=cic-settings&tab=perms`: the Manage relationships form on Settings › Permissions

## `refused`

- Id: `tests/e2e/specs/42-contacts.spec.js#refused`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-refused` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Checks that the signed-in person can't see Contacts: no menu link, and the list and the Contact's edit screen both refuse them.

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
  - test `tests/e2e/specs/42-contacts.spec.js`: the second and third tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The name matches the one cic_contact_box gives each field.

## `save`

- Id: `tests/e2e/specs/42-contacts.spec.js#save`
- Page: `/codebase/checking-and-shipping/tests/e2e/specs/42-contactsspec/#fn-save` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/specs/42-contacts.spec.mdx`)

Presses Publish or Update on a Contact's edit screen and waits for the page to reload.

- Runs when:
  - test `tests/e2e/specs/42-contacts.spec.js`: the second and third tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - http `POST /wp-admin/post.php`: the Contact edit form, through the Publish or Update button
