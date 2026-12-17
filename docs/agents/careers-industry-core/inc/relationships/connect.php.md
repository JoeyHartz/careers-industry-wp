# careers-industry-core/inc/relationships/connect.php

Connecting a Contact and an account. The invitation, exact and near matches, the rules for who can connect, the copy of the account's values the Contact keeps, and the buttons staff press.

This file connects a Contact, staff's private record of a person, to that person's account on the site. Once they are connected, the person owns their profile: the Contact keeps a copy of the account's name, email, phone, job title and, when the account has them, its Organization, class year and degree, and staff can no longer change those.

Page: `/codebase/careers-industry-core/inc/relationships/connect/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

Documented: 24. With facts: 24.

## `cic_contact_account_values`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_account_values`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_account_values` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

The profile fields an account supplies to its Contact, as the Contact stores them.

- Runs when:
  - call `careers-industry-core/inc/relationships/connect.php`: cic_contact_connect, cic_contact_sync and cic_contact_locked
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_profile`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_locked`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_sync`
- Reads:
  - user-meta `cic_title`
  - user-meta `cic_profile`: the phone
  - user-meta `cic_org`: through cic_user_org
  - user-meta `cic_alum_year`: alumni only
  - user-meta `cic_alum_program`: alumni only
- Assumes:
  - org is in the result only when the account has an Organization; class_year and degree only for an alumni account.
  - The phone is cut to 40 characters and the job title to 120, as the Contact stores them.

## `cic_contact_differs`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_differs`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_differs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

Staff's values that differ from the account's, for the fields the account supplies.

- Runs when:
  - call `careers-industry-core/inc/relationships/connect.php`: cic_contact_connect
  - test `dev/checks.php`: lifted and run on fixed values
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`
- Assumes:
  - Pure: it reads nothing stored.
  - An empty staff value, or a field the account does not supply, never differs.

## `cic_contact_is_near`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_is_near`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_is_near` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

The near-match rule: whether a Contact and an account might be the same person, without being an exact match.

- Runs when:
  - call `careers-industry-core/inc/relationships/connect.php`: cic_contact_match_account and cic_contact_match_contact
  - test `dev/checks.php`: lifted and run on fixed values
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_account`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_contact`
  - `careers-industry-core/inc/relationships/people.php#cic_people_sugg`
- Assumes:
  - Pure: it reads nothing stored.
  - Equal emails are never near: that is the exact match.
  - The same local part (without dots or a +tag) counts on any domain, the same one included.

## `cic_contact_can_connect`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_can_connect`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_can_connect` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

The eligibility rule: whether this account can connect to this Contact, or why not.

- Runs when:
  - call `careers-industry-core/inc/relationships/connect.php`: cic_contact_connect and cic_contact_match_contact
  - test `tests/e2e/specs/42-contacts.spec.js`: a Contact in the trash still holds its account
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_is_student_user`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_ids_for_user`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_contact`
- Reads:
  - post-meta `cic_contact_user`: through cic_contact_get, and cic_contact_ids_for_user in every status
- Assumes:
  - Students, Administrators (manage_options) and accounts that are not approved are refused before the connection checks.
  - Another Contact holding the account counts even in the trash, so restoring it cannot give the account two Contacts.

## `cic_contact_copy`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_copy`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_copy` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

Copies the account's values into the Contact: the fields as meta and the name as the post's title.

- Runs when:
  - call `careers-industry-core/inc/relationships/connect.php`: cic_contact_connect and cic_contact_sync
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_save_fields`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_sync`
- Writes:
  - post-meta `cic_contact_*`: the account-owned fields, through cic_contact_save_fields
  - post `post_title`: only when the name differs
  - global `cic_contact_syncing`: set only around its own wp_update_post
- Assumes:
  - cic_contact_keep_title lets the title through only while cic_contact_syncing is set.

## `cic_contact_connect`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_connect` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

