# careers-industry-core/inc/relationships/contacts-admin.php

The Contacts screens in the dashboard. The Contact's edit boxes and the form that saves them, the list's columns, and the notice for Contacts connected by matching email.

This file draws and saves the screens staff use for Contacts, staff's private record of a person. The record itself, its rules and its reading and writing functions are in `contacts.php`; this file is the part staff see.

Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

Documented: 9. With facts: 9.

## `cic_contact_boxes`

- Id: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_boxes`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/#fn-cic_contact_boxes` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

Adds the Contact, Account and (when there are kept values) To review boxes to the Contact edit screen.

- Runs when:
  - hook `add_meta_boxes_ci_contact`
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_contact_box`

- Id: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_box`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/#fn-cic_contact_box` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

Draws the Contact box: a nonce and the fields. Once the Contact is connected, the fields an account owns show as text, not inputs.

- Runs when:
  - hook `add_meta_box callback`: the Contact box
  - test `tests/e2e/specs/42-contacts.spec.js`: adds and edits Contacts through the screen
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `cic_contact_*`: through cic_contact_get
- Assumes:
  - An unconnected Contact's account fields are inputs; a connected one's show as text.
  - The Organization select lists every ci_org but the trash, Prospects included.

## `cic_contact_account_box`

- Id: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_account_box`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/#fn-cic_contact_account_box` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

Draws the Account box: when the Contact connected to an account and how, or "Not connected."

- Runs when:
  - hook `add_meta_box callback`: the Account box
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - It runs the action cic_contact_account_box_after, where a later part adds near matches and the invitation form.

## `cic_contact_kept_box`

- Id: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_kept_box`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/#fn-cic_contact_kept_box` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

Draws the To review box: the staff values that differed from the account's when the Contact connected.

- Runs when:
  - hook `add_meta_box callback`: the To review box, only with kept values
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_contact_box_save`

- Id: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_box_save`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/#fn-cic_contact_box_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

Saves the Contact box. A refusal saves nothing from the box and shows in one error notice; the account's fields are never read once the Contact is connected.

- Runs when:
  - hook `save_post_ci_contact`: priority 10
  - test `tests/e2e/specs/42-contacts.spec.js`: adds and edits Contacts through the screen
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_clean`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_validate`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`
  - `careers-industry-core/inc/helpers.php#cic_flash`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `cic_contact_user`
- Writes:
  - post-meta `cic_contact_*`: through cic_contact_save_fields, only when nothing is refused
- Assumes:
  - Saves that don't carry the nonce leave the fields alone.
  - The title is saved by WordPress even when the box is refused.
  - It runs the action cic_contact_saved with the Contact's ID.

## `cic_contact_keep_title`

- Id: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_keep_title`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/#fn-cic_contact_keep_title` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

Keeps a connected Contact's name: a save from the screen leaves the stored title as it is.

- Runs when:
  - hook `wp_insert_post_data`: filter, with both arguments
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `cic_contact_user`
- Assumes:
  - Only a ci_contact with an account keeps its stored title.

## `cic_contact_columns`

- Id: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_columns`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/#fn-cic_contact_columns` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

The Contacts list's columns: Name, Email, Organization, Class year, Tags and Account.

- Runs when:
  - hook `manage_ci_contact_posts_columns`: filter
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_contact_column`

- Id: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_column`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/#fn-cic_contact_column` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

Draws one cell of the Contacts list: Email, Organization, Class year or Account.

- Runs when:
  - hook `manage_ci_contact_posts_custom_column`: both arguments
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_contact_told_notice`

- Id: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_told_notice`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/#fn-cic_contact_told_notice` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

On the Contacts list, names the Contacts connected by matching email that staff haven't seen yet, with a "Got it" button.

- Runs when:
  - hook `admin_notices`
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_contact_told`
- Assumes:
  - The Got it form posts to admin-post action cic_contact_told_seen with nonce cic_contact_told; its handler comes in a later part of the module.
