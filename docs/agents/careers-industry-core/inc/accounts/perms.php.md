# careers-industry-core/inc/accounts/perms.php

What each group of accounts may do, set by staff in Settings › Permissions, with changes for one person, around safeguards that stay fixed in code.

Each account on the site belongs to a group: Faculty, Employer Partners, Community Partners, Alumni or Students. This file decides what each group may do, such as sign up for Events, post jobs, see the student directory or invite others. Staff change those choices on a screen, Settings › Permissions, and can give one person more or less than their group on that person's own page.

Page: `/codebase/careers-industry-core/inc/accounts/perms/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/perms.mdx`)

Documented: 10. With facts: 10.

## `cic_perm_features`

- Id: `careers-industry-core/inc/accounts/perms.php#cic_perm_features`
- Page: `/codebase/careers-industry-core/inc/accounts/perms/#fn-cic_perm_features` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/perms.mdx`)

The list of features staff can switch on and off: each one's name, its description, which groups have it at first, and which groups can never have it.

- Called by:
  - `careers-industry-core/inc/accounts/perms.php#cic_account_perms_section`
  - `careers-industry-core/inc/accounts/perms.php#cic_accounts_perms`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_defaults`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_diff`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_locked`
  - `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`
- Assumes:
  - PURE. Eleven features, each `[ label, description, groups that have it by default, groups it can never be given to ]`. Only `directory` has a group it can never be given to: `student`.

## `cic_perm_defaults`

- Id: `careers-industry-core/inc/accounts/perms.php#cic_perm_defaults`
- Page: `/codebase/careers-industry-core/inc/accounts/perms/#fn-cic_perm_defaults` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/perms.mdx`)

Works out the starting permissions: for every group and feature, whether the group has it before staff change anything.

- Calls:
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_features`
- Called by:
  - `careers-industry-core/inc/accounts/perms.php#cic_perms`
- Assumes:
  - PURE. One true or false for every group in `CIC_PERM_GROUPS` and every feature, from each feature's default groups. It does not apply the locks.

## `cic_perm_locked`

- Id: `careers-industry-core/inc/accounts/perms.php#cic_perm_locked`
- Page: `/codebase/careers-industry-core/inc/accounts/perms/#fn-cic_perm_locked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/perms.mdx`)

Says whether a group can never be given a feature. Today that is only Students and the student directory, and any feature that doesn't exist.

- Calls:
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_features`
- Called by:
  - `careers-industry-core/inc/accounts/perms.php#cic_account_perms_section`
  - `careers-industry-core/inc/accounts/perms.php#cic_accounts_perms`
  - `careers-industry-core/inc/accounts/perms.php#cic_can`
  - `careers-industry-core/inc/accounts/perms.php#cic_perms`
  - `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`
- Assumes:
  - PURE. An unknown feature counts as locked, so nobody can be given it.

## `cic_perms`

- Id: `careers-industry-core/inc/accounts/perms.php#cic_perms`
- Page: `/codebase/careers-industry-core/inc/accounts/perms/#fn-cic_perms` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/perms.mdx`)

Reads the permissions as they are now: the defaults, with staff's saved choices on top, and every locked pair switched off.

- Calls:
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_defaults`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_locked`
- Called by:
  - `careers-industry-core/inc/accounts/perms.php#cic_account_perms_section`
  - `careers-industry-core/inc/accounts/perms.php#cic_accounts_perms`
  - `careers-industry-core/inc/accounts/perms.php#cic_can`
  - `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`
- Reads:
  - option `cic_perms`: staff's saved choices, by group and feature
- Assumes:
  - A saved choice wins over the default; a locked pair is always false, whatever is saved; a pair with no saved choice keeps the default.

## `cic_perm_overrides`

- Id: `careers-industry-core/inc/accounts/perms.php#cic_perm_overrides`
- Page: `/codebase/careers-industry-core/inc/accounts/perms/#fn-cic_perm_overrides` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/perms.mdx`)

Reads one person's own permissions: the features staff allowed or refused for them alone.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
- Called by:
  - `careers-industry-core/inc/accounts/perms.php#cic_account_perms_section`
  - `careers-industry-core/inc/accounts/perms.php#cic_accounts_perms`
  - `careers-industry-core/inc/accounts/perms.php#cic_can`
  - `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`
