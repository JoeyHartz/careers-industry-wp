# careers-industry-core/inc/expo/returns.php

Return Invitations for the next Illinois Design Expo. Who is invited from the Expo before, sending them once, the early window for invited organizations, opting out, and the staff section that shows and sends them.

A Return Invitation is an email that invites the people of last year's Expo to this year's. This file does four things with them:

Page: `/codebase/careers-industry-core/inc/expo/returns/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Documented: 21. With facts: 21.

## `cic_expo_previous`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_previous`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_previous` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Finds the Expo a new one's Return Invitations come from: the latest one before it that was Published or is Past.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_all`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_previous_of`
- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
- Reads:
  - table `wp_cic_expo_expos`: every Expo, through `cic_expo_all`
- Assumes:
  - Only a `published` or `past` Expo can be the one before; a draft or cancelled one is skipped.

## `cic_expo_previous_of`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_previous_of`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_previous_of` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

From a list of Expos, picks the latest one that starts before the given Expo and is `published` or `past`. A draft or cancelled Expo is skipped.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks (`previous: …`)
- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_previous`
- Assumes:
  - PURE. Each Expo has `id`, `start_ts` and `status`.
  - Expos are ordered by start, then by ID, so two with the same start are ordered by ID.

## `cic_expo_view_url`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_view_url`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_view_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Gives the address of one of the Expo's pages, like For partners or For students, falling back to the Expo page.

- Calls:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_vars`
- Reads:
  - option `ci_pages`: the theme's page IDs by name, set in `careers-industry/inc/pages.php`
  - post `page`: whether that page is published, and its address
- Assumes:
  - A missing or unpublished page falls back to the Expo page, which is empty when that page is missing too.

## `cic_expo_optout_link`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_optout_link`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_optout_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Makes the opt-out link written in each Return Invitation: the My Expo page with the person's ID and a signature.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_sign`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_my_page_url`
- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_vars`
- Assumes:
  - The signature is of `expo-optout|<uid>`, the same text `cic_expo_optout_find` checks, and never expires.

## `cic_expo_optout_rest_url`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_optout_rest_url`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_optout_rest_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Makes the same opt-out as an address of the REST API, for the email's one-click unsubscribe header.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_sign`
- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`
- Assumes:
  - The address is `ci/v1/expo/optout` with `u` and `sig`; a POST to it without `on` opts out, as a mail app's one-click unsubscribe does.

## `cic_expo_invites_on`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_invites_on`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_invites_on` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Says whether a person still wants Return Invitations: yes, unless they opted out.

- Runs when:
  - rest `POST /ci/v1/me/expo-invites`: for the `out` it answers
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_optout_view`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_set_invites`
- Reads:
  - user-meta `cic_expo_no_invites`: when set, the time they opted out

## `cic_expo_set_invites`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_set_invites`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_set_invites` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Turns a person's Return Invitations on or off, and writes a line in the site's log when that changes anything.

- Runs when:
  - rest `POST /ci/v1/expo/optout`: from the signed link or a mail app's one-click unsubscribe; `on=1` turns them back on
  - rest `POST /ci/v1/me/expo-invites`: from the account page: `{ out }`
- Calls:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_invites_on`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_expo_no_invites`: through `cic_expo_invites_on`, to skip a choice already made
- Writes:
  - user-meta `cic_expo_no_invites`: set to `time()` to opt out, deleted to opt back in
  - table `wp_cic_log`: `expo_optout`, only when the choice changes

## `cic_expo_optout_view`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_optout_view`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_optout_view` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Gives what the opt-out page shows: the person's email, hidden but for its first letter and its domain, and whether they are opted out.

- Runs when:
  - rest `GET /ci/v1/expo/optout`: what the opt-out page shows
  - rest `POST /ci/v1/expo/optout`: what it shows after the change
- Calls:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_invites_on`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `users`: the account's `user_email`
  - user-meta `cic_expo_no_invites`: through `cic_expo_invites_on`
- Assumes:
  - The email is masked to its first letter, `•••` and everything from its last `@`; an address with no `@` gives an empty string.

## `cic_expo_optout_find`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_optout_find`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_optout_find` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Checks a signed opt-out link and gives the person it is for, or the same refusal whatever was wrong with it.

- Runs when:
  - rest `GET /ci/v1/expo/optout`: first, to check the link
  - rest `POST /ci/v1/expo/optout`: first, to check the link
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_verify`
  - `careers-industry-core/inc/helpers.php#cic_rate_ok`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `users`: whether the account exists
  - transient `cic_rl_expo_optout_bad_<ip hash>`: bad links from this connection, through `cic_rate_ok`
- Writes:
  - transient `cic_rl_expo_optout_bad_<ip hash>`: one more bad link, for an hour, through `cic_rate_ok`
- Sends:
  - response `WP_Error cic_expo_optout_bad 403 or cic_expo_slow 429`: or the account ID