Connects a Contact and an account: keeps staff's differing values to review, copies the account's in, and logs it.

- Runs when:
  - call `careers-industry-core/inc/relationships/connect.php`: cic_contact_match_account, cic_contact_match_contact and cic_contact_connect_post
  - test `tests/e2e/specs/42-contacts.spec.js`: connects by email and by staff confirming
- Calls:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_can_connect`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_account_values`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_differs`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_copy`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_drop_maybe`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_connect_post`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_account`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_contact`
- Writes:
  - post-meta `cic_contact_kept`: appended to, only when staff values differ
  - post-meta `cic_contact_user`
  - post-meta `cic_contact_connected`: [ at, how, by ]
  - post-meta `cic_contact_maybe`: deleted
- Sends:
  - other `contact_connected`: "<Contact name> → <account email> (by invitation|by email|confirmed)", actor $by
- Assumes:
  - It never deletes a Contact, a kept value, a tag or a past Organization.
  - It sends nothing to the person.

## `cic_contact_sync`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_sync`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_sync` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

Brings a connected Contact's copy of the account's values up to date.

- Runs when:
  - call `careers-industry-core/inc/relationships/connect.php`: cic_contact_role_set, cic_contact_profile_updated and cic_contact_meta_changed
  - test `tests/e2e/specs/42-contacts.spec.js`: a new job title reaches the Contact
- Calls:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_copy`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_account_values`
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_meta_changed`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_profile_updated`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_role_set`
- Reads:
  - post-meta `cic_contact_user`

## `cic_contact_locked`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_locked`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_locked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

The fields staff can't change on a Contact: the ones its account supplies.

- Runs when:
  - call `careers-industry-core/inc/relationships/contacts-admin.php`: cic_contact_box and cic_contact_box_save
- Calls:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_account_values`
- Called by:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_box`
  - `careers-industry-core/inc/relationships/contacts-admin.php#cic_contact_box_save`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
  - `careers-industry-core/inc/relationships/people.php#cic_people_fill`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
- Reads:
  - post-meta `cic_contact_user`
- Assumes:
  - An unconnected Contact locks nothing; a connected one locks the fields its account supplies; a missing account locks all seven.

## `cic_contact_tell`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_tell`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_tell` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

Adds a Contact connected by matching email to the list staff are told about.

- Runs when:
  - call `careers-industry-core/inc/relationships/connect.php`: cic_contact_match_account and cic_contact_match_contact, after an email connection
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_account`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_contact`
- Reads:
  - option `cic_contact_told`
- Writes:
  - option `cic_contact_told`: the Contact ID added once, not autoloaded

## `cic_contact_add_maybe`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_add_maybe`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_add_maybe` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

Suggests an account on an unconnected Contact, unless staff already said it isn't this person.

- Runs when:
  - call `careers-industry-core/inc/relationships/connect.php`: cic_contact_match_account and cic_contact_match_contact
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_account`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_contact`
- Reads:
  - post-meta `cic_contact_not`
  - post-meta `cic_contact_maybe`
  - post-meta `cic_contact_user`
- Writes:
  - post-meta `cic_contact_maybe`: the account added once

## `cic_contact_drop_maybe`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_drop_maybe`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_drop_maybe` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

Takes an account out of every Contact's suggestions.

- Runs when:
  - call `careers-industry-core/inc/relationships/connect.php`: cic_contact_connect and cic_contact_user_deleted
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_disconnect`
- Writes:
  - post-meta `cic_contact_maybe`: the account taken out; the key deleted when none are left

## `cic_contact_for_invite`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_for_invite`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_for_invite` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

The Contact that invited this account: the one holding the invitation the account joined with.

- Runs when:
  - call `careers-industry-core/inc/relationships/connect.php`: cic_contact_match_account
  - test `tests/e2e/specs/42-contacts.spec.js`: invite a Contact, and the account connects by invitation
  - test `dev/checks.php`: reads the invites table by user_id
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_account`
- Reads:
  - table `cic_invites`: the rows whose user_id is the account
  - post-meta `cic_contact_invite`
  - post-meta `cic_contact_user`: only a Contact without one