- Reads:
  - user-meta `cic_perm_over`: feature => 1 (allowed) or 0 (not allowed); anything that isn't an array reads as no overrides

## `cic_can`

- Id: `careers-industry-core/inc/accounts/perms.php#cic_can`
- Page: `/codebase/careers-industry-core/inc/accounts/perms/#fn-cic_can` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/perms.mdx`)

Says whether one person may use one feature right now. Administrators always may; nobody may before approval; otherwise their own permission wins, then their group's.

- Runs when:
  - filter `user_has_cap`: the closure in this file (priority 20) that decides the capabilities in `CIC_CAP_FEATURES` for anyone without `manage_options`
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: a per-person "Don’t allow" for the student directory takes the Expo's attending students away from one Member
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_is_admin_user`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_locked`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_overrides`
  - `careers-industry-core/inc/accounts/perms.php#cic_perms`
  - `careers-industry-core/inc/accounts/orgs.php#cic_is_alum_employer`
- Called by:
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_roles_for`
  - `careers-industry-core/inc/accounts/orgs.php#cic_can_submit`
  - `careers-industry-core/inc/accounts/perms.php#cic_account_perms_section`
  - `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/accounts/signin.php#cic_me_front`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_add_locked`
- Reads:
  - user-meta `wp_capabilities`: the account's role, through `cic_user_kind`
  - user-meta `cic_status`: through `cic_user_status`, for an account with the Pending role
  - user-meta `cic_perm_over`
  - option `cic_perms`
  - user-meta `cic_emp_req`: for an alum, through `cic_is_alum_employer`: whether their request to be an Employer Partner was approved
- Assumes:
  - Takes a user ID or a `WP_User`. Administrators always can; nobody can before approval; a locked feature is refused before any override is read.
  - A per-person override wins over the group. An alum approved as an Employer Partner gets `job`, `project` and `invite_employer` from the Employer Partners column instead of the Alumni one.

Known quirks:

- **question, open** (`alum-employer-features-from-employer-column`, found batch 3 (Accounts)): An alum approved as an Employer Partner takes job, project and invite_employer only from the Employer Partners column, so switching one on for Alumni but off for Employer Partners takes it away from them alone.

  The comment ("unless switched off for Employer Partners") matches the code, but the screen's "also get" reads as an addition to what alumni have. With Post jobs on for Alumni and off for Employer Partners, every alum can post jobs except those approved as Employer Partners.

  Evidence: careers-industry-core/inc/accounts/perms.php:93-95 returns `! empty( $p['employer'][ $feature ] )` without looking at `$p['alumni']`; perms.php:227 tells staff these alumni "also get" the features when on for Employer Partners; perms.php:39 (the comment).

## `cic_perm_diff`

- Id: `careers-industry-core/inc/accounts/perms.php#cic_perm_diff`
- Page: `/codebase/careers-industry-core/inc/accounts/perms/#fn-cic_perm_diff` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/perms.mdx`)

Writes a change to the group permissions as a short line for the activity log, like `Alumni: Post jobs on; Students: Sign up for events off`.

- Calls:
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_features`
- Called by:
  - `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`
- Assumes:
  - PURE. Lists each pair in `$after` that differs from `$before` as "Group: Feature on|off", joined with "; "; an empty string when nothing changed.

## `cic_perms_actions`

- Id: `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`
- Page: `/codebase/careers-industry-core/inc/accounts/perms/#fn-cic_perms_actions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/perms.mdx`)

Handles the two permissions forms: saving or resetting the group permissions, and saving one person's own permissions. It logs each change and hands back a message for staff.

- Runs when:
  - call `careers-industry-core/inc/admin-menu.php`: the `admin_init` code, for any form sent by someone with `manage_options`; it flashes the answer and redirects back
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: saves one Member's "See the student directory" as Don’t allow, then as Group default (`user`)
- Calls:
  - `careers-industry-core/inc/accounts/perms.php#cic_perms`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_diff`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_features`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_locked`
  - `careers-industry-core/inc/accounts/core.php#cic_is_admin_user`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_overrides`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