- Assumes:
  - A good link is never limited; only bad ones count, 30 an hour per connection.
  - A missing account and a wrong signature get the same 403.

## `cic_expo_return_group_label`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_return_group_label`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_return_group_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Gives a group's name as staff read it, one or many: "Exhibitor" or "Exhibitors", "alum" or "alumni".

- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_admin_returns`
- Assumes:
  - PURE. An unknown group comes back as it is.

## `cic_expo_return_member`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_return_member`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_return_member` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Says whether an account is an approved current Member of an organization: linked to it now, and a partner the Expo's rules would let register for it.

- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_can`
- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
- Reads:
  - user-meta `cic_org`: the account's organization, through `cic_user_org`
  - other `users`: the account's role and status, through `cic_expo_can`
- Assumes:
  - An approved current Member is linked to the organization now and gets `''` or `closed` from `cic_expo_can`.

## `cic_expo_return_sent_counts`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_return_sent_counts`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_return_sent_counts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Counts how many Return Invitations went to each group for one Expo.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
- Reads:
  - table `wp_cic_expo_returns`: this Expo's rows, counted by `grp`
- Assumes:
  - Every group in `CIC_EXPO_RETURN_GROUPS` is in the answer, 0 when nobody was in it.

## `cic_expo_return_list`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_return_list` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Works out who gets a Return Invitation for this Expo, by group, and which organizations that exhibited last time have no Member left to invite. Once they were sent, it gives only the counts.

- Runs when:
  - test `dev/checks.php`: its source is read by the checks (`P8: …`)
- Calls:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_sent_counts`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_previous`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_members`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_member`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reps`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_return_group`
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_invites_on`
- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_admin_returns`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`
- Reads:
  - table `wp_cic_expo_returns`: counts by group once sent, through `cic_expo_return_sent_counts`
  - table `wp_cic_expo_expos`: every Expo, through `cic_expo_previous`
  - table `wp_cic_expo_regs`: the Expo before's `confirmed` registrations; unless sent, this Expo's `pending`, `confirmed` and `withdraw_req` organizations
  - table `wp_cic_expo_attendees`: unless sent, the Expo before's `attending` people with their kind, and this Expo's
  - table `wp_cic_expo_reps`: the Representatives of an organization with no Member left, through `cic_expo_reps`
  - other `users`: the Members (through `cic_org_members`, up to 500 each) and Expo Attendees, read together with `cache_users`; each one's `display_name`, `user_email`, kind and status
  - user-meta `cic_org, cic_expo_no_invites`: each person's organization now, and whether they opted out
  - post `ci_org`: organization names, through `cic_expo_org_name`
- Assumes:
  - Once `settings.returns_sent` is set, `people` is empty and only `sent` and `orgs_empty` are filled.
  - A Member who was also an Expo Attendee is listed once, as an Exhibitor.
  - People are sorted by group order, then lowercase name, then ID; organizations by name, ignoring case.

## `cic_expo_return_refusal`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_return_refusal`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_return_refusal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Says why Return Invitations can't be sent for this Expo now, or nothing when they can.

- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_admin_returns`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`
- Sends:
  - response `WP_Error cic_expo_none 404, cic_expo_returns_sent 409 or cic_expo_not_open 409`: or `null` when sending is allowed
- Assumes:
  - Sending is allowed only for a `published` Expo that isn't over, with `settings.returns_sent` unset.

## `cic_expo_return_send`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_return_send` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Sends the Return Invitations, once: under the Expo's lock it works the list out again, keeps the ticked people still on it, and in one transaction writes a row for each, queues each email, and records that they were sent.

- Runs when:
  - test `dev/checks.php`: its source is read by the checks (`Q5: …`, `P1: …`)
- Calls:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_refusal`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_vars`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_optout_rest_url`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_save`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_do_returns_send`
- Reads:
  - table `wp_cic_expo_expos`: the Expo, before the lock and again under it
  - other `the list of people`: worked out again under the lock, through `cic_expo_return_list`
  - other `users`: each invited person's account, for the email
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked` (`cic_lock`, waiting up to 10 seconds)
  - table `wp_cic_expo_returns`: this Expo's leftover rows deleted before the transaction; one row per invited person inside it; the rows it made deleted again if it fails
  - table `wp_cic_mailq`: one `expo_return_invite` per person, through `cic_email_queue`, inside the transaction
  - table `wp_cic_expo_expos`: `settings.returns_sent` set to now, through `cic_expo_save`, last before the commit
  - transient `cic_expo_front`: deleted by `cic_expo_save` and again in the `finally` through `cic_expo_front_bust`
  - table `wp_cic_log`: `expo_returns_failed` after a rollback, or `expo_returns_sent` with the count
- Sends:
  - email `expo_return_invite`: the Return Invitation, to each ticked person still on the list, queued with a `List-Unsubscribe` address (`unsubscribe`)
  - response `WP_Error cic_expo_none 404, cic_expo_returns_sent 409, cic_expo_not_open 409, cic_expo_returns_none 400 or 409, cic_expo_returns_failed 500, or cic_expo_busy 503`: or how many were invited