- Assumes:
  - Contacts in the trash are left out, and so is one already connected.
  - The join sets user_id on the invitation (cic_invite_attach), so the row is found once the person has signed up.

## `cic_contact_match_account`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_match_account`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_match_account` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

Looks for an account's Contact: by its invitation, then by exact email, then near matches.

- Runs when:
  - call `careers-industry-core/inc/relationships/connect.php`: cic_contact_role_set and cic_contact_profile_updated
  - test `tests/e2e/specs/42-contacts.spec.js`: exact, near, student and one-account tests
- Calls:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_ids_for_user`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_is_student_user`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_for_invite`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_by_email`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_tell`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_is_near`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_add_maybe`
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_profile_updated`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_role_set`
- Reads:
  - post-meta `cic_contact_email`
  - post-meta `cic_contact_user`
- Assumes:
  - cic_contact_for_invite (the invitation) is asked first, before the email.
  - Near candidates are every unconnected Contact not in the trash, compared in PHP.
  - An account with a Contact in the trash is already connected and is not matched.

## `cic_contact_match_contact`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_match_contact`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_match_contact` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

After a staff save, looks for the Contact's account: the one with its email connects, near ones are suggested.

- Runs when:
  - hook `cic_contact_saved`: after a staff save of the Contact box
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_email_key`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_tell`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_is_near`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_can_connect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_add_maybe`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `users`: get_user_by email; get_users by email part and display name, 50 each

## `cic_contact_role_set`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_role_set`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_role_set` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

When an account's role changes: an Administrator is disconnected, a connected account syncs its Contact, any other is matched.

- Runs when:
  - hook `set_user_role`: approval, the June conversion, staff role changes
  - test `tests/e2e/specs/42-contacts.spec.js`: approval through contact-account, the conversion through contact-convert
- Calls:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_disconnect`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_for_user`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_sync`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_account`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - An account that now has manage_options is disconnected, as a deleted one is, and nothing is logged.

## `cic_contact_profile_updated`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_profile_updated`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_profile_updated` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

When an account is updated: a connected one syncs, any other is matched again if its email changed.

- Runs when:
  - hook `profile_update`: with both arguments
  - test `tests/e2e/specs/42-contacts.spec.js`: contact-profile changes an email
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_for_user`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_sync`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_account`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_contact_meta_changed`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_meta_changed`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_meta_changed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

When one of the account's copied user meta values changes, its Contact syncs.

- Runs when:
  - hook `updated_user_meta`: three arguments
  - hook `added_user_meta`: three arguments
  - hook `deleted_user_meta`: three arguments; a removed value syncs as empty
  - test `tests/e2e/specs/42-contacts.spec.js`: contact-profile changes a job title
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_for_user`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_sync`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Only cic_title, cic_profile, cic_org, cic_alum_year and cic_alum_program are acted on.

## `cic_contact_ids_for_user`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_ids_for_user`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_ids_for_user` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

Every Contact connected to an account, whatever its status, the trash included.

- Runs when:
  - call `careers-industry-core/inc/relationships/connect.php`: cic_contact_can_connect, cic_contact_match_account and cic_contact_disconnect
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_can_connect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_disconnect`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_match_account`
- Reads:
  - post-meta `cic_contact_user`: on ci_contact posts in every status, the trash included
- Assumes:
  - get_post_stati() lists every registered status; post_status any would leave out the trash.

## `cic_contact_disconnect`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_disconnect`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_disconnect` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

Disconnects an account from its Contacts, the trash included. The Contacts keep every value.

- Runs when:
  - call `careers-industry-core/inc/relationships/connect.php`: cic_contact_user_deleted and cic_contact_role_set