- Reads:
  - request `cic_perms_do`: `reset`, `save` or `user`
  - request `_wpnonce`: checked against `cic_perms_do`
  - request `perm`: `save`: `perm[group][feature]`, read only as ticked or not
  - request `user, over`: `user`: the account, and `over[feature]` as `allow`, `deny` or empty
  - option `cic_perms`: before and after, for the log
  - user-meta `cic_perm_over`: `user`: the overrides before, for the log
- Writes:
  - option `cic_perms`: `reset`: deleted. `save`: every unlocked pair, true or false, not autoloaded
  - user-meta `cic_perm_over`: `user`: the new overrides, saved even when empty
  - table `wp_cic_log`: `permissions` (a reset always; a save when something changed) or `permissions_user` (when something changed)
- Sends:
  - response `a message for staff`: "Permissions reset to the defaults.", "Saved. Changes take effect right away.", "Saved this person’s permissions." or "No changes."; an empty string when the form wasn't this one or the account is missing or an Administrator
- Assumes:
  - `check_admin_referer` stops the request with WordPress's "link has expired" page when the nonce is wrong.
  - `user` stores whatever `allow`/`deny` values arrive, for any feature, including one locked for the person's group; `cic_can` ignores a locked one.

## `cic_accounts_perms`

- Id: `careers-industry-core/inc/accounts/perms.php#cic_accounts_perms`
- Page: `/codebase/careers-industry-core/inc/accounts/perms/#fn-cic_accounts_perms` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/perms.mdx`)

Draws Settings › Permissions: a table of every feature against every group with a box to tick, the safeguards that can't change, and the people who have permissions of their own.

- Runs when:
  - admin `Careers & Industry › Settings, Permissions tab`: the `perms` tab of `cic_settings_hub` in admin-menu.php
  - test `tests/e2e/specs/06-admin.spec.js`: opens every Settings tab
- Calls:
  - `careers-industry-core/inc/accounts/perms.php#cic_perms`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_features`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_locked`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_overrides`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_settings_hub`
- Reads:
  - option `cic_perms`
  - user-meta `cic_perm_over`: up to 200 accounts that have the key, then only those with at least one override
- Sends:
  - output `the Permissions tab`: the table of groups and features with the `cic_perms_do` nonce, Save and Reset buttons, the fixed safeguards, and the people with their own permissions
- Assumes:
  - Its caller has checked `manage_options`; the form's answer is handled by `cic_perms_actions`.

Known quirks:

- **bug, open** (`perm-overrides-list-capped-200`, found batch 3 (Accounts)): "People with their own permissions" can leave people out: it reads only 200 accounts that have the key cic_perm_over, and the key is saved even when a person has no overrides.

  Every account whose Permissions section was ever saved keeps the key, even with nothing set. Once more than 200 accounts have it, the query returns 200 of them (ordered by login) and the filter can drop the ones with real overrides from the list on Settings › Permissions. Deleting the key when `$o` is empty, or querying for a non-empty value, would avoid it.

  Evidence: careers-industry-core/inc/accounts/perms.php:197 `update_user_meta( $uid, 'cic_perm_over', $o )` runs on every per-person save, also when `$o` is empty; perms.php:234-241 `get_users( [ 'meta_key' => 'cic_perm_over', 'meta_compare' => 'EXISTS', 'number' => 200 ] )` then filters out empty ones.

## `cic_account_perms_section`

- Id: `careers-industry-core/inc/accounts/perms.php#cic_account_perms_section`
- Page: `/codebase/careers-industry-core/inc/accounts/perms/#fn-cic_account_perms_section` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/perms.mdx`)

Draws the Permissions section of one person's page in Accounts: for each feature, a choice of "Group default", "Allow" or "Don't allow", and whether the person can use it now.

- Runs when:
  - test `tests/e2e/specs/26-expo-attendees.spec.js`: uses the `over[directory]` select on an account's page
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_overrides`
  - `careers-industry-core/inc/accounts/perms.php#cic_perms`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_features`
  - `careers-industry-core/inc/accounts/perms.php#cic_perm_locked`
  - `careers-industry-core/inc/accounts/perms.php#cic_can`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
- Reads:
  - user-meta `cic_perm_over`
  - option `cic_perms`
- Sends:
  - output `Permissions section`: one row per unlocked feature: a Group default / Allow / Don’t allow select, and whether the person can now
- Assumes:
  - Prints nothing for an Administrator, a Pending account or an account with no role this file knows.