- Assumes:
  - It runs at most once per Expo: `returns_sent` is checked again under the lock.
  - Rows, emails and `returns_sent` are one transaction: on any failure nothing is claimed and staff can send again.
  - Never call it holding the reviews lock.

Known quirks:

- **comment-mismatch, open** (`expo-returns-header-says-after-lock`, found batch 2 (Expo)): The file header says the Return Invitation emails go through the mail queue after the lock. The code queues them inside the locked step, within the transaction.

  Evidence: careers-industry-core/inc/expo/returns.php:9: "the emails go through the mail queue after the lock". returns.php:339-347 calls cic_email_queue inside the cic_expo_locked closure, before cic_expo_save and COMMIT. The function's own docblock (271-275) and the dev/checks.php check Q5 (2813, "Return Invitations are queued under the lock") describe the code as it is.
- **question, open** (`expo-returns-fallback-leaves-mail`, found batch 2 (Expo)): Without transactions, the fallback deletes only the `wp_cic_expo_returns` rows it made. Emails already queued in `wp_cic_mailq` would stay if that table doesn't roll back either.

  This matters only when the tables don't support transactions (MyISAM, for example). In that case, a failure after some emails were queued would leave those emails to be sent while `returns_sent` stays unset. The failure could be one email that couldn't be queued, or `cic_expo_save` failing. A retry would then send them again.

  Evidence: careers-industry-core/inc/expo/returns.php:353-357: after ROLLBACK, if ( $made ) deletes only the returns rows, by ID (the comment says "for a table without transactions"). The mail queued by cic_email_queue (342, which inserts into wp_cic_mailq through cic_mailq_add in accounts/core.php:440) gets no matching clean-up.

## `cic_expo_return_vars`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_return_vars`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_return_vars` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Fills in the words of one person's Return Invitation: their first name, the Expo, when and where, a button for their group, and the opt-out link.

- Calls:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_attend_vars`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_view_url`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_optout_link`
- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`
- Reads:
  - user-meta `first_name`: else the account's `display_name`
  - option `ci_pages`: the button's page, through `cic_expo_view_url`
- Assumes:
  - An Exhibitor gets `Register a table` on `expo-partners`, a student `Sign up to attend` on `expo-students`, and anyone else `Sign up to attend` on `expo`.

## `cic_expo_org_invited`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_org_invited`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_org_invited` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Says whether an organization was sent a Return Invitation as an Exhibitor for this Expo.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_early_on`
- Reads:
  - table `wp_cic_expo_returns`: this Expo's `exhibitor` rows for the organization, counted

## `cic_expo_early_on`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_early_on`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_early_on` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Says whether the early window keeps this organization from registering now: the window is on, and the organization wasn't invited.

- Runs when:
  - rest `GET /ci/v1/expo/me`: from the route callback, to set `can` to `early`
- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_early_blocks`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_org_invited`
- Called by:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
- Reads:
  - table `wp_cic_expo_returns`: only while the window is on, through `cic_expo_org_invited`
- Assumes:
  - The window is on from `settings.early_from` up to, not including, `settings.early_to`.

## `cic_expo_do_returns_send`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_do_returns_send`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_do_returns_send` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Runs staff's Send and gives back the message they see: how many went, or why none did.

- Calls:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_send`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Assumes:
  - The caller has checked the nonce and that the person is staff.

## `cic_expo_returns_button`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_returns_button`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_returns_button` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Writes the Send button's words: "Send 12 Return Invitations", or "Send 1 Return Invitation".

- Called by:
  - `careers-industry-core/inc/expo/returns.php#cic_expo_admin_returns`
- Assumes:
  - PURE. `careers-industry-core/assets/admin.js` writes the same words as boxes are ticked.

## `cic_expo_admin_returns`

- Id: `careers-industry-core/inc/expo/returns.php#cic_expo_admin_returns`
- Page: `/codebase/careers-industry-core/inc/expo/returns/#fn-cic_expo_admin_returns` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/returns.mdx`)

Draws the Return Invitations section of an Expo's staff screen: a warning about the early window, who would be invited by group with a box each and Send, or, once sent, when and how many, and the organizations with no Member left.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_group_label`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_refusal`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_returns_button`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
- Reads:
  - other `the list of people`: through `cic_expo_return_list`
  - post `ci_org`: each organization's edit link (`get_edit_post_link`)
- Sends:
  - output `the Return Invitations section`: the early-window warning, the groups with a ticked `u[]` box each and Send in the form `expo-returns-form`, or when and how many were sent; and the organizations with no Members left
- Assumes:
  - `careers-industry-core/assets/admin.js` finds `expo-returns-form`, `data-cic-ret-all` and `data-cic-ret-send`.
