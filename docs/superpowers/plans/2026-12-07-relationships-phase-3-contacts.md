# Relationships phase 3: Contacts. Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A staff-only **Contact** record in `careers-industry-core/inc/relationships/`: a person the program has a relationship with (name, email, phone, LinkedIn, title, current and past Organizations, tags, class year and degree for alumni, address). It is never public. Staff can invite a Contact to sign up. A Contact connects to an account by invitation, by exact email match (automatic, staff told) or by a near match staff confirm. Once connected, its profile fields come from the account and are read-only. Contacts are covered by the privacy export and Erasure, and no current student can be one.

**Architecture:** A private post type `ci_contact` with a private tag taxonomy `ci_contact_tag`. Both are gated by one primitive capability, `cic_manage_relationships`, which a `user_has_cap` filter grants only when `cic_rel_can()` is true. Every Administrator without Manage relationships is therefore refused, as are the REST API, search, feeds and sitemaps. The rules (cleaning fields, class years, past Organizations, near matches, the values that differ at connecting) are pure functions run for real in `dev/checks.php`.

The writers are:
- `cic_contact_save_fields()`, which keeps past Organizations;
- `cic_contact_connect()`, which copies the account's profile into the Contact, keeps differing staff values as a note to review, and logs.

The connection reacts to `set_user_role` (approval and the June conversion both go through it) and to `profile_update`.

**Tech Stack:** PHP (plugin `careers-industry-core`), `dev/checks.php` with `dev/wp_shim.php`, Playwright in Docker (`tests/e2e`), the Learn docs site (`docs/site`).