- Calls:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_ids_for_user`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_drop_maybe`
- Called by:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_role_set`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_user_deleted`
- Writes:
  - post-meta `cic_contact_user`: deleted
  - post-meta `cic_contact_connected`: deleted
- Assumes:
  - The Contacts and their values stay; nothing is logged.

## `cic_contact_user_deleted`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_user_deleted`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_user_deleted` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

When an account is deleted, its Contacts keep every value and are no longer connected.

- Runs when:
  - hook `delete_user`: before the account's user meta is deleted
  - hook `deleted_user`: finds nothing left
  - test `tests/e2e/specs/42-contacts.spec.js`: contact-delete-user, and a Contact in the trash
- Calls:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_disconnect`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Disconnecting before the meta goes keeps deleted_user_meta from syncing emptied values into the Contact.

## `cic_contact_connect_post`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_connect_post`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_connect_post` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

The "Connect" link on a near match: staff confirm the account.

- Runs when:
  - admin `admin-post.php?action=cic_contact_connect`: the Connect link in the Account box
  - test `tests/e2e/specs/42-contacts.spec.js`: Connect on a near match
- Calls:
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_connect`
  - `careers-industry-core/inc/helpers.php#cic_flash`
  - `careers-industry-core/inc/helpers.php#cic_flash_back`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `cid, uid, _wpnonce`
- Assumes:
  - The nonce is cic_contact_connect_<Contact ID>, and the person must be able to edit the Contact.

## `cic_contact_not_post`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_not_post`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_not_post` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

The "Not this person" link: the account is no longer suggested for this Contact, and never will be again.

- Runs when:
  - admin `admin-post.php?action=cic_contact_not`: the Not this person link in the Account box
  - test `tests/e2e/specs/42-contacts.spec.js`: Not this person on a near match
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/helpers.php#cic_flash`
  - `careers-industry-core/inc/helpers.php#cic_flash_back`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `cid, uid, _wpnonce`
- Writes:
  - post-meta `cic_contact_not`: the account added
  - post-meta `cic_contact_maybe`: the account taken out

## `cic_contact_invite_post`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_invite_post`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_invite_post` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

The "Invite to sign up" button: sends the Contact the site's invitation email and remembers the invitation on the Contact.

- Runs when:
  - admin `admin-post.php?action=cic_contact_invite`: the Invite to sign up button in the Account box
  - test `tests/e2e/specs/42-contacts.spec.js`: invite a Contact, and the account connects by invitation
- Calls:
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/helpers.php#cic_flash`
  - `careers-industry-core/inc/helpers.php#cic_flash_back`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `cid, role, _wpnonce`
  - table `cic_invites`: the newest row for the email
- Writes:
  - post-meta `cic_contact_invite`: the invitation row's ID
  - other `contact_invited`: the email
- Sends:
  - email `invite_join`: to the Contact's email, by cic_invite_send, with its existing wording
  - output `a notice`: Invitation sent to {email}. or the reason it wasn't
- Assumes:
  - The nonce is cic_contact_invite_<Contact ID>, and the person must be able to edit the Contact.
  - The role is alumni, employer or community.
  - An email that has an account is refused here, because cic_invite_send returns true without sending to one.
  - cic_invite_send returns no row ID, so the newest row for the email is taken as the one it wrote.

## `cic_contact_told_seen_post`

- Id: `careers-industry-core/inc/relationships/connect.php#cic_contact_told_seen_post`
- Page: `/codebase/careers-industry-core/inc/relationships/connect/#fn-cic_contact_told_seen_post` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/connect.mdx`)

The "Got it" button: staff have seen the Contacts connected by matching email.

- Runs when:
  - admin `admin-post.php?action=cic_contact_told_seen`: Got it on the Contacts list notice
  - test `tests/e2e/specs/42-contacts.spec.js`: Got it clears the notice
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/helpers.php#cic_flash`
  - `careers-industry-core/inc/helpers.php#cic_flash_back`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - option `cic_contact_told`: deleted
