# careers-industry-core/inc/relationships/contacts-admin.php

The Contacts screens in the dashboard. The Contact's edit boxes and the form that saves them, the list's columns, and the notice for Contacts connected by matching email.

This file draws and saves the screens staff use for Contacts, staff's private record of a person. The record itself, its rules and its reading and writing functions are in `contacts.php`; this file is the part staff see.

Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

Documented: 12. With facts: 12.

## `cic_contact_boxes`

- Id: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_boxes`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/#fn-cic_contact_boxes` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

Adds the Contact, Account and (when there are kept values) To review boxes to the Contact edit screen, and takes away the Name input for a connected Contact.

- Runs when:
  - hook `add_meta_boxes_ci_contact`
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `cic_contact_user`
- Assumes:
  - A connected Contact loses the title support for this screen only, so there is no Name input.

## `cic_contact_box`

- Id: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_box`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/#fn-cic_contact_box` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

Draws the Contact box: a nonce and the fields. Once the Contact is connected, the fields its account supplies show as text, not inputs.

- Runs when:
  - hook `add_meta_box callback`: the Contact box
  - test `tests/e2e/specs/42-contacts.spec.js`: adds and edits Contacts through the screen
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_locked`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `cic_contact_*`: through cic_contact_get
- Assumes:
  - An unconnected Contact's account fields are inputs; a connected one shows the fields its account supplies as text.
  - The Organization select lists every ci_org but the trash, Prospects included, plus the stored one when it is in the trash, marked "(in the trash)".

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
  - It runs the action cic_contact_account_box_after: the near matches (cic_contact_maybe_list) and the invitation form (cic_contact_invite_form).

## `cic_contact_maybe_list`

- Id: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_maybe_list`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/#fn-cic_contact_maybe_list` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

In the Account box of an unconnected Contact: each near-match account waiting for staff, with "Connect" and "Not this person".

- Runs when:
  - hook `cic_contact_account_box_after`
  - test `tests/e2e/specs/42-contacts.spec.js`: Connect and Not this person on a near match
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `cic_contact_maybe`: through cic_contact_get
- Sends:
  - output `the near-match list`: links to admin-post.php?action=cic_contact_connect and cic_contact_not, each with its nonce
- Assumes:
  - Nothing for a connected Contact or one with no near matches.

## `cic_contact_invite_form`

- Id: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_invite_form`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/#fn-cic_contact_invite_form` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

In the Account box of an unconnected Contact with an email: a role select and "Invite to sign up", or `{email} has an account.` when one has that email.

- Runs when:
  - hook `cic_contact_account_box_after`
  - test `tests/e2e/specs/42-contacts.spec.js`: the invite button, and the has-an-account line
  - test `dev/checks.php`: the wording and the nonce
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `cic_contact_email`: through cic_contact_get
- Sends:
  - output `the invite controls`: a role select, the nonce cic_contact_invite_<id> and the Invite to sign up button, joined to the footer form; or {email} has an account.
- Assumes:
  - Nothing for a connected Contact or one with no email.
  - The roles are Alumni, Employer Partner and Community Partner (CIC_INVITE_ROLE_LABELS without student).

## `cic_contact_invite_form_footer`

- Id: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_invite_form_footer`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/#fn-cic_contact_invite_form_footer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

Prints the empty form the invitation's controls belong to, outside the edit screen's own form.

- Runs when:
  - hook `admin_footer`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the empty form cic-contact-invite-form`: posting to admin-post.php?action=cic_contact_invite, printed only when the invite controls were
- Assumes:
  - The controls name this form with their form attribute, because the Account box sits inside the post's own form and a form can't hold another.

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

Saves the Contact box. A refusal saves nothing from the box and shows in one error notice; the fields the account supplies are never read once the Contact is connected.

- Runs when:
  - hook `save_post_ci_contact`: priority 10
  - test `tests/e2e/specs/42-contacts.spec.js`: adds and edits Contacts through the screen
- Calls:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_locked`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_clean`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_validate`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`
  - `careers-industry-core/inc/helpers.php#cic_flash`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `cic_contact_user`: through cic_contact_locked
- Writes:
  - post-meta `cic_contact_*`: through cic_contact_save_fields, only when nothing is refused
- Assumes:
  - Saves that don't carry the nonce leave the fields alone.
  - The title is saved by WordPress even when the box is refused.
  - It runs the action cic_contact_saved with the Contact's ID, where cic_contact_match_contact looks for its account.

## `cic_contact_keep_title`

- Id: `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_keep_title`
- Page: `/codebase/careers-industry-core/inc/relationships/contacts-admin/#fn-cic_contact_keep_title` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/contacts-admin.mdx`)

Keeps a connected Contact's name: a save from the screen leaves the stored title as it is. Only the copy of the account's name gets through.

- Runs when:
  - hook `wp_insert_post_data`: filter, with both arguments
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `cic_contact_user`
  - global `cic_contact_syncing`: set by cic_contact_copy while it writes the account's name
- Assumes:
  - Only a ci_contact with an account keeps its stored title, and only when cic_contact_syncing isn't set.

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

On Organizations › Contacts and the WordPress Contacts table, names the Contacts connected by matching email that staff haven't seen yet, with a "Got it" button.

- Runs when:
  - hook `admin_notices`
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `tab`: from the address, to know Organizations › Contacts from the other tabs
  - option `cic_contact_told`
- Assumes:
  - The Got it form posts to admin-post action cic_contact_told_seen with nonce cic_contact_told, which cic_contact_told_seen_post in connect.php handles.
  - Organizations' tabs all have the screen id toplevel_page_cic-orgs, so only the tab tells Contacts apart.