**Spec:** [`docs/superpowers/specs/2026-12-06-relationships-design.md`](../specs/2026-12-06-relationships-design.md), phase 3, "Contacts" and Global constraints. Progress log: [`2026-12-06-relationships-progress.md`](../specs/2026-12-06-relationships-progress.md) (read phase 2's "For the next phase").

## Global Constraints

Copied verbatim from the brief:

- **Staff-only means staff-only.** Contacts, touchpoints, notes, Relationship, staff tasks, plans, knowledge pages and the saved jobs report are never on a public page, in a feed, in the public REST routes, in search or in an email to anyone but the assigned staff member. Tests check each, not just the screens.
- **Nothing public changes by accident.** Listed, In the Strip, the Employers and Community pages, Expo pages and the job feed look exactly as before for every existing Organization.
- **The person owns their own profile.** Once a Contact is connected to an account, staff can't edit the person's profile fields, and nothing staff-only is shown to them, including in their privacy export of their account (staff notes are the School's record; check `privacy.php`'s existing policy and follow it, flagging any conflict in the pull request).
- **No current students as Contacts**, and no student named in a touchpoint, task or note created by the site itself.
- **Nothing deletes on its own.** Imports, connecting, template updates and repeats never delete a record; deleting stays a deliberate staff action, logged.
- **Follow the repo.** `AGENTS.md`, `CONTEXT.md`'s words, the WordPress coding and security standards (escaped output, sanitized input, nonces on forms), and documentation in the same pull request. No Claude API calls and no new external services.
- **When the code and this brief disagree,** the code is the truth: don't bend the code to the brief. Make a ruling, record it in the ledger and the progress log, and flag it in the pull request for Joey.

This phase's own constraints:

- **Names fixed by this plan.**
  - Files in `careers-industry-core/inc/relationships/`:
    - `contacts.php`: the record, capabilities, rules, readers and writer;
    - `connect.php`: connecting, matching and invitations;
    - `contacts-admin.php`: the staff screens.
  - The module loop in `careers-industry-core.php` becomes `[ 'core', 'relationship', 'contacts', 'connect', 'admin', 'contacts-admin' ]`. Task 1 adds `contacts`, Task 2 `contacts-admin` and Task 3 `connect`, each in this position. Never list a file that doesn't exist yet.
  - Post type `ci_contact`:
    - `public` false, `publicly_queryable` false, `exclude_from_search` true, `show_in_rest` false, `show_in_nav_menus` false, `has_archive` false, `rewrite` false, `query_var` false;
    - `show_ui` true, `show_in_menu` `'cic-collections'`, `supports` `[ 'title' ]`, `delete_with_user` false, `map_meta_cap` true;
    - `capability_type` `[ 'cic_contact', 'cic_contacts' ]`;
    - `capabilities`: every primitive (`edit_posts`, `edit_others_posts`, `edit_private_posts`, `edit_published_posts`, `publish_posts`, `read_private_posts`, `delete_posts`, `delete_others_posts`, `delete_private_posts`, `delete_published_posts`, `create_posts`) is `cic_manage_relationships`;
    - labels: name "Contacts", singular "Contact", `add_new_item` "Add Contact", title placeholder "Name".
  - Taxonomy `ci_contact_tag` on `ci_contact`: `public` false, `publicly_queryable` false, `show_ui` true, `show_in_rest` false, `show_tagcloud` false, `show_in_nav_menus` false, `show_admin_column` true, `rewrite` false, `query_var` false, `hierarchical` false. Every capability (`manage_terms`, `edit_terms`, `delete_terms`, `assign_terms`) is `cic_manage_relationships`. Labels: name "Tags", singular "Tag".
  - `cic_contact_grant_cap( $allcaps, $caps, $args, $user )` on `user_has_cap`: adds `cic_manage_relationships => true` when `cic_rel_can( $user->ID )`. Nothing else grants the capability.
  - Post meta on `ci_contact`. The name is the post title.
    - `cic_contact_email`: lowercased, trimmed, valid or `''`.
    - `cic_contact_phone`: text, at most 40 characters.
    - `cic_contact_linkedin`: an `https://` URL whose host is `linkedin.com` or ends `.linkedin.com`, or `''`.
    - `cic_contact_title`: job title, at most 120 characters.
    - `cic_contact_org`: int, a `ci_org` post ID or `0`.
    - `cic_contact_past_orgs`: a list of `ci_org` IDs, most recent first, no duplicates, never the current one.
    - `cic_contact_class_year`: a four-digit year or `''`.
    - `cic_contact_degree`: a key of `CIC_ACCT_MAJORS` (`gd`, `id`, `other`) or `''`, matching alumni accounts' `cic_alum_program`.
    - `cic_contact_address`: an array with keys `street`, `city`, `region`, `postcode`, `country`, each text of at most 120 characters.
    - `cic_contact_user`: the connected account's user ID; deleted when there is none.
    - `cic_contact_connected`: `[ 'at' => unix time, 'how' => 'invitation'|'email'|'confirmed', 'by' => user ID or 0 ]`.
    - `cic_contact_kept`: a list of `[ 'at' => unix time, 'values' => [ field => [ 'staff' => string, 'account' => string ] ] ]`: staff's values that differed when connecting, "to review".
    - `cic_contact_maybe`: a list of user IDs of near-match accounts waiting for staff.
    - `cic_contact_not`: a list of user IDs staff said aren't this person.
    - `cic_contact_invite`: the `cic_invites` row ID of the last invitation sent from this Contact.
  - Option `cic_contact_told`: a list of Contact IDs connected automatically by email that staff haven't seen yet.
  - Constant `CIC_CONTACT_ACCOUNT_FIELDS = [ 'name', 'email', 'phone', 'title', 'org', 'class_year', 'degree' ]`. These are the profile fields an account owns once connected.
    - `name` comes from `display_name`, `email` from `user_email`, `phone` from `cic_profile()['phone']`, `title` from `cic_title`.
    - `org` comes from `cic_user_org()`, and only when the account has one. Otherwise `org` stays staff's.
    - `class_year` comes from `cic_alum_year` and `degree` from `cic_alum_program`, for alumni accounts only.
    - LinkedIn, address, tags and past Organizations stay staff's.
  - Activity log actions. Each has a post ID as its subject, so each is added to `CIC_LOG_ORG_ACTIONS` (whose comment becomes "actions whose subject is a post ID: an Organization or a Contact"):
    - `contact_connected`: detail `"<Contact name> → <account email> (by invitation|by email|confirmed)"`, label "Contact connected to an account";
    - `contact_invited`: detail the email, label "Contact invited to sign up";
    - `contact_deleted`: detail the name, label "Contact deleted";
    - `contact_erased`: detail `''`, label "Contact erased".
  - The new constant `CIC_LOG_REL_ACTIONS = [ 'org_relationship', 'contact_connected', 'contact_invited', 'contact_deleted', 'contact_erased' ]`. `cic_log_detail()` shows these details only when `cic_rel_can()`, replacing its `org_relationship` special case. The privacy export's activity log skips these rows, replacing its `org_relationship` special case.
  - Nonces:
    - the edit box: `cic_contact_nonce` with action `cic_contact_save`;
    - connect: `cic_contact_connect_<id>`;
    - not this person: `cic_contact_not_<id>`;
    - invite: `cic_contact_invite_<id>`;
    - the told notice: `cic_contact_told`.
  - Admin-post actions: `cic_contact_connect`, `cic_contact_not`, `cic_contact_invite`, `cic_contact_told_seen`.
  - Privacy group `cic-contacts`, label "Contacts".
  - End-to-end spec `tests/e2e/specs/42-contacts.spec.js`. Helper routes are `ci-e2e/v1/contact-*`. Test-made Contacts are marked with meta `cic_e2e_contact`, and `contact-reset` deletes them.
- **Wording fixed by this plan.** These are staff screens; follow `docs/voice.md` for anything else.
  - Edit box "Contact". The field labels are "Email", "Phone", "LinkedIn", "Job title", "Organization" (a select: "None" and then every `ci_org` by title, any status except trash), "Past organizations" (read-only list), "Class year", "Degree" (select: "None" plus `CIC_ACCT_MAJORS` labels), "Street", "City", "State or region", "Postal code" and "Country". Help under Class year: "For alumni. Current students can't be Contacts."
  - When connected, each field in `CIC_CONTACT_ACCOUNT_FIELDS` shows as text, not an input. The box opens with: "Connected to {name}'s account ({email}). Their name, email, phone, job title, class year and degree come from their account and only they can change them."
  - The side box "Account":
    - when connected, "Connected {date}, {by invitation|by email|confirmed by staff}.";
    - otherwise "Not connected." and, when there are near matches, a list of "{name} ({email})", each with the buttons "Connect" and "Not this person";
    - when there's an email and no account has it, a role select (Alumni, Employer Partner, Community Partner, from `CIC_INVITE_ROLE_LABELS` without student) and the button "Invite to sign up";
    - when an account has that email but isn't connected, the line "{email} has an account." instead.
  - The box "To review" appears when `cic_contact_kept` isn't empty. It opens with "These were the Contact's details when it connected to the account, where they differed:", then "{date}: {Field}: {staff value} (account: {account value})" per value.
  - Refusals each refuse the box's save; WordPress still saves the title. They are joined in one error notice:
    - "Class year: use a year no later than {current year}. Current students can't be Contacts.";
    - "Class year: use a four-digit year from 1950.";
    - "Email: that isn't an email address.";
    - "Email: {email} belongs to a student account. Current students can't be Contacts.";
    - "Email: the Contact {name} already has this email.";
    - "LinkedIn: use a linkedin.com address.";
    - "Organization: choose one from the list.".
  - Connect refusals, as `WP_Error` messages shown in the flash:
    - "Students can't be connected to a Contact.";
    - "That account is already connected to the Contact {name}.";
    - "This Contact is already connected to an account.";
    - "That account isn't approved yet.".
  - The Contacts list notice for `cic_contact_told`: "Connected by matching email: {Contact name} ({email})" per Contact, linked to its edit screen, and the button "Got it".
  - List columns: "Name", "Email", "Organization", "Class year", "Tags" (the taxonomy column) and "Account" ("Connected", "To confirm" when `cic_contact_maybe` is non-empty, or "—").
  - Invite results:
    - success: "Invitation sent to {email}.";
    - otherwise the `WP_Error` message from `cic_invite_send()`;
    - and "{email} already has an account." when one exists.
  - Log labels as above.
- **The rules.**
  - A class year is allowed when it is `''`, or an integer from 1950 to `(int) wp_date( 'Y' )`. This is the same window alumni accounts use (`rest.php:470`).
  - A student account is one whose `cic_user_kind()` is `student`, or which is pending with `cic_req_role` `student`. A Contact can't have a student account's email, and a student account can't be connected.
  - Exact match: a Contact's `cic_contact_email` equals the account's `user_email` after `strtolower( trim() )`. The Contact must have no `cic_contact_user`, the account must not be connected to another Contact, must be approved (`cic_user_status() === 'approved'`), must not be a student and must not have `manage_options`. An exact match connects automatically (`how` `email`, by 0), appends the ID to `cic_contact_told` and logs.
  - Exact matching runs:
    - on `set_user_role` (covering approval, the June conversion to alumni and staff role changes);
    - on `profile_update` when the email changed;
    - after a staff save of a Contact's email.
  - By invitation: when an account becomes approved and a Contact's `cic_contact_invite` is the `cic_invites` row whose `user_id` is that account, connect with `how` `invitation`. This is checked before the exact email match.
  - Near match (`cic_contact_is_near()`, pure): an account is a near match when it isn't an exact match and either:
    - the email local parts are equal after removing dots and any `+tag`, while the domains differ; or
    - the names are equal after `mb_strtolower`, trimming and collapsing spaces, and are non-empty; or
    - the whole emails are within `levenshtein` 2.

    The same eligibility as an exact match applies, and user IDs in `cic_contact_not` never match.
  - Near-match candidates are found on the same events as exact matching. From the account side: Contacts without `cic_contact_user` whose email starts with the account's local part, or whose title equals the account's display name. From the Contact side, after a save: approved users found by `get_users( [ 'search' => '*' . local part . '*', 'search_columns' => [ 'user_email' ] ] )` plus those whose `display_name` equals the name. Matches are added to `cic_contact_maybe`. Staff confirm (connect, `how` `confirmed`, by the staff user) or dismiss (add to `cic_contact_not` and remove from `cic_contact_maybe`).
  - Connecting:
    1. Find, for each field in `CIC_CONTACT_ACCOUNT_FIELDS` the account supplies, staff's non-empty value that differs from the account's. Append those to `cic_contact_kept`.
    2. Copy the account's values into the Contact: the title and the meta. When `org` changes this way, the past-Organizations rule applies.
    3. Set `cic_contact_user` and `cic_contact_connected`, clear `cic_contact_maybe`, and log `contact_connected`.

    Connecting never deletes a Contact, a value staff kept, a tag or a past Organization.
  - While connected, `cic_contact_sync( $cid )` copies the account's values again on `profile_update`, on `updated_user_meta`/`added_user_meta` for `cic_title`, `cic_profile`, `cic_org`, `cic_alum_year` and `cic_alum_program`, and on `set_user_role`. The staff save ignores posted values for those fields. A `wp_insert_post_data` filter keeps the stored title of a connected Contact.
  - Past Organizations: when the current Organization changes from A (non-zero) to B, A goes to the front of `cic_contact_past_orgs`, and B and duplicates are removed.
  - When a connected account is deleted (`deleted_user`), its Contact keeps its values and loses `cic_contact_user` and `cic_contact_connected`. The Contact isn't deleted.
  - Deleting a Contact is a staff action in the WordPress list. `before_delete_post` for a `ci_contact` logs `contact_deleted` unless the Erasure is deleting it, in which case `contact_erased` is logged instead.
  - Like phase 2's rules, these run whether the module is on or off. The switch only takes away the capability, and so the screens.
- **Staff-only.**
  - No Contact data is ever in `cic_site_data()`, `cic_me_data()`, the directory, the Alumni page, any `ci/v1` route, `/wp/v2`, search, feeds, sitemaps or any email.
  - The only email this phase sends is the existing `invite_join`, to the person invited, with its existing wording.
- **Privacy** (following `privacy.php`'s policy for the Relationship: staff's record isn't exported).
  - Export of `cic-contacts`: each Contact whose `cic_contact_email` is the email or whose `cic_contact_user` is the account. It contains Name, Email, Phone, LinkedIn, Job title, Organization (title), Past organizations (titles), Class year, Degree (label) and Address. Tags, `cic_contact_kept`, `cic_contact_maybe`, `cic_contact_not`, the invitation and the connection aren't exported.
  - Erasure of `cic-contacts` deletes each such Contact with `wp_delete_post( $id, true )`, logging `contact_erased`. `cic-contacts` isn't added to the `delete_user` erasers (deleting an account doesn't delete its Contact; see the rules).
- Run before every commit:
  - `php dev/checks.php` (summary line, exit 0);
  - `vendor/bin/phpcs`;
  - `node tools/site-text.js --check`, if PHP wording changed;
  - `cd docs/site && npm run build`.

  Run the task's end-to-end tests in `42-contacts` (start Docker with `dockerd &` once, then `npm run e2e:start` from the worktree).
- Every task updates the docs for exactly what it changed:
  - page entries and walkthrough steps under `docs/site/src/content/docs/codebase/`, and facts in `docs/site/src/data/facts/`;
  - then, from `docs/site/`, `node scripts/stamp.mjs <page.mdx>` for each page it touched;
  - and `npm run index && npm run coverage` showing nothing missing, orphan or stale for its files.

  Copy the sibling `inc/relationships/relationship.php` pages for shape. The task reviewer checks this.
- Do not change `VERSION`. Commit messages follow the repository's style (`feat(relationships): …`, `docs: …`).

## Rulings (to go in the progress log)

1. **A Contact is a private post type, `ci_contact`, with a private tag taxonomy.** One primitive capability, `cic_manage_relationships`, is granted only through `cic_rel_can()`. An Administrator without Manage relationships can't open or list Contacts, and nothing is in `/wp/v2`, search, feeds or sitemaps.
2. **Profile fields are the ones an account has:** name, email, phone, job title, class year and degree (alumni), and the Organization (only for a Member). LinkedIn, address, tags and past Organizations have no account field, so they stay staff's after connecting.
3. **Degree is the program (`gd`, `id`, `other`, `CIC_ACCT_MAJORS`),** as alumni accounts store it, so it can come from the account.
4. **A connected Contact keeps a copy of the account's values, updated whenever the account changes.** Lists, search and the export then read one place. The account is the source; staff can't change those fields.
5. **"Staff told" is a notice on the Contacts list and an activity log row, not an email.** The brief allows Contact data in email only to an assigned staff member, and Contacts have none.
6. **Staff's differing values at connecting are kept on the Contact as "To review" (`cic_contact_kept`).** Notes arrive in phase 4, which can move them into notes.
7. **A future class year is one later than the current calendar year,** the window alumni accounts already use (1950 to this year).
8. **A student account is a `student` kind, or a pending account that asked for `student`.** Its email can't be a Contact's, and it can't be connected. After the June conversion to alumni, the exact match runs on `set_user_role`.
9. **Administrators' accounts are never matched or connected:** the Erasure treats Administrators apart, and staff aren't Contacts of their own program.
10. **Deleting an account disconnects its Contact and keeps it** ("nothing deletes on its own"). Only an Erasure by email, or a staff delete, removes a Contact, and both are logged.
11. **Contact log actions join `CIC_LOG_ORG_ACTIONS`** (their subject is a post ID), and a new `CIC_LOG_REL_ACTIONS` hides their details from anyone without the permission and keeps them out of the privacy export. This replaces phase 2's special case for `org_relationship`.
12. **The privacy export of a Contact holds its profile, not staff's record about the person** (tags, values to review, matches, invitations). This follows the policy phase 2 set for the Relationship. Flagged for Joey in the pull request.
13. **Inviting uses `cic_invite_send()` unchanged,** as the signed-in staff member. It returns no row ID, so the Contact stores the newest `cic_invites` row for that email afterwards.
14. **An email can belong to only one Contact,** so matching by email is never ambiguous.
15. **The Contacts screen is WordPress's list and edit screens for the post type,** under Careers & Industry. Phase 4 builds the Relationships page.

## Review Focus

1. **Emails that differ only in case or spaces** (`Ada@Example.com ` on the Contact, `ada@example.com` on the account). Expect: an exact match that connects automatically; a second Contact with `ADA@example.com` refused. Tests in Tasks 1 and 3.
2. **Staff posting the edit form for a connected Contact with changed name, email, phone or class year** (a forged or stale form). Expect: the account's values stay, the title included. LinkedIn and address still save. Tests in Tasks 2 and 3.
3. **A student**: a student account's email typed into a Contact, a near match that is a student, a pending account that asked for student, and the same student after the June conversion (`cic_convert_to_alumni`). Expect: refused, never suggested, never connected, then connected by email once they're alumni. Tests in Tasks 1 and 3.
4. **An account that already has a Contact, or a Contact with an account, meeting a second match** (two Contacts with near-matching emails, an account changing its email to another Contact's). Expect: never two connections either way, nothing overwritten or deleted. Tests in Task 3.
5. **Someone without Manage relationships, or the module off**: an Administrator not given it, an Editor, a student, signed out. Expect: no Contacts menu; `edit.php?post_type=ci_contact` and `post.php?post=<id>&action=edit` refused; nothing from `/wp-json/wp/v2/ci_contact`, `/wp-json/wp/v2/search`, `/?s=<name>`, `/?post_type=ci_contact`, `/?ci_contact_tag=<slug>`, `/feed/?post_type=ci_contact`, `/wp-sitemap.xml`, `GET /ci/v1/directory`, the Alumni page or `cic_site_data()`. Tests in Task 1.

---

## File structure

| File | Change | Responsibility |
|---|---|---|
| `careers-industry-core/inc/relationships/contacts.php` | Create | Post type, taxonomy, capability grant, constants, pure rules, readers, `cic_contact_save_fields()`, delete logging. |
| `careers-industry-core/inc/relationships/contacts-admin.php` | Create | Menu place, list columns, edit boxes and save, the told notice. |
| `careers-industry-core/inc/relationships/connect.php` | Create | Matching, connecting, syncing, disconnecting, the confirm, not-this-person and invite handlers. |
| `careers-industry-core/careers-industry-core.php` | Modify | The module loop. |
| `careers-industry-core/inc/admin-menu.php` | Modify | The Contacts submenu's position in the `$order` list (after Accounts). |
| `careers-industry-core/inc/accounts/core.php` | Modify | `CIC_LOG_ORG_ACTIONS`, `CIC_LOG_REL_ACTIONS`, `cic_log_detail()`, `cic_log_label()`. |
| `careers-industry-core/inc/accounts/admin.php` | Modify | The activity log's Filter list. |
| `careers-industry-core/inc/privacy.php` | Modify | The `cic-contacts` group; the log export skips `CIC_LOG_REL_ACTIONS`. |
| `dev/checks.php` | Modify | Rules run for real; source checks. |
| `tests/e2e/specs/42-contacts.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php` | Create / Modify | End to end, with helper routes. |
| Docs | Modify | Codebase pages and facts, `docs/developing.md`, `docs/editing.md`, `CONTEXT.md` (Contact entry), `tests/e2e/README.md`. |

---

### Task 1: The Contact record, never public

**Model:** most capable (data model).

**Files:**
- Create: `careers-industry-core/inc/relationships/contacts.php`
- Modify: `careers-industry-core/careers-industry-core.php` (loop `[ 'core', 'relationship', 'contacts', 'admin' ]`), `inc/accounts/core.php` (log constants, `cic_log_detail()`, labels), `inc/accounts/admin.php` (Filter list: the four contact actions), `inc/privacy.php` (log export skips `CIC_LOG_REL_ACTIONS`)
- Test: `dev/checks.php`, `tests/e2e/specs/42-contacts.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php`

**Interfaces:**
- Consumes: `cic_rel_can()`, `cic_user_kind()`, `cic_user_status()`, `CIC_ACCT_MAJORS`, `cic_log()`.
- Produces:
  - `cic_contact_register(): void` on `init`: the post type and taxonomy as fixed above.
  - `cic_contact_grant_cap( array $allcaps, array $caps, array $args, $user ): array` on `user_has_cap`.
  - `const CIC_CONTACT_ACCOUNT_FIELDS`.
  - `cic_contact_email_key( string $email ): string`. Pure: `strtolower( trim() )`; `''` when it isn't an email (use `is_email`).
  - `cic_contact_year_ok( string $year, int $now ): string`. Pure: returns `''` when allowed, otherwise the matching Class year refusal text.
  - `cic_contact_past( array $past, int $old, int $new ): array`. Pure: the past-Organizations rule.
  - `cic_contact_clean( array $in, array $locked, int $now ): array`. Pure: returns `[ $fields, $errors ]`. `$in` keys are `email`, `phone`, `linkedin`, `title`, `org`, `class_year`, `degree`, `street`, `city`, `region`, `postcode`, `country`. Keys in `$locked` are left out of `$fields` and never give errors. Address keys come back under `$fields['address']`. It checks shape only; it doesn't do the student-email, duplicate-email or Organization-exists checks.
  - `cic_contact_is_student_user( WP_User|int $u ): bool`.
  - `cic_contact_by_email( string $email, int $except = 0 ): int`: the ID of the Contact (any status but trash) with that `cic_contact_email`, else 0.
  - `cic_contact_for_user( int $uid ): int`.
  - `cic_contact_get( int $cid ): array`: keys `id`, `name`, `email`, `phone`, `linkedin`, `title`, `org`, `past_orgs`, `class_year`, `degree`, `address`, `tags` (names), `user`, `connected`, `kept`, `maybe`, `not`, `invite`. Returns `[]` for anything not a `ci_contact`.
  - `cic_contact_save_fields( int $cid, array $fields ): void`: writes the given cleaned fields' meta. When `org` changes it applies `cic_contact_past()`. It never deletes the post, and only deletes a meta key when its new value is empty.
  - `cic_contact_validate( int $cid, array $fields ): array`: the context checks that need WordPress (student email, another Contact's email, `org` being a `ci_org`), as error strings.
  - `before_delete_post` handler `cic_contact_deleting( int $id ): void`: logs `contact_deleted` (name), or `contact_erased` when `$GLOBALS['cic_contact_erasing']` is set.

- [ ] **Step 1: Write the failing checks** in `dev/checks.php`, a new block "Relationships: Contacts". Lift the pure functions and run them:
  - `cic_contact_email_key`: `' Ada@Example.COM '` → `ada@example.com`; `'nope'` → `''`.
  - `cic_contact_year_ok`, with `$now` 2026: `''` → ok; `'2026'` → ok; `'1950'` → ok; `'2027'` → the "no later than 2026" text; `'1949'` → the four-digit text; `'26'` → the four-digit text; `'abcd'` → the four-digit text.
  - `cic_contact_past`: (`[3]`, 5, 7) → `[5,3]`; (`[5,3]`, 7, 5) → `[7,3]`; (`[]`, 0, 4) → `[]`; (`[4]`, 4, 4) → `[4]`; (`[9]`, 5, 9) → `[5]`.
  - `cic_contact_clean`:
    - a LinkedIn of `http://linkedin.com/in/x`, `https://evil.com/linkedin.com` or `https://notlinkedin.com/in/x` gives the LinkedIn error; `https://www.linkedin.com/in/ada` is kept;
    - an unknown degree gives `''` with no error;
    - phone is cut to 40 characters;
    - `$locked = ['email','class_year']` leaves those out and never errors on them;
    - address keys come back under `address`.
  - Source checks:
    - `ci_contact` is registered with `'public' => false`, `'show_in_rest' => false`, `'exclude_from_search' => true`, `'publicly_queryable' => false`, `'rewrite' => false` and `'query_var' => false`;
    - `cic_contact_grant_cap` calls `cic_rel_can`;
    - `cic_manage_relationships` appears in no other file, apart from the grant and the registration;
    - `CIC_LOG_ORG_ACTIONS` and `CIC_LOG_REL_ACTIONS` list the four contact actions, and labels exist;
    - `cic_log_detail` uses `CIC_LOG_REL_ACTIONS`;
    - `privacy.php`'s log export skips `CIC_LOG_REL_ACTIONS`;
    - `cic_contact` appears in none of `inc/site-data.php`, `inc/accounts/rest.php`, `inc/accounts/directory.php`, `inc/accounts/alumni.php` or `inc/emails.php`;
    - the module loop is in order.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks FAIL, the rest pass.
- [ ] **Step 3: Implement** `contacts.php` and the changes listed.
- [ ] **Step 4: Run** `php dev/checks.php` and `vendor/bin/phpcs`. Expected: pass.
- [ ] **Step 5: End to end.**
  - Add the helper routes:
    - `POST /ci-e2e/v1/contact-reset`: deletes every `cic_e2e_contact` post and its `ci_contact_tag` terms, deletes `cic_contact_told`, and removes `cic_rel_manage` from the admin;
    - `POST /ci-e2e/v1/contact-make`: JSON `{ name, email?, class_year?, org?, tags?, status? }`. It makes a `ci_contact` (default status `publish`), marks it, saves through `cic_contact_save_fields()` and `wp_set_object_terms`, and returns `{ id }`;
    - `GET /ci-e2e/v1/contact?id=`: `cic_contact_get()`.

    Reuse `rel-*` (phase 2) to give the admin Manage relationships.
  - Create `42-contacts.spec.js` (serial; `contact-reset` in `beforeAll` and `afterAll`), with the test "a Contact is on no public page and only staff with Manage relationships see it":
    - Make a Contact "E2E Contact Zebedee" with a tag "e2e-advisory".
    - Signed out: no "Zebedee" on `/?s=Zebedee`, `/?post_type=ci_contact`, `/?ci_contact_tag=e2e-advisory`, `/feed/?post_type=ci_contact` or `/wp-sitemap.xml` (nor any `ci_contact` sitemap). `/wp-json/wp/v2/ci_contact` is 404 and `/wp-json/wp/v2/search?search=Zebedee` is empty.
    - As the student: `GET /wp-json/ci/v1/directory` and the Alumni page don't contain it.
    - As the admin without the permission: no "Contacts" in the admin menu, and `edit.php?post_type=ci_contact` and the Contact's edit URL both show WordPress's "Sorry, you are not allowed" page.
    - As the admin with the permission: the menu has "Contacts", and the list shows the Contact with its tag.
    - With the module off (`cic_rel_on` = `'0'`): refused again.
    - As the Editor: refused.
  - Run `42-contacts`, `41-relationships` and `05-permissions`. Expected: pass.
- [ ] **Step 6: Docs.** Codebase page and facts for `contacts.php`; changed entries for `CIC_LOG_ORG_ACTIONS`, `cic_log_detail`, `cic_log_label`, the activity log screen and the privacy log export; `CONTEXT.md` Contact entry: add "Never public and never in the directory; alumni are Contacts with a class year and degree; no current student can be one." Then stamp, index and coverage.
- [ ] **Step 7: Commit** `feat(relationships): the Contact record`.

### Task 2: The Contacts screens

**Model:** mid-tier.

**Files:**
- Create: `careers-industry-core/inc/relationships/contacts-admin.php`
- Modify: `careers-industry-core/careers-industry-core.php` (loop `[ 'core', 'relationship', 'contacts', 'admin', 'contacts-admin' ]`), `inc/admin-menu.php` (`$order`: `edit.php?post_type=ci_contact` after `cic-accounts`)
- Test: `dev/checks.php`, `tests/e2e/specs/42-contacts.spec.js`

**Interfaces:**
- Consumes: Task 1's readers, `cic_contact_clean()`, `cic_contact_validate()`, `cic_contact_save_fields()`; `cic_flash()`.
- Produces:
  - `cic_contact_boxes( WP_Post $post ): void` on `add_meta_boxes_ci_contact`: adds `cic-contact` "Contact" (normal, high), `cic-contact-account` "Account" (side), and `cic-contact-kept` "To review" (normal, only when there are kept values).
  - `cic_contact_box( WP_Post $post ): void`, `cic_contact_account_box( WP_Post $post ): void`, `cic_contact_kept_box( WP_Post $post ): void`. The Account box prints only the connection state in this task; Task 3 adds near matches and the invite form through the action `cic_contact_account_box_after` (`do_action( 'cic_contact_account_box_after', $post )`).
  - `cic_contact_box_save( int $post_id ): void` on `save_post_ci_contact`, priority 10. It needs the nonce, `current_user_can( 'edit_post', $post_id )`, and neither an autosave nor a revision. `$locked` is `CIC_CONTACT_ACCOUNT_FIELDS` when `cic_contact_user` is set, else `[]`. With any errors from clean or validate, it saves nothing from the box and calls `cic_flash( false, <errors joined with ' '> )`. Otherwise it calls `cic_contact_save_fields()`, then `do_action( 'cic_contact_saved', $post_id )` (Task 3 hooks matching there).
  - `cic_contact_keep_title( array $data, array $postarr ): array` on `wp_insert_post_data`: for a `ci_contact` with `cic_contact_user`, keeps the stored `post_title`.
  - `cic_contact_columns()` / `cic_contact_column()` for the list.
  - `cic_contact_told_notice(): void` on `admin_notices`, on the Contacts list only (`get_current_screen()->id === 'edit-ci_contact'`), when `cic_rel_can()` and `cic_contact_told` isn't empty. Task 3 adds the handler for "Got it".

- [ ] **Step 1: Write the failing checks:**
  - `cic_contact_box_save` checks `cic_contact_nonce`/`cic_contact_save`, `edit_post` and `DOING_AUTOSAVE` before `cic_contact_save_fields`;
  - it passes `CIC_CONTACT_ACCOUNT_FIELDS` as locked when connected;
  - every output in `contacts-admin.php` goes through `esc_html`, `esc_attr`, `esc_url` or `selected()` (no `echo $` of a raw variable);
  - `$order` has `edit.php?post_type=ci_contact` after `cic-accounts`;
  - the module loop is in order.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL.
- [ ] **Step 3: Implement** with the wording in Global Constraints.
- [ ] **Step 4: Run** checks and phpcs. Expected: pass.
- [ ] **Step 5: End to end** in `42`.
  - "staff add and edit a Contact" (the admin with the permission):
    - Add Contact with every field, saved through the form. The stored values (`contact`) match, with the email lowercased.
    - Changing the Organization from A to B shows A under "Past organizations".
    - Tags are added in the Tags box.
  - "the screen refuses a future class year, a bad LinkedIn, a duplicate email and a student's email":
    - each refusal shows its text and stores nothing from the box;
    - the student is `USERS.student`'s email;
    - the duplicate is another Contact's email in different case.
  - A test that a connected Contact's fields are read-only comes in Task 3.
  - Run `42-contacts`. Expected: pass.
- [ ] **Step 6: Docs.** Page and facts for `contacts-admin.php`, and the `admin-menu.php` entry. Stamp, index, coverage.
- [ ] **Step 7: Commit** `feat(relationships): the Contacts screens`.

### Task 3: Connecting a Contact and an account

**Model:** most capable (the person-owns-their-profile rule).

**Files:**
- Create: `careers-industry-core/inc/relationships/connect.php`
- Modify: `careers-industry-core/careers-industry-core.php` (loop `[ 'core', 'relationship', 'contacts', 'connect', 'admin', 'contacts-admin' ]`), `contacts-admin.php` (the near-match list on `cic_contact_account_box_after`, the "Got it" button posting `cic_contact_told_seen`)
- Test: `dev/checks.php`, `tests/e2e/specs/42-contacts.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php`

**Interfaces:**
- Consumes: Task 1 and Task 2.
- Produces:
  - `cic_contact_account_values( WP_User $u ): array`: the `CIC_CONTACT_ACCOUNT_FIELDS` the account supplies (see Global Constraints). `org` is present only when `cic_user_org()` is non-zero. `class_year` and `degree` are present only for `alumni`.
  - `cic_contact_differs( array $staff, array $account ): array`. Pure: `[ field => [ 'staff' => …, 'account' => … ] ]` for fields where staff's value is non-empty and differs from the account's (strings compared trimmed; `email` case-insensitive).
  - `cic_contact_is_near( array $c, array $a ): bool`. Pure: `$c` and `$a` each have `name` and `email`; the near-match rule.
  - `cic_contact_can_connect( int $cid, WP_User $u ): true|WP_Error`: the eligibility rule with the refusal texts.
  - `cic_contact_connect( int $cid, int $uid, string $how, int $by = 0 ): true|WP_Error`: the connecting rule. `$by` is the logged actor (`cic_log( 'contact_connected', $cid, …, $by )`).
  - `cic_contact_sync( int $cid ): void`, and the account hooks that call it for a connected account.
  - `cic_contact_match_account( int $uid ): void`: invitation, then exact, then near (adds to `cic_contact_maybe`), on `set_user_role` and on `profile_update` when the email changed.
  - `cic_contact_match_contact( int $cid ): void`: on `cic_contact_saved`; exact, then near.
  - `cic_contact_user_deleted( int $uid ): void` on `deleted_user`.
  - Admin-post handlers `cic_contact_connect_post()`, `cic_contact_not_post()` and `cic_contact_told_seen_post()`. Each checks its nonce and `current_user_can( 'edit_post', $cid )` (or `cic_rel_can()` for told-seen), then calls `cic_flash()` and `cic_flash_back()`.

- [ ] **Step 1: Write the failing checks:**
  - `cic_contact_differs`:
    - staff `{name: 'Ada L', email: 'ada@x.com', phone: ''}` against account `{name: 'Ada Lovelace', email: 'ADA@x.com', phone: '555'}` gives only `name`;
    - an empty staff value never appears;
    - a field the account doesn't supply never appears.
  - `cic_contact_is_near`:
    - `a.da+cic@gmail.com` / `ada@illinois.edu` → true (dots and tag);
    - same name, different emails → true;
    - `ada@exmaple.com` / `ada@example.com` → true (distance 2);
    - `bob@x.com` / `ada@y.com` with different names → false;
    - equal emails → false (that's exact);
    - empty names don't count as equal.
  - Source checks:
    - `cic_contact_connect` calls `cic_contact_can_connect` before any write, and never calls `wp_delete_post` or `delete_post_meta( …, 'cic_contact_kept'`;
    - `cic_contact_can_connect` calls `cic_contact_is_student_user` and checks `manage_options`;
    - `cic_contact_match_account` is hooked on `set_user_role` and `profile_update`;
    - the handlers check their nonces before `cic_contact_connect`;
    - `cic_contact_user_deleted` doesn't call `wp_delete_post`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** checks and phpcs. Expected: pass.
- [ ] **Step 5: End to end.**
  - Helper routes:
    - `POST /ci-e2e/v1/contact-account`: `{ email, name, kind: 'alumni'|'employer'|'student', status?: 'approved'|'pending', req_role?, class_year?, program?, title?, phone? }`. It makes a user marked `cic_e2e_contact`, applying the role last so `set_user_role` runs as approval does, and returns `{ id }`;
    - `POST /ci-e2e/v1/contact-convert` `{ id }`: sets the account's confirmed personal email and calls `cic_convert_to_alumni()`;
    - `POST /ci-e2e/v1/contact-profile` `{ id, title?, phone?, email? }`: updates as the profile route would, through `update_user_meta` and `wp_update_user`;
    - `POST /ci-e2e/v1/contact-delete-user` `{ id }`.

    `contact-reset` also deletes the `cic_e2e_contact` users.
  - Tests in `42`:
    - "an exact email match connects automatically and staff are told". A Contact `E2E.Ada@example.com ` with name "Ada Staff" and phone "111" meets an approved alumni account `e2e.ada@example.com` named "Ada Lovelace" with phone "222". The Contact is connected (`how` `email`). Its name and phone are the account's. "To review" lists Name "Ada Staff" (account "Ada Lovelace") and Phone "111". The Contacts list shows the told notice; "Got it" clears it. The activity log shows "Contact connected to an account".
    - "connecting shows the person nothing staff-only". Signed in as the connected account (`contact-account` also sets a password; sign in with `formLogin`), `GET /wp-json/ci/v1/me`, the account's dashboard HTML and the mail catcher contain none of "Ada Staff", "111", the tag or "To review", and no email was sent to the account because of connecting.
    - "after connecting, profile fields are the account's and read-only". The edit screen shows the connected line and no inputs for name, email, phone, title, class year or degree. A forged post (the `/nonce` helper, as spec 41's `postOrgForm()`) of a new name, phone and class year changes nothing, while LinkedIn and city are saved. The account changes its title through `contact-profile`, and the Contact shows the new title.
    - "a near match waits for staff to confirm". A Contact `ada.l@gmail.com` and an account `adal+work@gmail.com` (approved employer) give the Contact "To confirm" in the list and the account in the Account box. "Not this person" removes it and it doesn't come back on a later `profile_update`. A second near account confirmed with "Connect" is connected (`how` `confirmed`).
    - "a student never becomes a Contact". A student account with the Contact's email isn't connected or suggested; nor is a pending account with `req_role` student. After `contact-convert` it is connected by email.
    - "one Contact, one account". An account already connected that changes its email to another Contact's email stays with its first Contact, and the other Contact stays unconnected.
    - "deleting the account keeps the Contact". After `contact-delete-user`, the Contact still exists, with its values, unconnected.
  - Run `42-contacts`, `41-relationships`, `33-alumni` (or whichever spec covers the conversion; find it with `grep -ln convert tests/e2e/specs`) and `05-permissions`. Expected: pass.
- [ ] **Step 6: Docs.** Page and facts for `connect.php`; the Account box changes in the `contacts-admin.php` entry. Stamp, index, coverage.
- [ ] **Step 7: Commit** `feat(relationships): connect Contacts and accounts`.

### Task 4: Invite from a Contact

**Model:** mid-tier.

**Files:**
- Modify: `careers-industry-core/inc/relationships/connect.php` (the handler, and connection by invitation in `cic_contact_match_account()` if Task 3 left only a stub), `contacts-admin.php` (the invite form on `cic_contact_account_box_after`)
- Test: `dev/checks.php`, `tests/e2e/specs/42-contacts.spec.js`

**Interfaces:**
- Consumes: `cic_invite_send( $from_uid, $email, $role, $note = '' ): true|WP_Error` (`inc/accounts/invites.php`); `cic_acct_tables()['invites']`; `CIC_INVITE_ROLE_LABELS`.
- Produces:
  - `cic_contact_invite_post(): void` (admin-post `cic_contact_invite`). It checks the nonce `cic_contact_invite_<id>` and `edit_post`, and refuses when the Contact has an account or the email has one. The role must be `alumni`, `employer` or `community`. It calls `cic_invite_send( get_current_user_id(), email, role )`. On `true`, it stores the newest invites row ID for that email in `cic_contact_invite` and logs `contact_invited`. It flashes the result.
  - `cic_contact_for_invite( int $uid ): int`: the Contact whose `cic_contact_invite` is the invites row with that `user_id`, else 0.

- [ ] **Step 1: Write the failing checks:**
  - the handler checks the nonce before `cic_invite_send`;
  - the role is limited to the three;
  - `cic_contact_match_account` calls `cic_contact_for_invite` before the email match.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** checks and phpcs. Expected: pass.
- [ ] **Step 5: End to end** "invite a Contact, and the account connects by invitation":
  1. The admin with the permission presses "Invite to sign up" as Alumni on a Contact with class year 2019 and email `e2e.invitee@example.com`.
  2. The flash says "Invitation sent to …".
  3. The mail catcher (`waitForMail` in `helpers.js`) has the `invite_join` email to that address, and only that one: no other email mentions the Contact.
  4. Follow the join link and sign up as spec 32/external join tests do (reuse their helper; find it with `grep -ln "invite=" tests/e2e/specs`).
  5. Approve the account (the admin's Accounts › Pending, or `cic_acct_decide` through an existing helper route).
  6. The Contact is connected with `how` `invitation`.

  A Contact whose email already has an account shows "{email} has an account." and no invite form. Run `42-contacts` and the invites spec. Expected: pass.
- [ ] **Step 6: Docs.** Entries for the handler and `cic_contact_for_invite`; `invites.php`'s page gains a "Used by" line for Contacts if its page lists callers. Stamp, index, coverage.
- [ ] **Step 7: Commit** `feat(relationships): invite a Contact to sign up`.

### Task 5: Contacts in the privacy export and Erasure

**Model:** mid-tier.

**Files:**
- Modify: `careers-industry-core/inc/privacy.php` (`cic_priv_groups()`: the `cic-contacts` group)
- Test: `dev/checks.php`, `tests/e2e/specs/42-contacts.spec.js`, `tests/e2e/mu-plugins/ci-e2e.php`

**Interfaces:**
- Consumes: `cic_contact_get()`, `cic_contact_by_email()`, `cic_contact_for_user()`.
- Produces: the group `cic-contacts` with `export( $email, $u )` and `erase( $email, $u, $must )`. Erase sets `$GLOBALS['cic_contact_erasing'] = true` around `wp_delete_post( $id, true )`, and returns `removed` true when it deleted any.

- [ ] **Step 1: Write the failing checks:**
  - `cic-contacts` is in `cic_priv_groups()` (the existing "every exporter can be erased" check covers it);
  - its export names none of `cic_contact_kept`, `cic_contact_maybe`, `cic_contact_not`, `cic_contact_invite` or `ci_contact_tag`;
  - its erase calls `wp_delete_post` with `true`;
  - the `delete_user` eraser list doesn't include `cic-contacts`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** checks and phpcs. Expected: pass.
- [ ] **Step 5: End to end.**
  - Helper routes: `POST /ci-e2e/v1/contact-privacy` `{ email, what: 'export'|'erase' }` runs the `cic-contacts` exporter or eraser callback from `wp_privacy_personal_data_exporters`/`_erasers` with page 1, and returns its result.
  - Tests:
    - "the export holds the Contact's profile, not staff's record". A Contact with tags and a kept value exports Name, Email, Organization and Class year, and no tag or "To review" text.
    - "an Erasure by email removes the Contact". After `erase`, `contact` returns `[]`, the activity log shows "Contact erased" with no name, and a second Contact with another email is untouched.
    - "a connected Contact is erased through its account's email". This covers a Contact whose own email differs from the account's.
  - Run `42-contacts` and the privacy spec (find it with `grep -ln privacy tests/e2e/specs`). Expected: pass.
- [ ] **Step 6: Docs.** The `cic_priv_groups` entry and its walkthrough; the privacy policy text says Export and Erase cover everything above, so check that `wp_add_privacy_policy_content`'s text (l.1184+) still describes it, and add "Contacts staff keep about you" to its list if it lists groups. Stamp, index, coverage.
- [ ] **Step 7: Commit** `feat(relationships): Contacts in the privacy export and Erasure`.

### Task 6: Documentation close-out and the full run

**Model:** mid-tier.

- [ ] **Step 1:** `cd docs/site && npm run index && npm run coverage` until nothing is missing, orphan or stale.
- [ ] **Step 2: Prose sweep** (AGENTS.md step 3).
  - Sweep for every changed function (`cic_log_detail`, `cic_log_label`, `CIC_LOG_ORG_ACTIONS`, `cic_priv_groups`, the activity log screen, `cic_admin_menu` order) and for the behaviours: Contacts, connecting, staff told, To review, invitations from a Contact, privacy. Cover overviews, other entries, tours, lessons, quizzes, `docs/*.md`, the READMEs and `CONTEXT.md`.
  - Add to `docs/developing.md` a section "### Contacts (relationships phase 3)": files, post type, taxonomy, capability, meta keys, option, rules, log actions, spec 42 and its helper routes.
  - Add to `docs/editing.md` a staff section "Contacts": where they are, who sees them, connecting and To review, inviting, and that students can't be Contacts.
  - Add a line for the Contacts files to `careers-industry-core/README.md`, and `42-contacts` to `tests/e2e/README.md`.
- [ ] **Step 3:** `npm run agents`, and commit `docs/agents/`. `npm run check` passes.
- [ ] **Step 4:** Run `php dev/checks.php`, `vendor/bin/phpcs`, `node tools/site-text.js --check`, `python3 tools/patterns.py --check`, `node tools/prune-sections.js --check`, and the full end-to-end suite (`npm run e2e`). Expected: all pass; report any failure with its output.
- [ ] **Step 5: Commit** `docs: close out relationships phase 3`.
