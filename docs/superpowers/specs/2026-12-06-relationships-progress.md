# Relationships build: progress log

The handoff between sessions building [the relationships brief](2026-12-06-relationships-design.md). Each session adds one entry at the end when it finishes, or when it stops early. Read the whole log before planning.

Each entry has:

- **Phase and date**, and the pull request (draft or ready).
- **Shipped:** what the phase built, in a few lines.
- **Rulings:** every ruling from the session's ledger, as written there.
- **Parked or left over:** findings parked at the review cap, and anything unfinished.
- **For the next phase:** names, routes, keys or patterns the next session should reuse.

## Entries

### Phase 1: Pay on submitted jobs (2026-12-06)

**Pull request:** [JoeyHartz/careers-industry-wp#56](https://github.com/JoeyHartz/careers-industry-wp/pull/56) (ready, not merged; `VERSION` unchanged). Plan: [`2026-12-06-relationships-phase-1-pay.md`](../plans/2026-12-06-relationships-phase-1-pay.md). Branch `claude/eloquent-fermat-vjbkfy`.

**Shipped:**

- Pay is required on jobs sent through the site. The partner form and `POST /ci/v1/me/jobs` need a minimum ("Pay from", `payMin`), an optional maximum ("Pay to", `payMax`), a period ("Paid", `payPeriod`: `hour` or `year`) and benefits ("Benefits", `benefits`, at most 200 characters). Each missing or wrong field gets its own message, in the browser and in the 400's `data.fields`.
- The rules are two pure functions in `careers-industry-core/inc/accounts/submissions.php`: `cic_pay_fields( array $in, bool $required )` returns `[ $fields, $errors ]`, and `cic_pay_text( $min, $max, $period )` gives the pay line (`$24–28/hr`, `$60,000–75,000/yr`).
- New jobs store `cic_pay_min`, `cic_pay_max`, `cic_pay_period` and `cic_benefits`, mapped by the constant `CIC_JOB_PAY_META`. The old free-text `cic_pay` stays for jobs from before.
- `cic_job_data()` gives `payMin`, `payMax`, `payPeriod`, `benefits` and a `pay` line. The feed (`GET /ci/v1/jobs`) adds `pay_min`, `pay_max` (numbers or `null`), `pay_period` and `benefits` to partner jobs.
- The job drawer shows a BENEFITS row after PAY.
- In the review queue, staff edit the four fields (`e_pay_min`, `e_pay_max`, `e_pay_period`, `e_benefits`). A bad value refuses the approval with a message naming each bad box, and nothing is saved. A job from before can be approved with pay left blank, and its old pay shows in "Pay (as submitted)" (`e_pay`).
- Tests: checks in `dev/checks.php`, and the end-to-end spec `40-job-pay` with the helper routes `job-pay-old`, `job-pay-approve` and `job-pay-reset`. Docs: Codebase pages and facts, the "Pay on submitted jobs" section in `docs/developing.md`, and `docs/agents/`.

**Rulings:**

1. Benefits are required, like pay and period: the brief lists them as part of required pay. A partner with none writes "None".
2. Partner jobs keep a `pay` string in `cic_job_data()` and the feed, made by `cic_pay_text()`. The structured `pay_min`, `pay_max`, `pay_period` and `benefits` are added beside it, so cards, the drawer and feed readers work unchanged. If only structured fields are wanted, that is a small feed change.
3. Old jobs keep their free-text `cic_pay`, which is used only when a job has no `cic_pay_min`. In the feed their new keys are `null` or `""`.
4. In review:
   - Pay and period must stay on a job that has the new pay.
   - A job from before may stay blank, with the old `e_pay` shown, or be filled in and then checked.
   - A failed check refuses the approval.
   - Declining ignores pay edits.
   - The refusal names every bad box ("Pay from: …"), joined in one message. This last point was added after the final review.
5. Numbers: `$`, commas and spaces are ignored. Up to two decimals are allowed. The figure must be above 0 and at most 10,000,000. Dollars only.
6. The privacy export lists the new keys through its existing `cic_*` dump ("Pay min", "Pay max", "Pay period", "Benefits"). `privacy.php` is unchanged, following its policy.
7. No email changes: no job email showed pay before.
8. The work was built in a worktree branch, `relationships-phase-1-pay`, and pushed to the session's branch `claude/eloquent-fermat-vjbkfy`, because that branch was checked out in the main checkout, which the isolated session may not touch.
9. In the plan's Task 2, an end-to-end helper route `job-pay-approve` calls `cic_sub_decide( id, true, '', [] )`, because the queue UI came in Task 3.
10. PHPCS's WordPress standards weren't registered in this container's `vendor/`, so `installed_paths` was set locally with `phpcs --config-set`. This affects only this environment, not CI.
11. `job-pay-reset` also deletes test jobs by the title prefix "E2E job pay ", to clean up leftovers from failed runs. Test-only.
12. The review queue's period select has the aria-label "Paid", the plan's form label, since the plan named none for it.
13. The mapping from pay names to meta keys is one constant, `CIC_JOB_PAY_META`, shared by the route and `cic_sub_decide()`.
14. Faculty must give pay too. `cic_job_fields()` applies to every job sent through the site, and `cic_can( …, 'job' )` includes faculty. The brief says "jobs partners submit". The cost: a faculty member forwarding a posting must give pay and benefits. This can be narrowed later.
15. When an approval is refused, the staff's other typed edits on that card are lost, because the queue redraws from the stored job. This is left as a follow-up: it is staff-only and rare, and the message says what to fix.
16. Some minor test findings are left as they are, triaged by the final review as not affecting users:
    - the order check in `cic_sub_decide()` covers only the status write and `wp_update_post`;
    - spec 40's `queued` helper puts a title straight into a CSS selector;
    - the drawer's `<b>` assertion can't test escaping, because the server strips tags first.
    (Checks for leading zeros and a trailing point were added.)
17. After repeated local runs, `11-admin-workflow` "advising requests can be filtered and searched" failed: it expects at most 2 rows and got 4. The likely cause is rows left on the one local test site. It passed in the full four-shard run, and the fix touches no advising code. CI runs it on a fresh site.

**Parked or left over:**

- The lost-edits follow-up (ruling 15).
- Partners still don't see pay in their own Jobs list in the account. It never showed pay, and the brief didn't ask for it.
- The cached `cic_jobsub_public` list can lack the new keys for up to an hour after the release. It is cleared by any job change.

**For the next phase:**

- Phase 2 doesn't build on this one. Phase 9's saved jobs report can read pay through `cic_job_data()` (`payMin`, `payMax`, `payPeriod`, `benefits`, `pay`). Never read `cic_pay` directly.
- End-to-end on this container: the Docker daemon isn't running at start. Start it with `dockerd &`, then run `npm run e2e:start` from the worktree; the stack mounts the worktree it was started from.
- Running every shard on one site works (588 passed), but repeated runs leave rows that some specs count.
- Run `vendor/bin/phpcs --config-set installed_paths ../../wp-coding-standards/wpcs,../../phpcsstandards/phpcsutils,../../phpcsstandards/phpcsextra` once if `phpcs -i` doesn't list WordPress.
- Pattern to reuse: put a feature's rules in pure functions in the module file and run them for real in `dev/checks.php` with `lift()`. Give the e2e spec its own seed and reset routes in `tests/e2e/mu-plugins/ci-e2e.php`, with a meta mark for cleanup.

### Phase 2: Organizations and the relationships module (2026-12-06)

**Pull request:** [JoeyHartz/careers-industry-wp#57](https://github.com/JoeyHartz/careers-industry-wp/pull/57) (ready, not merged; `VERSION` unchanged). Plan: [`2026-12-06-relationships-phase-2-organizations.md`](../plans/2026-12-06-relationships-phase-2-organizations.md). Built in the worktree branch `worktree-relationships-phase-2-organizations` and pushed to the session's branch `claude/focused-hopper-vwflqd`.

**Shipped:**

- The module `careers-industry-core/inc/relationships/`, loaded after `accounts/`:
  - `core.php`: `cic_rel_on()`, `cic_rel_can( $uid = 0 )`, `cic_rel_set_permission()`, `cic_rel_role_changed()`.
  - `relationship.php`: `CIC_REL_VALUES`, `cic_rel_resolve()`, `cic_rel_clean_choice()`, `cic_org_relationship()`, `cic_org_is_prospect()`, `cic_rel_set()`, the meta hooks, `cic_rel_default` and `cic_rel_upgrade()`.
  - `admin.php`: the Settings › Relationships tab, the Settings › Permissions section, and the "Relationship" box and its save.
- The switch is the option `cic_rel_on` (on by default; `'0'` is off). The permission is the user meta `cic_rel_manage` (`'1'`).
- The Relationship is the post meta `cic_relationship` on `ci_org`. The upgrade flag is the option `cic_rel_v`.
- Log actions: `rel_switch`, `rel_permission`, `rel_upgrade` and `org_relationship` (detail `Name: old → new`; listed in `CIC_LOG_ORG_ACTIONS`). The detail shows only through `cic_log_detail()` to people with the permission, and the privacy export leaves those rows out.
- Prospects are skipped in:
  - `cic_org_public_lists()` (Employers, Community, the strip and site data);
  - the Industry loop in `pathway-pages.php`;
  - `cic_expo_exhibitors()`;
  - the Representative label in `cic_expo_program_front()`.
- The Relationship column in Accounts › Organizations. The activity log's Filter list offers the four new actions.
- `cic_log()` doesn't ask who is signed in when the actor is 0, so the upgrade can log at `plugins_loaded`.
- Domain words in `CONTEXT.md`: Organization, Relationship, Prospect, Contact, Touchpoint, Staff task, Event plan and Plan template, plus the narrowed Partner Organization. "Partner Organization" meaning every Organization is gone from code, tests, READMEs, `docs/*.md` (except ADR 0004 and the dated audit) and the docs site. Doc links for any Organization go to `/domain-words/#organization`.
- The visitor message `not_partner` reads "Table registration is for employers and community organizations." The `ci_org` labels are "Organizations" and "Organization".
- Tests: `dev/checks.php` (1908 checks); the end-to-end spec `41-relationships` with the helper routes `rel-reset`, `rel-state`, `rel-org`, `rel-level`, `rel-link`, `rel-upgrade`, `rel-mark`, `rel-set`, `rel-reg` and `rel-role`. Docs: Codebase pages and facts; "Relationships module (phase 2)" in `docs/developing.md`; "Relationship and Prospects" in `docs/editing.md`; `docs/agents/`.

**Rulings:**

1. The switch is an option, `cic_rel_on`, on a new Settings › Relationships tab, on by default. No module had a switch before. Nobody sees anything until given the permission.
2. The switch hides the module's screens, not its data rules. Partner from a Partnership level, Prospect → Engaged and the Prospect filter on public pages run either way, so turning the module off can never make a Prospect public.
3. Manage relationships is its own user meta, `cic_rel_manage`, outside `cic_can()`.
   - `cic_can()` says yes to every Administrator, and staff are Administrators, so it can't express a permission Administrators don't get.
   - Only Administrators can hold it: `cic_rel_can()` also needs `manage_options`.
   - Any Administrator can give it, including to themselves.
   - Erasure keeps it, like `cic_perm_over`.
   - Losing `manage_options` removes it, added after the final review.
4. Leaving Partner goes to Engaged. Staff can then choose Dormant. Removing the level and choosing Dormant in the same save leaves Dormant: the box saves first, against the level about to be saved.
5. Partnership level is for employers only (unchanged), so a community Organization can't be Partner.
6. A Member joining a Prospect makes it Engaged however the link is made (approval, an Employer Partner request, staff changing an account's Organization, the old-list move), by a hook on the `cic_org` user meta. This happens at approval or link, not at sign-up. A Dormant Organization stays Dormant.
7. A Prospect can't have Members: staff can't choose Prospect for an Organization with Members. With ruling 6, this keeps Prospects out of every path derived from a Member.
8. Listed and In the Strip stay as staff set them on a Prospect. The public paths skip Prospects, so moving one to Engaged shows it as staff left it.
9. Relationship changes are logged (`org_relationship`). Only people with the permission see the detail, which names the Organization.
10. The rename keeps file names and URLs (`32-partner-orgs`, ADR 0004, the dated audit). The account-kind links on four theme pages point at `#member`.
11. The visitor message for table registration changed to "Table registration is for employers and community organizations.", since it is about the account's kind, not the Partnership level.
12. The Task 1 loop loaded only `core` and `admin`, and Task 2 inserted `relationship`. A loop that names a missing file would stop PHP with a fatal error.
13. The Permissions intro says "checked", not "ticked", following `docs/voice.md`.
14. The plan went straight to execution without the plan-review pause, because the brief says a session runs its whole phase without check-ins. Joey reviews the plan in the pull request instead.
15. The privacy export leaves `org_relationship` rows out entirely, not just their detail. A blank row still told a staffer that an Organization had been a Prospect. The brief's staff-only constraint names the privacy export.
16. From Task 6 on, implementers ran the docs site's `npm run build` before committing. Task 4 had broken two links unnoticed; Task 5 fixed them.
17. Event plan and Plan template are two `CONTEXT.md` entries, because the domain-words parser can't read `**A** / **B**:`.
18. A reviewer suggested Table Registration should say "Partner Organization". This was rejected: registering needs no Partnership level.
19. The final review's fix wave also covered three smaller items:
    - demotion clears the permission;
    - the log filter lists the new actions;
    - an end-to-end test posts a level and a Relationship together.
20. Some minor findings were triaged by the final review and left as they are:
    - an Organization made in code logs `none → engaged`, and one given a level straight away logs two rows;
    - two first requests at once could each log one `rel_upgrade` row (the writes are idempotent);
    - some checks match source text;
    - the `prospects` block of `dev/checks.php` leaves its stand-in functions and `$GLOBALS['__post_status']` defined;
    - the `rel-*` routes are open (test mu-plugin only);
    - "Organization … organization" casing in a sentence follows `CONTEXT.md`.

**Parked or left over:**

- `cic_rel_manage` is global user meta while role hooks are per site. Only a multisite install would notice; this site is single-site.
- `cic_rel_box_save()` repeats the main save's level rule (employer and `CIC_ORG_LEVELS`). The two are identical today; a shared helper would stop drift.
- The `rel-role` route's comment is muddled (test-only).
- Older lines in `docs/editing.md` still say "tick".
- In one combined run, spec 39 failed once on "My interests and the directory link names…". It passed alone and in the full run.

**For the next phase:**

- Ask `cic_rel_can()` for anything staff-only, never `cic_can()` or `current_user_can( 'manage_options' )` alone. Use `cic_rel_on()` only to hide screens, and keep data rules running when the module is off.
- Change a Relationship only through `cic_rel_set()`, which logs and clears caches. Read it through `cic_org_relationship()` or `cic_org_is_prospect()`.
- A new public path that names an Organization must skip Prospects with `if ( cic_org_is_prospect( $id ) ) { continue; }`. Spec 41's "a Prospect is on no public page" is the place to add its check.
- A new log action shown to staff goes through `cic_log_detail()`. One whose subject is an Organization goes in `CIC_LOG_ORG_ACTIONS`, and its label in `cic_log_label()`.
- Contacts (phase 3) are a new word already in `CONTEXT.md`. Member's Avoid line now separates Member (an account) from Contact (the staff record).
- Settings › Relationships is the tab for later phases' settings. The Permissions section is `cic_rel_perm_section()`.
- End-to-end on this container: start Docker with `dockerd &`, then run `npm run e2e:start` from the worktree. The full suite takes about 23 minutes; specs share one site, so clean up what you make. Run the docs site's `npm run build` before each commit.

### Phase 3: Contacts (2026-12-07)

**Pull request:** [JoeyHartz/careers-industry-wp#58](https://github.com/JoeyHartz/careers-industry-wp/pull/58) (ready, not merged; `VERSION` unchanged). Plan: [`2026-12-07-relationships-phase-3-contacts.md`](../plans/2026-12-07-relationships-phase-3-contacts.md). Built in the worktree branch `worktree-relationships-phase-3-contacts` and pushed to the session's branch `claude/elegant-johnson-k000cv`.

**Shipped:**

- Three new files in `careers-industry-core/inc/relationships/`. The module loop is now `[ 'core', 'relationship', 'contacts', 'connect', 'admin', 'contacts-admin' ]`.
  - `contacts.php`: the record and its rules.
  - `connect.php`: matching, connecting, syncing and invitations.
  - `contacts-admin.php`: the staff screens.
- The record is the post type `ci_contact`, and its Tags are the taxonomy `ci_contact_tag`. Both are private, with `can_export` false.
  - One capability, `cic_manage_relationships`, opens them. Only `cic_contact_grant_cap()` grants it, on `user_has_cap`, when `cic_rel_can()` is true.
  - The name is the post title. Post meta: `cic_contact_email`, `_phone`, `_linkedin`, `_title`, `_org`, `_past_orgs`, `_class_year`, `_degree` (a `CIC_ACCT_MAJORS` key), `_address` (array), `_user`, `_connected`, `_kept`, `_maybe`, `_not` and `_invite`.
  - The option `cic_contact_told` lists Contacts connected by email that staff haven't seen.
- The rules are pure functions run for real in `dev/checks.php`:
  - `cic_contact_email_key()`, `cic_contact_year_ok()` (1950 to this year), `cic_contact_past()` and `cic_contact_clean()`;
  - `cic_contact_differs()` and `cic_contact_is_near()`.
- Readers: `cic_contact_get()`, `cic_contact_by_email( $email, $except, $trashed )`, `cic_contact_for_user()`, and `cic_contact_ids_for_user()` (every status). The writer is `cic_contact_save_fields()`, which keeps past Organizations.
- Connecting:
  - `cic_contact_can_connect()` checks eligibility, then `cic_contact_connect()` connects. Values that differed go to `cic_contact_kept`.
  - `cic_contact_sync()` copies the account's values. `cic_contact_locked()` names the fields the account supplies.
  - Matching runs in `cic_contact_match_account()` (invitation, then exact, then near) and `cic_contact_match_contact()`. The hooks are on `set_user_role`, `profile_update`, the user meta changes and `cic_contact_saved`.
  - `cic_contact_disconnect()` runs on `delete_user` and `deleted_user`, and when an account gains `manage_options`.
- Staff screens are under Careers & Industry › Contacts and Tags:
  - the boxes "Contact", "Account" and "To review";
  - list columns;
  - the told notice;
  - admin-post handlers `cic_contact_connect`, `cic_contact_not`, `cic_contact_told_seen` and `cic_contact_invite`.
- The privacy group `cic-contacts` exports and erases by the Contact's email or connected account, Trash included. It isn't in the `delete_user` erasers.
- Log actions `contact_connected`, `contact_invited`, `contact_deleted` and `contact_erased`. All four are in `CIC_LOG_ORG_ACTIONS` (subject a post ID) and in the new `CIC_LOG_REL_ACTIONS`, which hides details without the permission and keeps rows out of the privacy export. It replaces phase 2's `org_relationship` special case.
- `cic_contact_keep_trash` refuses cron deletes of Contacts (WordPress's Trash emptying), except `auto-draft`s. The uninstall wipe removes the new type and taxonomy.
- Tests:
  - `dev/checks.php`: 2115 checks.
  - End-to-end spec `42-contacts` (17 tests), with helper routes `contact-reset`, `contact-make`, `contact-org`, `contact-account`, `contact-convert`, `contact-profile`, `contact-meta`, `contact-delete-user`, `contact-join-approve` and `contact-privacy`.
- Docs:
  - Codebase pages and facts;
  - "Relationships: Contacts (phase 3)" in `docs/developing.md`, with Known limits;
  - "Contacts" in `docs/editing.md`;
  - the READMEs;
  - the `CONTEXT.md` Contact entry;
  - `docs/agents/`.

**Rulings:**

1. A Contact is a private post type, `ci_contact`, with a private tag taxonomy. One primitive capability, `cic_manage_relationships`, is granted only through `cic_rel_can()`. It also covers `read`, so no signed-in account can read a published Contact.
2. Profile fields are the ones an account has:
   - name, email, phone and job title;
   - class year and degree, for alumni;
   - the Organization, for a Member.

   Only the fields the account actually supplies are locked (`cic_contact_locked()`). LinkedIn, address, tags and past Organizations stay staff's.
3. Degree is the program (`gd`, `id`, `other`), as alumni accounts store it.
4. A connected Contact keeps a copy of the account's values, updated whenever the account changes, including removed values (`deleted_user_meta`). A `wp_insert_post_data` filter keeps a connected Contact's title from staff posts, and the sync bypasses it.
5. "Staff told" is a notice on the Contacts list and an activity log row, not an email. Contacts have no assigned staff member.
6. Staff values that differed at connecting are kept on the Contact as "To review" (`cic_contact_kept`). Phase 4's notes can take them over.
7. A future class year is one later than the current calendar year, the window alumni accounts use (1950 to this year).
8. A student account is a `student` kind, or a pending account that asked for `student`. Its email can't be a Contact's, and it can't be connected. After the June conversion, matching runs on `set_user_role`.
9. Administrators' accounts are never matched or connected. A connected account that becomes an Administrator is disconnected, and the Contact and its values are kept.
10. Deleting an account disconnects its Contact and keeps it. The disconnect runs on `delete_user`, before the account's meta goes, so its values aren't emptied. Only an Erasure or a staff delete removes a Contact, and both are logged. Disconnects aren't logged.
11. Contact log actions join `CIC_LOG_ORG_ACTIONS`. The new `CIC_LOG_REL_ACTIONS` hides their details and keeps them out of the privacy export. Every Administrator still sees the rows' label, time and actor (phase 2's pattern).
12. The export of a Contact holds its profile (including staff-entered LinkedIn, address and past Organizations), not staff's record about the person: tags, values to review, matches and invitations. Flagged for Joey.
13. Inviting uses `cic_invite_send()` unchanged, as the signed-in staff member. The Contact stores the newest `cic_invites` row for that email. A concurrent invite to the same email by someone else could be stored instead.
14. An email can belong to only one Contact. The check includes the Trash.
15. The Contacts screens are WordPress's list and edit screens under Careers & Industry. Phase 4 builds the Relationships page.
16. The plan went straight to execution without a plan-review pause, as phase 2 did. Joey reviews the plan in the pull request.
17. Staff refusal texts use the curly apostrophe (can’t), as every other staff string does.
18. The uninstall wipe removes `ci_contact` and `ci_contact_tag`, because an existing check requires every post type to be wiped.
19. Spec 42 gives the admin Manage relationships through Settings › Permissions.
20. The directory check runs as a viewer who has the directory and asserts a 200 first. A student's request was refused, so it proved nothing.
21. Trashed Contacts aren't removed by WordPress's daily Trash emptying (`cic_contact_keep_trash`), so staff empty the Trash themselves. Unsaved `auto-draft`s are still cleaned up.
22. The check that only two files name the capability allows `admin-menu.php`, because the Tags submenu needs it.
23. `contact-reset` also deletes Contacts named "E2E Contact…" and the Organizations `contact-org` makes. Test-only.
24. The Tags submenu sits right after Contacts. The told notice's "Got it" form posts to a handler added in Task 3. The Organization select lists every Organization not in the Trash, Prospects included.
25. A stored Organization that is now in the Trash stays selectable as "{title} (in the trash)", so a staff save doesn't clear it.
26. Near matches ignore the domain. Equal local parts after removing dots and a `+tag` are near, and so are equal names and emails within two edits. The plan's own example contradicted "while the domains differ".
27. The account-side near search compares every unconnected Contact in PHP, because a prefix query missed dotted, tagged and mistyped emails. The cost grows with the number of Contacts; it is noted in Known limits.
28. When a connected account changes its email to another Contact's, the connected Contact follows the account. Two Contacts then share an email, and staff can't save the other one until they change it. The person owns their profile. Flagged.
29. Wording the plan didn't fix was added, such as "Administrators can’t be connected to a Contact." and some flash texts.
30. A Contact in the Trash still holds its account. Connecting a second Contact is refused, and deleting the account disconnects trashed Contacts too.
31. `cic_invite_send()`'s own refusals ("Someone already invited that person today.", the daily limit) are shown as they are. Inviting is also refused for a connected Contact and for one with no email.
32. No spec followed an invite link, so the invitation test reads the token from the `invite_join` email and posts it to `ci/v1/auth/join`.
33. The privacy export and Erasure find Contacts of any status, Trash included, by their own email or their connected account.
34. The privacy policy guide got a "Contacts." paragraph, because it has no list of groups.
35. The final review's six small fixes went in one wave:
    - auto-drafts can be cleaned up;
    - the duplicate-email check counts the Trash;
    - the wipe text names Contacts;
    - the `docs/editing.md` log wording;
    - a Known limits line;
    - the told list drops deleted Contacts, and an empty notice isn't shown.
36. The final review set these aside, and so did this session. Each is unchanged:
    - a connected account later becoming a student, which has no flow;
    - a student's personal email typed into a Contact, which isn't caught, because students are known only by their account email (flagged);
    - Administrators' emails skip Erasure, which is existing policy;
    - the kses title rewrite on sync, which is harmless.
37. Minor findings were triaged by the final review as safe to ship and left as they are:
    - the refusal test doesn't prove a valid field in the same save stays unsaved;
    - there's no lock against a truly concurrent double connect;
    - the connect nonce isn't bound to the suggested account (eligibility is still checked);
    - the Contact-side search is capped at 50 per term, and name equality doesn't collapse spaces in SQL;
    - the forged-post test could also post email, title, Organization and degree;
    - the export shows empty titles for deleted past Organizations;
    - the erasing flag isn't reset on an exception;
    - multisite super admins bypass the grant (single-site install);
    - a staff-deleted Contact's name stays in its log row until the 90-day cleanup.
38. The full end-to-end run after the final fixes had 4 failures:
    - `07-accessibility` ×2, contrast on an `/events/` card;
    - `15-convert`;
    - `22-portfolio-reviews`, series dates.

    On a freshly built test site those specs pass, 69 of 69. The causes are rows left by earlier runs on the shared site, and the branch changes no theme, Events or review code. The run before the final fixes passed 615.

**Parked or left over:**

- The minor findings in ruling 37, and the Known limits in `docs/developing.md`.
- Docker on this container: a `run_in_background` daemon is killed at its time limit, and the test site is lost with it. Start it detached instead: `setsid -f sh -c 'dockerd > <log> 2>&1'`. The flag `--log-file` doesn't exist.

**For the next phase:**

- Phase 4 (touchpoints and the Relationships page):
  - Read Contacts through `cic_contact_get()` and change them through `cic_contact_save_fields()`. Never write a connected Contact's locked fields; check `cic_contact_locked()`.
  - The Account box has the action `cic_contact_account_box_after`, and a staff save fires `cic_contact_saved`.
  - `cic_contact_kept` ("To review") is waiting to become notes.
- Every new staff-only screen or route should check `current_user_can( 'cic_manage_relationships' )` (or `cic_rel_can()`). Give any new post type the same capability, `can_export` false and `rewrite`/`query_var` false. Add its actions to `CIC_LOG_REL_ACTIONS`.
- Spec 42's helper routes make Contacts and accounts. `contact-account` applies the role last, so `set_user_role` runs as it does on approval.
- The shared test site accumulates rows across full runs. Rebuild it (`npm run e2e:stop && npm run e2e:start`) before judging a failure in a spec the branch doesn't touch.

### Phase 4: Touchpoints and the Relationships page (2026-12-07)

**Pull request:** [JoeyHartz/careers-industry-wp#59](https://github.com/JoeyHartz/careers-industry-wp/pull/59) (ready, not merged; `VERSION` unchanged). Plan: [`2026-12-07-relationships-phase-4-touchpoints.md`](../plans/2026-12-07-relationships-phase-4-touchpoints.md). Built in the worktree branch `worktree-relationships-phase-4-touchpoints` and pushed to the session's branch `claude/busy-hawking-7t0vay`.

**Shipped:**

- Three new files in `careers-industry-core/inc/relationships/`, plus three assets. The module loop is now `[ 'core', 'relationship', 'contacts', 'connect', 'touchpoints', 'admin', 'contacts-admin', 'rest', 'page' ]`.
  - `touchpoints.php`: the post types, kinds, rules, readers, writers and deletes.
  - `rest.php`: the `ci/v1/rel/…` routes and the data they return.
  - `page.php`: Careers & Industry › Relationships (slug `cic-relationships`, after `cic-accounts` in `admin-menu.php`'s `$order`), its frame and its assets.
  - `assets/relationships.js` (lists, search, boot, shared helpers), `assets/relationships-panel.js` (the side panel) and `assets/relationships.css`.
- The records are the post types `ci_touchpoint` and `ci_rel_note`. Both are private, with `can_export` false, every capability `cic_manage_relationships`, no screens (`show_ui` false) and `delete_with_user` false.
  - The post content is the summary or note text, and the author is the staff member.
  - Touchpoint meta: `cic_tp_date` (`Y-m-d`), `cic_tp_kind` (a `CIC_TP_KINDS` key), `cic_tp_org` and `cic_tp_contact`. Note meta: `cic_note_org` and `cic_note_contact`.
- The rules are pure and run in `dev/checks.php`:
  - `cic_tp_clean()` and `cic_note_clean()`;
  - `cic_tp_text()`, which keeps text literally, dropping only invalid UTF-8, normalising line endings, trimming, and cutting to 2,000 or 5,000 characters.
- Writers and readers:
  - `cic_tp_about()` refuses a dead ID and fills in a Contact's current Organization.
  - Writers: `cic_tp_add()`, `cic_note_add()` and `cic_note_update()`, through `cic_tp_insert()` with kses off.
  - Readers: `cic_tp_list()`, `cic_note_list()`, `cic_tp_row()`, `cic_note_row()` and `cic_tp_last_dates()`.
- Deletes:
  - `cic_tp_delete()` and `cic_note_delete()` delete, then log. A failed delete is a 500 `cic_rel_not_deleted`.
  - `cic_tp_erase_for_contact()` runs in the `cic-contacts` eraser.
  - `cic_tp_contact_deleting()` runs on `before_delete_post`. A permanent staff delete of a Contact deletes the touchpoints and notes about it alone. It skips Erasure, which sets `$GLOBALS['cic_contact_erasing']`.
- Routes:
  - `GET rel/index`
  - `GET`/`POST rel/org/{id}`
  - `GET`/`POST rel/contact/{id}`
  - `POST rel/contacts`
  - `POST rel/touchpoints` and `DELETE rel/touchpoints/{id}`
  - `POST rel/notes` and `POST`/`DELETE rel/notes/{id}`
- How the routes answer:
  - Every route's permission check is `cic_rel_rest_can()`: 401 signed out, 403 without `cic_rel_can()`.
  - Every response goes through `cic_rel_private()`. A missing record is 404 `cic_rel_missing`.
  - The data builders are `cic_rel_index_data()`, `cic_rel_org_panel()` and `cic_rel_contact_panel()`. The savers are `cic_rel_org_save()` and `cic_rel_contact_save()`, the latter in phase 3's box-save order.
- The page script follows `account.js`'s style, with `window.cicRel` from `cic_rel_page_config()` and `X-WP-Nonce`.
  - Its shared pure helpers are `relEsc`, `relMatch`, `relDays`, `relSince`, `relDate`, `relQuiet`, `relClassLine`, `relFoldOpen`, `relTpLine`, `relFoldSummary` and `relConnected`.
  - It exposes `cicRel.api/load/render/open/refresh` and `cicRel.panel.open/close/redraw`.
  - Folds are kept in `localStorage` `cicRelFolds`.
- Log actions `touchpoint_deleted` ("{Kind}, {Y-m-d}") and `note_deleted` are in `CIC_LOG_ORG_ACTIONS` and `CIC_LOG_REL_ACTIONS`, with labels and the log filter. `CIC_WIPE_POST_TYPES` has both types.
- Tests:
  - `dev/checks.php`: 2299 checks.
  - End-to-end spec `43-relationships-page` (27 tests), with helper routes `relp-reset`, `relp-seed`, `relp-list`, `relp-erase`, `relp-switch`, `relp-mark`, `relp-org`, `relp-log`, `relp-trash` and `relp-force-delete`. Test records are marked `cic_e2e_relp`.
  - Full suite: 638 passed at the docs close-out (d8e9a26). After the final review fixes, specs 41 to 43 pass, 54 of 54.
- Docs:
  - Codebase pages and facts;
  - "Relationships: touchpoints and the Relationships page (phase 4)" in `docs/developing.md`, with Known limits;
  - "The Relationships page" in `docs/editing.md`;
  - `CONTEXT.md`;
  - the READMEs;
  - the privacy lesson;
  - `docs/agents/`.

**Rulings:**

From the plan:

1. **Touchpoints and notes are two private post types, `ci_touchpoint` and `ci_rel_note`.** They are gated by phase 3's `cic_manage_relationships` and have no screens of their own (`show_ui` false). They are made, shown and deleted only from the Relationships page.
2. **One touchpoint can be about an Organization and a Contact at once,** and it shows in both panels. One logged from a Contact who has a current Organization is about both. This is the shape phase 8 needs ("a touchpoint on the Contact and its Organization").
3. **The touchpoint kinds are a fixed list** (`CIC_TP_KINDS`): the OS's list without "Thank-you gift" and its gift fields, and without "Manage types…". Gift costs and editable types are parked.
4. **Tasks and follow-ups come in phase 6.**
   - Phase 4 has no staff task record. So the panel has no Tasks fold, no "Add task" and no "Add a follow-up task", and there is no "Open tasks" segment. Phase 6 adds them to the panel.
   - The brief makes the follow-up optional, and building it now would mean a throwaway task record.
5. **Logging a touchpoint doesn't change a Relationship.** The OS moved a Prospect to Engaged on a touchpoint. The brief says a Relationship moves on a Partnership level and on a Member joining, and staff choose the rest.
6. **"Last touchpoint", not "Last contact",** on rows and panels, because Contact is now a record.
7. **Touchpoints and notes are never in a privacy export,** following phase 3's policy for staff's record (tags, "To review"). **An Erasure of a Contact deletes its touchpoints and notes**, including ones also about an Organization, because they are about the person. Flagged for Joey.
8. **"To review" values stay where phase 3 put them** (`cic_contact_kept`), shown at the top of the panel's Notes. They aren't copied into notes, which would duplicate them.
9. **Details save with a button, not automatically.** The OS autosaved. Here every save goes through the existing cleaners and can be refused with field messages, and a button makes that clear.
10. **The panel edits an Organization's name, Relationship, website, location and email domains.** Partnership level, Listed, In the Strip, type, summary and logo stay on the Organization's edit screen, linked from the panel. A public change is made where its effect is explained.
11. **Search runs in the browser over one index the page loads once** (`GET /rel/index`), so results update as staff type. With a query, search covers both lists and ignores segments and filters, as the OS did.
12. **The Relationships page is the plugin's first admin screen built in JavaScript over REST.** It follows the theme's `account.js` pattern: vanilla script, `window.cicRel` config, `X-WP-Nonce`. The Contacts list and edit screens from phase 3 stay.
13. **Folds remember what's open in `localStorage`** (`cicRelFolds`), per kind of record. The OS kept it in memory only.
14. **Deleting a touchpoint or note is permanent, after a confirm, and logged.** The OS used Undo instead.
15. **The plan went straight to execution without a plan-review pause,** as phases 2 and 3 did. Joey reviews the plan in the pull request.

From the session:

16. (A) Task 2's connected-Contact test uses spec 42's `contact-account` and `contact-make`. If they don't connect by themselves, the test connects with `cic_contact_connect()` through a relp helper. This is test setup only.
17. (B) The check that every interpolation goes through `relEsc` is a heuristic source check. The end-to-end markup tests are the real guard.
18. (C, revised) Summaries and notes are stored literally: trimmed, invalid UTF-8 dropped, line endings normalised.
    - The first version tag-stripped them with `sanitize_textarea_field`. Review found that it turns `<` into `&lt;` and drops `<dana@acme.com>` and `%xx`.
    - Every output escapes. Raw markup sits in the database.
19. (D) The implementer's additions were accepted: `relp-seed` takes notes; a note row's `at` is `Y-m-d`; `cic_tp_about()` also refuses auto-drafts.
20. (E) The Cache-Control check asserts that the header contains `no-store, private`, because WordPress prepends `no-cache` for signed-in requests. Harmless; flagged in the pull request.
21. (F) The test-only helper `relp-org` was accepted.
22. (G) A save's `from_id` stays ignored. The response panel is derived from the record (documented in `rest.mdx`). Flagged in the pull request.
23. A record that's gone answers 404 `cic_rel_missing` (through `cic_rel_about()`), not 400. A body naming no record is a 400 with its message under `fields.org`.
24. (H) `aria-live` belongs on the count line only, not the whole list region. Otherwise every row is re-read on each keystroke, which was a plan defect.
25. (I) The test-only `raw_name` on `relp-seed` was accepted (and `raw_tag` later).
26. Task 4's review fixes:
    - after a touchpoint or note is deleted, the focus goes to the next row's Delete, else the previous row's, else the fold's button (`afterDelete()`);
    - a save on a record that's gone says so and reloads the panel.
27. (J) A permanent staff delete of a Contact also deletes the touchpoints and notes about that Contact only.
    - This happens on `before_delete_post`. Trashing doesn't trigger it. Erasure doesn't either, because it has already deleted them all.
    - Ones also about an Organization stay as the Organization's record, showing "a deleted Contact".
    - The Contact's `contact_deleted` log line stands for them.
    - Cost if wrong: staff who wanted the Contact-only history kept lose it. They can trash the Contact instead of deleting it.
28. (K) Escape with unsaved typed text in a panel form doesn't close the panel. It asks "Close without saving? What you typed will be lost." Close and the scrim ask too. Back (the address changing) still closes without asking.
29. The fix-wave implementer's rulings:
    - The panel redraws when the index's Organizations change (the first load included), but not while a save is out. Typed values, scroll and focus are kept.
    - The `contact_deleted` detail is unchanged.
30. (L) The final fix wave also took these cheap minors:
    - deletes return `WP_Error` when `wp_delete_post` fails, and log only after success;
    - the connected sentence is built from `locked` by `relConnected()`, naming only the fields actually locked;
    - the Relationship select is disabled while it saves;
    - `cicRel.refresh()` runs even when the panel has moved on to another record.
31. (M) The phase 3 Contact edit screen (`contacts-admin.php`) keeps its fixed connected sentence, "name, email, phone, job title, class year and degree". That list is wrong for an employer Member. Left for a follow-up: the wording is staff-only. Flagged in the pull request.

**Parked or left over:**

- The Contact edit screen's connected sentence (ruling 31).
- The re-review of the final fixes found these minor points:
  - after a 404 reload of the Relationship select, the focus can land on the page body;
  - renaming an Organization from its own Details redraws the panel, which clears other forms' refusal messages (typed values are kept);
  - `typed()` reads `.value` only, so a future checkbox wouldn't count as typed.
- Minor findings deferred at task reviews, each judged safe to ship:
  - Task 1:
    - array input to the cleaners warns (the route args now refuse arrays);
    - the module-loop pin is duplicated in `checks.php`;
    - `relp-reset` deletes tag terms shared with real Contacts;
    - no check runs the post-save path (end-to-end covers it).
  - Task 2:
    - `cic_rel_contact_field()` maps refusals to fields by message prefix;
    - the index's member count is uncapped while the panel caps at 500;
    - no test for a Contact whose Organization is trashed, or for a Partner refusal from the route;
    - the note-edit test waits 1.1 s.
  - Task 3:
    - the pressed segment keeps `aria-pressed` while a search makes the bar inactive;
    - one "Show more" count is shared by both search sections;
    - the count line repeats the query's inner spaces;
    - tabs use `:focus`, not `:focus-visible`;
    - the selects are tight on desktop;
    - "Loading…" stays beside the noscript line;
    - `wp_enqueue_media` loads on this page through `admin.php`.
  - Task 4:
    - repeated "Delete" and "Edit" accessible names;
    - the `relEsc` heuristic is worked around with `join()` and locals;
    - deletes show "Saving…" and then "Deleted.";
    - test gaps: a Relationship refusal end to end, the image count while open, a locked Contact in the Organization's fold;
    - FAIL text and the hash regex are duplicated across scripts.
  - Task 5:
    - "the one live region" in `page.mdx` is true only while the panel is closed;
    - a check's name, "the count line as the only live region", reads like the old phrase.
- Gift costs and editable touchpoint kinds (plan ruling 3).
- The Known limits in `docs/developing.md`.

**For the next phase:**

- Phase 5 and after:
  - Add staff screens to the Relationships page rather than new WordPress screens.
  - Routes go in `rest.php` under `ci/v1/rel/…`. Use `cic_rel_rest_can` as the permission callback, answer through `cic_rel_private()`, use `cic_rel_about()` for a 404 on a gone record, and use `cic_rel_args()` for string and integer args.
  - The panel's JSON shapes are the plan's Global Constraints.
- Phase 6 (tasks) adds its pieces to the panel:
  - a Tasks fold;
  - "Add task" and "Add a follow-up task" after Log a touchpoint;
  - the "Open tasks" segment.
- Building the panel:
  - Folds are drawn in `relationships-panel.js`. New fold keys go in `relFoldOpen()`'s defaults and `relFoldSummary()`.
  - New forms go inside `[data-form]`, so `typed()` and the redraw keep their values.
  - Saves go through `send()`, so 400 field refusals, 404 reloads and `cicRel.refresh()` come for free.
- Phase 8 logs a touchpoint "on the Contact and its Organization" through `cic_tp_add()`. Pass the Contact and it fills in the Organization.
- `cic_tp_last_dates()` gives each record's latest touchpoint day in one query.
- Every new delete of a staff record should delete first, log after success, and return a `WP_Error` on failure (`cic_tp_not_deleted()`).
- Docker on this container: start `dockerd` detached (`setsid -f`), and commit work early. A container restart mid-task lost uncommitted work in this session.

### Phase 5: Import and export (2026-12-07)

**Pull request:** [JoeyHartz/careers-industry-wp#61](https://github.com/JoeyHartz/careers-industry-wp/pull/61) (ready, not merged; `VERSION` unchanged). Plan: [`2026-12-07-relationships-phase-5-import-export.md`](../plans/2026-12-07-relationships-phase-5-import-export.md). Built in the worktree branch `worktree-relationships-phase-5-import-export` and pushed to the session's branch `claude/relationships-phase-5-import-export-lfei44`.

**Shipped:**

- Two new files in `careers-industry-core/inc/relationships/`, plus one asset. The module loop is now `[ 'core', 'relationship', 'contacts', 'connect', 'touchpoints', 'csv', 'import', 'admin', 'contacts-admin', 'rest', 'page' ]`.
  - `csv.php`, pure: `CIC_IMP_KINDS` (`orgs`, `contacts`, `touchpoints`), `CIC_IMP_MAX_ROWS` (2,000), `CIC_IMP_MAX_BYTES` (3,000,000), `cic_imp_columns()` (the columns and their guide), `cic_csv_parse()`, `cic_csv_write()`, `cic_csv_unsafe()`, `cic_imp_header()`, `cic_imp_list()`, `cic_imp_flag()`, `cic_imp_date()`, `cic_imp_choice()`, `cic_imp_name_key()` and `cic_imp_merge()`.
  - `import.php`:
    - `cic_imp_values()` gives a record's cells exactly as the export writes them, and is what the import compares against. Also `cic_imp_ids()` and `cic_imp_export()`.
    - Lookups and matchers: `cic_imp_lookups()`, `cic_imp_find()`, `cic_imp_own()`, `cic_imp_by_id()`.
    - Planners: `cic_imp_plan()`, `cic_imp_plan_org()`, `cic_imp_plan_contact()`, `cic_imp_plan_tp()`.
    - Writers: `cic_imp_apply()`, `cic_imp_write()`, `cic_imp_set_past()`, `cic_imp_made()`, `cic_imp_batch()`.
  - `assets/relationships-import.js`: the "Import and export" tab (`#cic-rel-tab-io`, panel `#cic-rel-io`, `cicRel.io.show`), with the pure helpers `relImpCounts`, `relCsvHeader` and `relImpDecode`. `window.cicRel` gained `io` (`kinds`, `columns`).
- Columns:
  - `orgs`: `id`, `name`, `type`, `relationship`, `website`, `location`, `domains`.
  - `contacts`: `id`, `name`, `email`, `phone`, `linkedin`, `title`, `organization`, `past_organizations`, `tags`, `alumni`, `class_year`, `degree`, `street`, `city`, `region`, `postcode`, `country`.
  - `touchpoints`: `id`, `date`, `kind`, `summary`, `organization`, `contact`.
- Routes, all with `cic_rel_rest_can` and answered through `cic_rel_private()`:
  - `GET rel/export?kind=` returns `{ kind, filename, rows, csv }`.
  - `POST rel/import/preview` (`kind`, `csv`, `overwrite` 0 or 1) returns the plan: `{ kind, overwrite, token, counts, notes, rows: [ { row, status, id, name, matched, changes, kept, problems } ] }`.
  - `POST rel/import` (adds `token` and `name`) returns the result, with `logged: true`. It answers 409 `cic_rel_import_changed` when the plan differs from the preview's.
- Log actions, both with subject 0, in `CIC_LOG_REL_ACTIONS`, with labels and the Filter list:
  - `rel_import`: "{Kind}, {file}: a added, u updated, s skipped, p with problems", plus ", overwriting".
  - `rel_export`: "{Kind}: n rows".
- The import writes only through the existing writers: `cic_org_create()`, `cic_rel_org_save()`, `cic_rel_contact_save()` and `cic_tp_add()`. The one exception is `cic_imp_set_past()`, which writes `cic_contact_past_orgs`. There is no delete call anywhere in the import.
- Tests:
  - `dev/checks.php`: 2422 checks.
  - End-to-end spec `44-relationships-import` (29 tests), with helper routes `imp-reset`, `imp-count` and `imp-log`. `relp-seed` gained an Organization's `site` and a Contact's `phone` and `status`.
  - Full suite on a rebuilt site: 668 passed at the docs close-out (96aa3fb). After the final review fixes, specs 41 to 44 pass, 83 of 83.
- Docs:
  - Codebase pages and facts (`csv.mdx`, `import.mdx`, `relationships-import-js.mdx`, and the changed entries);
  - "Relationships: import and export (phase 5)" in `docs/developing.md`, with Known limits;
  - "Importing and exporting relationships" in `docs/editing.md`, with the column guide (a check keeps it equal to `cic_imp_columns()`);
  - `CONTEXT.md`'s Export entry, which now separates the privacy Export from the staff "CSV export";
  - the READMEs, the stale phase 1 lines in the codebase index pages, and `docs/agents/`.

**Rulings:**

From the plan:

1. **Three kinds now, tasks in phase 6.** There's no task record yet. `cic_imp_columns()` is the one place phase 6 adds `tasks`.
2. **An `id` column comes first in every kind.** An import matches by it first, then as the brief says: Organizations by email domain, then exact name; Contacts by email. An `id` that isn't a live record of that kind is a problem.
3. **Matching details:**
   - Names match with case and extra spaces ignored.
   - A row matching more than one record is a problem.
   - The Trash is never matched, updated or restored.
   - A Contact with no email matches a Contact with the same name and no email.
   - A touchpoint matches by `id`, or by being the same as an existing one (date, kind, Organization, Contact and summary).
4. **Fill or overwrite, field by field.**
   - Without Overwrite, only empty fields are filled; differing values are listed as kept.
   - With Overwrite, differing values are replaced.
   - **An empty cell never changes anything, and a missing column counts as empty cells.**
   - Lists compare as sets.
5. **Touchpoints are only ever added**, and an imported one is about exactly what its row names. The date is required.
6. **What an import doesn't touch on an Organization:**
   - Partnership level, Listed, In the Strip, summary and logo aren't columns.
   - `type` is used only when adding.
   - A new Organization is a Prospect unless its row says Engaged or Dormant.
   - "Partner" is accepted only when the Partnership level already makes it Partner.
   - A new Organization logs `org_created`, then `none → engaged` and `engaged → prospect`.
7. **Connected Contacts.** The account's fields are never written; differing values are listed as kept.
8. **Alumni rows.**
   - The `alumni` column isn't stored; an export writes "yes" for a Contact with a class year.
   - `alumni` yes with no class year is refused ("Alumni rows need a class year.").
   - A future class year is refused by phase 3's rule.
9. **Lists in a cell are separated by semicolons.** Tags and domains also accept commas.
10. **Files the import reads:**
    - UTF-8, with or without a byte-order mark; a file that isn't UTF-8 is read as Windows-1252, with a note.
    - The delimiter the header row uses.
    - Quoted cells. Blank rows are ignored, and unknown columns are ignored with a note.
    - Dates written 2026-12-07 or 12/7/2026.
    - Keys or labels for choices.
11. **Formulas.** Exports go through `cic_csv_safe()`, and the import removes the `'` again.
12. **Limits:** 2,000 rows and 3 MB a file. Each request plans the whole file.
13. **Preview, then import, with a token.** Nothing is stored between the two; a changed plan is a 409.
14. **Imports and exports are both logged.**
15. **The column guide is on the screen and in `docs/editing.md`,** kept in step by a check. The template is the header row only.
16. **The screen is a third tab on the Relationships page.**
17. **No plan-review pause,** as in phases 2 to 4. Joey reviews the plan in the pull request.

From the session:

18. (A) Spec 44 also calls spec 42's `contact-reset`, which cleans up the accounts that `contact-account` makes.
19. (B) Models:
    - mid-tier for Tasks 1, 4 and 5 and their reviews;
    - the most capable for Tasks 2 and 3 and their reviews, and for the final review and its fix wave.
20. (C) The export's kind refusal says "Not exported. Check the fields marked below.", and the import routes say "Not imported. …". `cic_imp_bad_kind( $lead )` takes the first sentence.
21. (D) An Organization name containing `;`, or a tag containing `;` or `,`, doesn't survive a round trip. This is a Known limit (code note `imp-list-cell-separator-in-a-name`), and there is no escaping scheme.
22. (E) Contacts are exported and matched in every status `cic_rel_contact_stati()` lists (all but the Trash and auto-drafts), as the Relationships page lists them. The plan said published only; the code is the truth.
23. (F) `CONTEXT.md`'s **Export** is the privacy Export. Where the word would be ambiguous, this feature is a "CSV export", and the entry says so. No new domain word.
24. (G) The tab reads the file's bytes and decodes them in the browser, as UTF-8 or else as Windows-1252, then sends UTF-8 text.
    - It shows the Windows-1252 note itself.
    - Why: JSON can't carry raw bytes that aren't UTF-8.
    - The server keeps its own fallback for other callers.
25. (H) When a row changes a Contact's `organization`:
    - the plan works out the past Organizations the save will produce;
    - it merges the row's `past_organizations` against that list and shows the result as a change;
    - the final list is written after the save.

    The record ends as the preview said, and a second import changes nothing.
26. (I) A long import:
    - The import raises PHP's time limit to 300 s where the host allows it, and memory to the admin limit.
    - It defers term counting and marks snapshots stale once, at the end. `cic_imp_batch()` holds `cic_snapshots_stale`'s listeners and puts them back in `finally`.
    - Site-data busts stay per row.
    - Measured through the web route, 2,000 new Organizations take 13 to 15 s and 2,000 new Contacts 17 to 18 s, so `CIC_IMP_MAX_ROWS` stays 2,000.
27. (J) Shared names:
    - A name cell that equals the matched record's own current value resolves to that record's stored ID without a lookup, so names two records share survive a round trip.
    - A touchpoint's `contact` name is looked up only among Contacts with no email.
    - A name that only Contacts with an email have gets "has an email here. Use their email to name them."
28. Implementer rulings, accepted:
    - CSV rows are numbered as spreadsheet records, with the header as row 1.
    - A blank first row can't be read.
    - An impossible date (2/30/2026) is left for `cic_tp_clean()` to refuse.
    - A lone CR line ending becomes LF.
    - `cic_csv_write()` writes CRLF without `fputcsv`'s PHP 8.1 `$eol` argument, because the plugin supports PHP 8.0.
    - Organizations and Contacts in the Trash are written as empty reference cells.
    - The email-to-Contact map is built in one query and keeps `cic_contact_by_email()`'s rules.
    - `name` must be a column, but an empty name only matters on a row that adds a record. So an `email,title` file can update titles.
    - `alumni` yes with an empty class year is fine when the record already has one.
    - A Contact in the Trash that holds an email blocks a new Contact with it, through phase 3's duplicate rule.
    - A row claims its keys even when it has problems, so a repeat is always reported.
    - An empty file name logs as "a file".
    - Overwrite replaces a Contact's tags with `wp_set_object_terms()`, as the panel's save does. No tag term is deleted.
    - Sending one address part sends all five, the rest taken from the record, because the save replaces the whole address.
    - Names and tags are compared with HTML entities decoded, and written only when the decoded values differ.
    - A row whose Organization was created before a later write failed counts as added, with the failure in its problems. The screen shows problems on rows of any status.
    - An empty old value reads "(empty)" in the preview.
    - `&tab=io` in the address opens the tab.
    - The markup test seeds a stored Organization name, because an import strips tags from the names it writes.
    - A touchpoint row with no id and a shared name tries each candidate when looking for the same touchpoint.
    - A past Organizations name that two of the Contact's own past Organizations share resolves to both of them.
29. Minor findings the final review triaged as safe to ship, left as they are:
    - A lone `\r` inside a quoted cell becomes `\n`.
    - A new Contact that connects to an account automatically shows staff's typed values as added, then takes the account's. The page's Add does the same.
    - With Overwrite, a past list that includes the new current Organization is stored as given.
    - An empty past list is stored as `[]`.
    - Fill mode can empty the past list when the row's new Organization was the only past one. This is the save's own rule, and the preview shows it.
    - No end-to-end test for `overwrite=2`; the route refuses it.
    - The tab:
      - its inputs stay enabled during a request (the import still sends what was previewed);
      - no test for clearing the preview when an input changes;
      - a literal U+FEFF in `relCsvHeader`'s source;
      - no 16px font on the select and file input on phones.
    - Focusing the filled status line can make some screen readers read the counts twice.
    - A touchpoint row with no id that names a shared name can match the first candidate's identical touchpoint as `same`. Nothing is written either way.

**Parked or left over:**

- The minor findings in ruling 29, and the Known limits in `docs/developing.md` (phase 5).
- A fatal error or timeout part way through an import leaves the rows written so far, with no `rel_import` line. A new preview shows those rows as skipped.
- Site-data busts still run for each Organization written, about 9 cheap queries each.
- The final review's fix wave was checked by specs 41 to 44, not a second full run. It touched only the import code, its tab and the docs.

**For the next phase:**

- Phase 6 (staff tasks):
  - Add `tasks` to `CIC_IMP_KINDS` and `cic_imp_columns()`, with guide wording. `docs/editing.md` must copy the wording; the check enforces it.
  - Add a branch in `cic_imp_values()` and `cic_imp_ids()`, a planner beside `cic_imp_plan_tp()`, and a writer in `cic_imp_write()`.
  - Keep "empty cells never change anything" and "never deletes".
- Compare and export through `cic_imp_values()` only, so a round trip stays exact. A new column needs its value there and its cleaning in the planner, in the same form.
- Write through the module's own writers, not meta directly. A partial write of grouped fields, such as the address, must send the whole group.
- Wrap any bulk write in `cic_imp_batch()`.
- Spec 44's `imp-reset` cleans up records named "E2E Imp …" and runs `relp-reset`. Seed through `relp-seed`.
- Docker on this container: start `dockerd` detached. Rebuild the site (`npm run e2e:stop && npm run e2e:start`) before a full run, which takes about 27 minutes.

### Phase 6: Staff tasks (2026-12-07)

**Pull request:** [JoeyHartz/careers-industry-wp#62](https://github.com/JoeyHartz/careers-industry-wp/pull/62) (ready, not merged; `VERSION` unchanged). Plan: [`2026-12-07-relationships-phase-6-staff-tasks.md`](../plans/2026-12-07-relationships-phase-6-staff-tasks.md). Built in the worktree branch `worktree-relationships-phase-6-staff-tasks` and pushed to the session's branch `claude/adoring-shannon-llsl47`.

**Shipped:**

- Three new files in `careers-industry-core/inc/relationships/`, plus one asset. The module loop is now `[ 'core', 'relationship', 'contacts', 'connect', 'touchpoints', 'tasks', 'task-mail', 'task-feed', 'csv', 'import', 'admin', 'contacts-admin', 'rest', 'page' ]`.
  - **`tasks.php`: the private post type `ci_task`.** No public page, no REST of its own, no UI, no revisions; every capability is `cic_manage_relationships`.
    - **Meta:** `cic_task_due` (Y-m-d or empty), `cic_task_owner`, `cic_task_status` (`open` or `done`), `cic_task_done_on`, `cic_task_done_by`, `cic_task_event`, `cic_task_org`, `cic_task_contact`, `cic_task_repeat` (`[ every, unit, from, day ]`), `cic_task_next`, `cic_task_series` and `cic_task_overdue_mailed`.
    - **Pure helpers:** `cic_task_clean()`, `cic_task_next_due()`, `cic_task_repeat_label()`, `cic_task_ap_date()`, `cic_task_due_line()` and `cic_task_with_day()`.
    - **Lookups:** `cic_task_staff()`, `cic_task_owner_ok()`, `cic_task_events()` and `cic_task_about_ok()`.
    - **Writers:** `cic_task_add()`, `cic_task_update( $id, $in, $by, $spawn = true )`, `cic_task_spawn()` and `cic_task_delete()`. The delete removes the task first, then logs `task_deleted`.
    - **Readers:** `cic_task_row()` (which includes `modified`, Unix) and `cic_task_list()`, and `cic_task_open_counts()` for the "Open tasks" segment.
    - **Privacy:** `cic_task_erase_for_contact()` and `cic_task_ids_for_contact()`. `cic_task_contact_deleting()` runs on `before_delete_post`.
  - **`task-mail.php`:** the emails `task_weekly` and `task_overdue`, in the group "Staff tasks".
    - Functions: `cic_task_mail_list()`, `cic_task_about_line()` and `cic_task_tick( $now )`, which is called from the `cic_acct_daily` closure.
    - Stamps: user meta `cic_task_week_mailed` (the ISO week) and post meta `cic_task_overdue_mailed`.
  - **`task-feed.php`:** `cic_task_feed_token()`, `cic_task_feed_url()` (`/?cic_tasks={uid}-{token}`), `cic_task_feed_parse()`, `cic_task_feed_entries()`, and `cic_task_feed_serve()` on `parse_request` at priority 1. The token is in user meta `cic_task_feed`. Entries are built by `cic_event_cal_entry()` and `cic_event_cal_text()` from `inc/events/calendar.php`.
  - **`assets/relationships-tasks.js`:** the My tasks tab (`cicRel.tasks.show`, `relTaskGroup`) and the calendar section `#cic-rel-feed`.
- **Routes,** all with `cic_rel_rest_can` and answered through `cic_rel_private()`:
  - `GET rel/tasks?who=&event=` returns `{ open, done }`.
  - `POST rel/tasks` adds a task.
  - `POST rel/tasks/{id}` changes the keys present and returns `{ task, next }` or the panel.
  - `DELETE rel/tasks/{id}` deletes the task.
  - `GET` and `POST rel/tasks/feed` return the calendar link; `POST` resets it.
  - `rel/touchpoints` takes `task_title` and `task_due` for a follow-up.
  - Panels carry `tasks`. Helpers: `cic_rel_valid_who()` and `cic_rel_task_answer()`.
- **Screens:**
  - My tasks is the first of four tabs (`['tasks','orgs','contacts','io']`). `page.php` config gained `me`, `staff`, `events` and `feed`.
  - The panel gained a Tasks fold and the follow-up toggle in Log a touchpoint. The top-level helpers `relTaskForm`, `relTaskBody`, `relTaskRepeat`, `relDueLine`, `relClearErrors`, `relShowErrors` and `relFormValues` are shared with My tasks.
  - The Organizations list gained an "Open tasks" segment.
  - The Event edit screen gained a Tasks box (`cic_task_event_box_add()`, `cic_task_event_box()`).
- **CSV:** the `tasks` kind, "Staff tasks", with columns `id`, `title`, `due`, `assigned_to`, `status`, `repeat`, `notes`, `event`, `organization` and `contact`.
  - New functions: `cic_task_repeat_cell()` and `cic_task_repeat_parse()` in `csv.php`; `cic_imp_plan_task()`, `cic_imp_write_task()`, `cic_imp_task_lookups()`, `cic_imp_contact_cell()` and `cic_imp_event_name()` in `import.php`.
- **Log:** `task_deleted` ("Staff task deleted"), in `CIC_LOG_ORG_ACTIONS` and `CIC_LOG_REL_ACTIONS`, with the Filter list. Also changed: `privacy.php` (the eraser) and `uninstall-wipe.php` (`ci_task` in `CIC_WIPE_POST_TYPES`).
- **Tests:**
  - `dev/checks.php`: 2654 checks.
  - End-to-end spec `45-staff-tasks` (32 tests), plus tasks tests in spec 44.
  - New helper routes in `ci-e2e.php`: `task-reset`, `task-make`, `task-done`, `task-get`, `task-update`, `task-staff`, `task-erase`, `task-event`, `task-event-trash`, `task-tick` and `task-revoke`.
  - Full suite on a rebuilt site at the docs close-out (e2b2223): 690 passed and 1 failed. The failure was spec 43's flaky search test (a scrim intercepted the click), and the 15 tests after it in that serial file didn't run. Spec 43 alone then passed 27 of 27. After the final review's fixes, spec 45 passes 32 of 32.
- **Docs:**
  - Codebase pages and facts for the three new files, the script and the changed entries.
  - "Relationships: staff tasks (phase 6)" in `docs/developing.md`, with Known limits.
  - A "Staff tasks" section in `docs/editing.md`, with the CSV column guide.
  - `CONTEXT.md`'s Staff task entry, and `docs/agents/`.

**Rulings:**

From the plan:

1. **Staff means an account with Manage relationships.** Assignees, email recipients and calendar links all need `cic_rel_can()`.
2. **Every person with Manage relationships sees every task**, so tasks can be reassigned and covered. My tasks shows the signed-in person's by default, and "Assigned to" shows anyone's, everyone's, or "Needs a new owner".
3. **A staff member who loses the permission or is deleted keeps their tasks.** Nothing reassigns them on its own. They get no emails, their calendar link stops working, and their open tasks show under "Needs a new owner".
4. **A task can be about an Event, an Organization and a Contact at once**, each optional. From a Contact's panel it is about the Contact only. A task is about at most one of each.
5. **Expos aren't Events**, so phase 6 attaches tasks to Events only. Phase 7's plans cover Expos.
6. **Due dates are optional**, except on repeating tasks. Tasks without one list last and get no emails or calendar entries.
7. **Two statuses, open and done.**
8. **Repeats:** every 1 to 52 weeks or months, from the due date or from when it's done.
   - The next due date is always after today.
   - A monthly repeat keeps its first due date's day of the month, clamped in short months.
   - Not built: "until" dates, semester repeats and "Skip this time".
9. **Finishing creates the next task once**, guarded by `cic_task_next`. Reopening keeps the next task.
10. **The Monday email** goes from the daily run on a Monday, to each staff member with open tasks due by Sunday or overdue. It goes once per ISO week, stamped only when queued.
11. **The overdue email** goes once per due date, only for due dates within the last 7 days.
12. **No email opt-out.** Both emails are editable in Settings › Email.
13. **The calendar link is a query string on the home page**, served on `parse_request`.
    - The token is stored as it is and compared with `hash_equals()`. Reset replaces it.
    - It answers 404 for a bad token, someone who isn't staff, or the module switched off, and is never cached.
14. **Tasks are never in a privacy export.** An Erasure of a Contact deletes the tasks about it. A staff delete of a record leaves its tasks, superseded for Contacts by ruling 23 (C1).
15. **The follow-up task from "Log a touchpoint"** is sent with the touchpoint in one request, so a refused follow-up refuses both. It is assigned to the person logging it and is about the same records as the touchpoint, so a follow-up from a Contact is also about their current Organization. With no title it is "Follow up with {name}".
16. **Imports never create a next task.** A row marked done sets today as the done date. Tasks match by `id`, then by being the same task (title, due, Event, Organization, Contact).
17. **The Event edit screen's Tasks box only lists** the Event's tasks, and links to My tasks filtered to it.
18. **Dates are site time** (`wp_date()`).
19. **No plan-review pause**, as in phases 2 to 5. Joey reviews the plan in the pull request.

From the session (as written in the ledger):

20. (R-A) Task 3 builds the task form as a top-level `relTaskForm( task, opts )` in `relationships-panel.js` from the start, so Task 4 reuses it rather than moving it. It avoids a refactor between tasks. Cost if wrong: none.
21. (R-B) A dead or trashed Event, Organization or Contact on a task is a 404 `cic_rel_missing`, following phase 4 ruling 23's pattern. The plan's "That Event isn't there any more." field text isn't used. One rule covers all three records. Cost if wrong: a 400 instead of a 404 is a small change. The final review narrowed it: only a link that changes is checked (ruling 34).
22. Task 1 implementer rulings, accepted. They match the code's patterns; cost if wrong: wording tweaks.
    - Curly apostrophes in all task wording ("Every month, from when it’s done").
    - The next due date jumps to the first step after today. It is the same result as stepping one at a time, which can't reach today from decades ago within 500 steps.
    - `cic_task_events()` sorts Events with no start last, then by title, then by ID.
    - A status other than open or done is ignored, because the routes use `enum`. Finishing a done task changes nothing.
    - The owner is checked only when it changes.
    - An unknown repeat unit gets "Repeat every 1 to 52 weeks or months."
    - A spawned task's author is the original's author.
    - Delete or update on something that isn't a task is `cic_rel_missing()`.
    - `task-erase` calls `relp-erase` through `rest_do_request`.
    - `cic_task_row()` returns `[]` for something that isn't a task. `eventEdit` uses `admin_url()`, not `get_edit_post_link()`.
23. (C1) A permanent staff delete of a Contact also deletes the tasks about that Contact alone (no Event or Organization).
    - It runs on the existing `before_delete_post` hook and is skipped during an Erasure.
    - Why: phase 4 ruling 27 does the same for touchpoints and notes, and otherwise an Erasure can never find text about the person.
    - Cost if wrong: staff lose Contact-only to-dos when they permanently delete the Contact. They can trash it instead.
    - It supersedes plan ruling 14's "a staff delete leaves its tasks" for Contacts only.
24. (I2) The spawn is claimed with `add_option( 'cic_task_spawn_' . $id, '1', '', false )`.
    - `option_name` has a unique index, so the INSERT is atomic. `cic_task_next` stays the record, and the option is deleted once `cic_task_next` is set: it is a lock, not a record.
    - Why: the spec says "creates the next one once", and the plan's `add_post_meta` isn't atomic.
    - Cost if wrong: a stray lock option after a fatal error mid-spawn. That task's next finish makes none (documented).
25. The spawn claim's value is `'1'`, not `time()`. `add_option`'s ON DUPLICATE KEY UPDATE reports success when the value differs; a constant value makes a duplicate insert affect 0 rows. Cost if wrong: none.
26. Task 2: `from_id` is ignored, and the panel comes from the task's own Organization or Contact. `who=0` lists everyone's. `repeat_every` is an integer argument. This follows phase 4 ruling 22's pattern; cost if wrong: small.
27. Task 3: the "next due" message reads the finished task's `next` from the panel's tasks, with no route change. Cost if wrong: small.
28. Task 4. These are reasonable reads of the brief; cost if wrong: small UI tweaks.
    - `&event=` starts on Everyone.
    - "Assigned to" lists other staff, with Me as its own option.
    - "This week" is after today through the coming Sunday; on a Sunday, tomorrow is Later.
    - The Event box is two functions, `cic_task_event_box_add()` and `cic_task_event_box()`.
29. Task 5: cost if wrong: small.
    - Curly apostrophes in email bodies and samples.
    - The about line is plain text, because the engine escapes variables.
    - An extra test route, `task-revoke`.
    - A task overdue since yesterday is in both emails on a Monday.
30. Task 6: cost if wrong: small.
    - The calendar DESCRIPTION is the about line and the notes; `cic_event_cal_entry()` appends the url itself.
    - All-day entries sit at noon in `cic_ev_tz()`.
    - Curly apostrophes.
31. Task 6 review: regenerating `docs/agents/` was plan-mandated to Task 8 (`npm run agents` once for the phase, as phase 5 did). Cost if wrong: none, because CI checks it before merge.
32. Task 7 implementer rulings, accepted. Cost if wrong: small.
    - Straight apostrophes in the CSV guide and problem texts, to match phase 5's strings. Task screens and emails keep curly ones.
    - File names are `staff-tasks-…`.
    - An unknown Event gets "Use its exact title.", because Events can't be imported.
    - `cic_imp_noun( 'tasks' )` is "task".
    - The own-record rule covers `assigned_to` and the about cells, so a former staff owner round-trips.
    - A `same` match leaves title, due and the about cells out of the compare.
    - Marking a task done or moving it to another owner from a file needs Overwrite (fill semantics: a task always has a status and an owner).
    - `none` against a stored empty repeat is no change.
    - An out-of-range repeat is refused by `cic_task_clean()`.
    - Helper functions keep each function readable.
    - `task-reset` deletes the Events `task-event` made.
33. Final review fix wave. The fixer's choices, accepted:
    - The wording for an owner who isn't staff is " (no longer staff)" in both My tasks and the panel. It replaces the panel's ". It needs a new owner."
    - An overdue email whose title is only markup has the subject "Overdue: Untitled task".
    - The task row gained `modified` (Unix, from `post_modified_gmt`) for the calendar's DTSTAMP and LAST-MODIFIED.
34. Final review Important item, fixed: `cic_task_update()` checks an Event, Organization or Contact ID only when it differs from the stored one. A task about a trashed or deleted Event can now be edited, and a trashed Event reads "a deleted Event", as a deleted one does.
35. Residual from the fix wave's re-review, parked (no second fix wave).
    - The feed's LAST-MODIFIED and DTSTAMP follow `post_modified`, which changes on title or notes edits but not on meta-only edits (due date, owner, links, finishing or reopening).
    - Parked because it is better than before, when the stamp never changed. Events solve it with a touched stamp, a small follow-up.
    - Cost if wrong: a calendar app that trusts LAST-MODIFIED may keep a moved due date until its next full refresh.

**Parked or left over:**

- Ruling 35 (the calendar stamp on meta-only edits).
- Known limits (1) to (9) in `docs/developing.md` (phase 6):
  - the daily run drifts an hour across daylight saving;
  - a stray spawn claim after a fatal error;
  - the calendar cuts each description at 300 characters;
  - one task can be in both Monday emails;
  - a CSV row without `id` matches the first task with the same values.
- Minor findings triaged by the final review as fine to ship:
  - **Tests and code style:**
    - `cic_task_spawn`'s return-count check is brittle.
    - The new checks for `cic_task_update` and `cic_task_row` test source strings, not behaviour.
    - `cic_task_feed_serve()` is untyped.
    - e2e doesn't assert the feed's 404 headers.
  - **Data and routes:**
    - `cic_task_clean()` turns an array into "Array", but the routes type their arguments as strings.
    - `who=0` lists everyone's tasks.
    - `same` matching in the CSV ignores owner and status. This is the spec's definition, and it's documented.
  - **Emails:**
    - The first-name fallback is duplicated in two emails.
    - There is no lock on concurrent daily runs, as with the other daily senders.
  - **Screens:**
    - Due lines drop the current year, while the "next due" message shows it.
    - An Event over 90 days old filtered by `&event=` has an empty label in the add form's Event select.
    - `#task-{id}` applies only on first draw, and done tasks over 30 days old aren't found.
    - A failed GET of the calendar link shows nothing on screen, only in the live region.
  - **Docs:** the `cic_task_update` docblock and a `task-feed.php` docblock line are long.
- The fix wave was checked by `dev/checks.php` and spec 45, not a second full run.

**For the next phase:**

- **Phase 7 (Expos and Events plans):**
  - Build tasks with `cic_task_add( $in, $by )` and change them with `cic_task_update( $id, $in, $by, $spawn )`. Pass `$spawn = false` for bulk or generated writes, as the import does.
  - A task links to an Event with `cic_task_event`. Expos aren't Events, so an Expo plan needs its own link.
  - Show an Event's tasks in the existing Event box (`cic_task_event_box()`), and link to My tasks with `&event={id}`.
  - Use `cic_task_ap_date()` and `cic_task_due_line()` for due-date wording.
- **Reuse:**
  - Answer every task route through `cic_rel_private()` with `cic_rel_rest_can`.
  - Read rows only through `cic_task_row()` and `cic_task_list()`.
  - Delete only through `cic_task_delete()`, which logs.
- **Email:** add new emails with `cic_email_def()` in the "Staff tasks" group, send through `cic_email_queue()`, and stamp only when queued. Hook daily work into `cic_task_tick()` or the `cic_acct_daily` closure.
- **Feed:** new feed entries go through `cic_event_cal_entry()`. Pass `modified`, and consider a touched stamp (ruling 35).
- **e2e:**
  - Spec 45's `task-reset` deletes tasks titled "E2E Task …" and the Events `task-event` made.
  - Seed with `task-make`, `task-staff` and `task-event`.
  - Rebuild the site before a full run, which takes about 29 minutes.
  - Spec 43's search test can flake in the full run.

### Phase 7: Event plans and templates (2026-12-08)

**Pull request:** [JoeyHartz/careers-industry-wp#63](https://github.com/JoeyHartz/careers-industry-wp/pull/63) (ready, not merged; `VERSION` unchanged). Plan: [`2026-12-07-relationships-phase-7-event-plans.md`](../plans/2026-12-07-relationships-phase-7-event-plans.md). Built in the worktree branch `worktree-relationships-phase-7-event-plans` and pushed to the session's branch `claude/epic-johnson-9az5sl`.

**Shipped:**

- Two new files in `careers-industry-core/inc/relationships/`, plus one asset. The module loop is now `[ 'core', 'relationship', 'contacts', 'connect', 'touchpoints', 'tasks', 'task-mail', 'task-feed', 'plans', 'plan-follow', 'csv', 'import', 'admin', 'contacts-admin', 'rest', 'page' ]`.
  - **Tasks gained an Expo, a checklist and links.**
    - `cic_task_expo` holds a `cic_expo_expos` row ID. `$about` is now `[ 'event', 'org', 'contact', 'expo' ]`.
    - `cic_task_checklist` holds `[ [ t, done ] ]`, at most 30 items.
    - `cic_task_links` holds `[ [ url, label ] ]`, at most 10, `http`/`https` only.
    - The pure cleaners are `cic_task_clean_checklist()` and `cic_task_clean_links()`.
    - Rows add `expo`, `expoName`, `expoDate`, `expoEdit`, `checklist`, `links`, `auto` and `plan`.
    - `cic_task_list()` and `GET rel/tasks` filter by `expo`.
    - A plan step (a task with `cic_task_tpl`) can't change its Event or Expo.
  - **`plans.php`:**
    - The private post type `ci_plan_tpl`, registered as `ci_task` is and listed in `CIC_WIPE_POST_TYPES`. Its name is `post_title`. Its steps are in meta `cic_tpl_steps` as `[ key, title, offset, owner, notes, checklist, links, check ]`, at most 100, each key kept for life. `cic_tpl_dropped` remembers the steps staff deleted from each plan.
    - Plan meta on tasks: `cic_task_tpl`, `cic_task_step`, `cic_task_offset`, `cic_task_check` and `cic_task_auto`. `CIC_PLAN_CHECKS` is `reg_open`, `exhibitors` and `reviewers`.
    - Pure rules: `cic_plan_clean_title()`, `cic_plan_clean_steps()`, `cic_plan_new_owners()`, `cic_plan_due()`, `cic_plan_shift()`, `cic_plan_day_delta()` and `cic_plan_diff( $steps, $tasks, $event_day, $dropped )`.
    - Writers: `cic_plan_save( $id, $in, $by )`, which checks an owner only on a new step or a changed owner; `cic_plan_delete()`, which logs `plan_template_deleted`; `cic_plan_start( $tpl, $kind, $id, $by )`; and `cic_plan_apply( $tpl, $by )`, which logs `plan_template_applied`. Also `cic_plan_add_step()`, `cic_plan_drop()` and `cic_plan_dropped()`.
    - Readers: `cic_plan_template()`, `cic_plan_templates()`, `cic_plan_of()`, `cic_plan_uses()`, `cic_plan_tasks()` and `cic_plan_event_day()`.
  - **`plan-follow.php`:**
    - Three actions fired outside the module: `cic_event_saved( $id, $old, $new )` (from a `finally` in `cic_event_after_save()`), `cic_expo_saved( $id, $was, $now )` (from `cic_expo_do_save()` and `cic_expo_do_new()`) and `cic_expo_reg_changed( $expo_id )` (from `cic_expo_reg_act()`).
    - `cic_plan_moved()` shifts open steps by the days the date moved. `cic_plan_verify( $kind, $id, $now = 0 )` ticks steps whose check is met.
    - Listeners cover Event status, Reviewers (`cic_rev_reviewer_status`) and Table Registrations. `cic_plan_tick()` runs in the daily run, before `cic_task_tick()`.
  - **`assets/relationships-plans.js`:** the Plan templates tab, the fifth tab (`['tasks','orgs','contacts','io','plans']`). It edits steps in order (Move up/down), deletes, and applies with a confirm that counts the Events and Expos. The shared `relPlanLines`/`relPlanLinks` live in `relationships-panel.js`.
- **Routes,** all with `cic_rel_rest_can` and answered through `cic_rel_private()`:
  - `GET`/`POST rel/templates` and `POST`/`DELETE rel/templates/{id}` answer `{ id, title, steps, uses }`.
  - `POST rel/templates/{id}/apply` answers `{ events, changed, added }`.
  - `POST rel/plans` takes `template` and `event` or `expo`, and answers 201 `{ tasks }`.
  - `rel/tasks` takes `expo`, `checklist` and `links`.
- **Screens:**
  - The Event edit screen's Tasks box is now the Plan box (`cic_plan_box()`, saved by `cic_plan_box_save()` at `save_post_ci_event` 20, nonce `cic_plan_box`). With no plan, it has a template select applied on save. A duplicate preselects the original's template (`_cic_ev_dup_of`), else the Series's. `_cic_plan_declined` remembers "No plan".
  - Each Expo screen has a Plan section with "Start plan" (`admin_post_cic_plan_start`). The new Expo form has a Plan template select (`cic_plan_new_expo_field()`, `cic_plan_expo_created()`).
  - My tasks and the panel show plan steps, checklists (tick by tick), links and Expos. `&expo={id}` filters My tasks.
- **CSV:** the `steps` kind, "Plan template steps", with columns `id` (`{template ID}-{step key}`), `template`, `title`, `days_from_event`, `assigned_to`, `notes`, `checklist`, `links` and `ticks_when`. The new functions are `cic_imp_offset_cell()` in `csv.php`, and `cic_imp_plan_step()`, `cic_imp_write_step()`, `cic_imp_step_find()` and `cic_imp_staff()` in `import.php`. The tasks kind gained no columns.
- **Log:** `plan_template_deleted` and `plan_template_applied`, in `CIC_LOG_REL_ACTIONS`.
- **Tests:**
  - `dev/checks.php`: 2888 checks.
  - End-to-end spec `46-event-plans` (25 tests), plus steps tests in spec 44 and new tests in spec 45.
  - New helper routes in `ci-e2e.php`: `plan-reset`, `plan-expo`, `plan-event`, `plan-tpl`, `plan-move`, `plan-reg`, `plan-reviewer`, `plan-tick` and `plan-task-count`. `task-revoke` takes `manage: true`.
  - Full suite on a rebuilt site at the docs close-out (35cdb27): 720 passed and 1 failed; spec 43's search test had a timing race (see ruling 27). After fixing the test, spec 43 passed 27 of 27 on its own. After the final review's fixes, specs 44 (40), 45 (32) and 46 (25) pass.
- **Docs:** Codebase pages and facts; "Relationships: Event plans and templates (phase 7)" in `docs/developing.md`, with Known limits; "Event plans and templates" in `docs/editing.md`; the Event plan and Plan template entries in `CONTEXT.md`; `docs/agents/`.

**Rulings:**

From the plan:

1. **An Event plan is the Event's or Expo's staff tasks that carry a plan step**, not a record of its own. The brief says creating from a template "makes its own editable plan of staff tasks", and phase 6 already gives tasks owners, due dates, emails, a calendar and screens. Each plan task remembers its template, step key and offset.
2. **Tasks can be about an Expo** (`cic_task_expo`), because Expos are rows, not Events. A task can be about an Event and an Expo both, though plans never do that.
3. **Checklists and links are fields of every task**, not only plan steps, so a step copied into a plan keeps them and staff edit them in the one task form. Checklist items tick one by one; the task is done only when staff mark it done.
4. **A Plan template is a private post type with its steps in one meta array**, in the order staff set. Steps keep a key for life, which is how "Apply to upcoming Events" knows which task came from which step.
5. **A step's owner is optional.** With none, or one who is no longer staff, the step goes to whoever starts the plan. Apply changes an open step's owner only when the template step names a staff owner.
6. **One plan per Event or Expo**, from one template. Steps can still be added to a plan's Event as ordinary tasks.
7. **Creating from a template:** an Event's Plan box has a template select that is applied when the Event is saved, so a new Event can start from a template at its first save, and an existing Event with no plan can start one. The new Expo form has the same select; each Expo's screen has a Plan section with "Start plan". Duplicating an Event doesn't copy its plan (the copy has no date); its Plan box preselects the original's template.
8. **Moving a date moves open steps by the same number of days,** as the brief says, not back to template offsets, so staff's own changes to a due date keep their distance. Only plan steps move; other tasks about the Event keep their dates. A step with no due date gets one when the Event gains a date. Removing the date changes nothing.
9. **Steps that tick themselves:** "Registration opens", "Exhibitors are confirmed" and "Reviewers are confirmed", with the meanings in The rules. "Exhibitors confirmed" and "Reviewers confirmed" mean at least one and none waiting, because the site can't know how many are expected. Ticks happen when the Event, Expo, Table Registration or Reviewer changes, and in a daily sweep. A ticked step never unticks on its own (nothing changes on its own); staff can reopen it.
10. **"Apply to upcoming Events" covers Expos too**, and replaces an open step's title, notes, checklist, links, check, offset and due date (from the current event date). Staff edits to an open step are overwritten by Apply; the confirm says how many Events and Expos it touches. New template steps are added; removed ones leave their tasks, and done steps never change.
11. **Deleting a template keeps the plans made from it.** Deleting is logged; so is each Apply. Starting a plan isn't logged: it only adds tasks, which are visible.
12. **The Event edit screen's phase 6 Tasks box becomes the Plan box**, listing the plan's steps and the Event's other tasks. Changes still happen in My tasks (phase 6 ruling 17).
13. **The CSV import gains a `steps` kind,** because phase 11 moves the OS's event templates through phase 5's CSV templates and no kind could carry them. Templates are matched by name and created when missing; steps by `id`, then by template and title. The tasks kind doesn't gain Expo, checklist or links columns: their columns are absent, so imports never touch them, and a round trip still changes nothing.
14. **Models:** the most capable model available to this session for Tasks 1 to 5 and 8 (the plan-template logic, per the brief) and the final review; mid-tier for Tasks 6, 7 and 9.
15. **No plan-review pause,** as in phases 2 to 6. Joey reviews the plan in the pull request.

From the session (as written in the ledger):

16. (R1) `cic_plan_clean_steps()` stays pure and doesn't check owners; `cic_plan_save()` checks them with `cic_task_owner_ok()` and refuses under `steps` with "Choose a staff member with Manage relationships." It keeps the cleaner liftable in checks. Cost if wrong: none. Narrowed by ruling 26.
17. (R2) Task 6 put `relPlanLines` and `relPlanLinks` at the top level of `relationships-panel.js` from the start, so Task 7 reuses them rather than moving them (phase 6 R-A pattern). Cost if wrong: none.
18. (R3) "Most capable model" means this session's own model; no costlier model was named unasked. Cost if wrong: slightly weaker work on the design tasks.
19. Task 1 implementer rulings, accepted:
    - A repeat copies the Expo and links, with the checklist unticked.
    - Checklist items in the arguments may be objects or strings.
    - A refused link refuses the whole request.
    - `wp_slash` before every meta write.
    - `cic_task_expos()` lists Expos as stored, stale drafts first (flagged for Joey under Parked).
    Cost if wrong: small.
20. Task 2 implementer rulings, accepted:
    - "Upcoming" counts today in `cic_ev_tz()`.
    - A duplicate step key gets a new key.
    - More than 100 steps is refused before cleaning.
    - A gone template is `cic_rel_missing()`, "That record isn't there any more.", following phase 6's R-B, not the plan's "That template isn't there any more."
    - The template routes answer `{ id, title, steps, uses }`.
    - A step's `checklist` and `links` arguments are typed string first, because WordPress splits a string type with `wp_parse_list`.
    Cost if wrong: wording or small route changes.
21. Task 3 implementer rulings, accepted:
    - **Missing templates and refusals:**
      - Starting from a gone template is `cic_rel_missing` with `fields.template` "That template isn't there any more."
      - Refusals from the box or the new Expo form are dropped silently; the Plan box then still shows its select.
    - **The Plan box and Expo screens:**
      - An Event box with no plan keeps "Add and change tasks in My tasks" and drops "No tasks for this Event yet."
      - The Expo section's select has no "No plan" option and no save note.
      - The Series preselect applies only to drafts.
      - Plan steps are listed by ID, done ones included, with their own query.
      - The Expo section links to My tasks with `&expo=`.
    - **Routes and calendar:** `rel/plans` uses `event` when above 0, else `expo`. The Site calendar is spec 36's `/site-calendar.ics`.
    - **After review:**
      - `_cic_plan_declined` remembers "No plan" over a Series preselect; nothing clears it.
      - A template with no steps is refused: "This template has no steps yet."
    Cost if wrong: small UI and wording changes.
22. Task 4 implementer rulings, accepted:
    - **When the actions fire:**
      - `cic_event_saved` fires from a `finally` around `cic_event_after_save()`.
      - Publishing also verifies, on `transition_post_status` at 30.
      - An Event still carrying `_cic_ev_first` is skipped there (R-T4-13). The block editor publishes over REST without the Details nonce, so the Details save's `cic_event_saved` verifies, and a Quick Edit or bulk first publish waits for the next facts save or the daily sweep.
      - Listeners run with the module off; only the daily tick checks `cic_rel_on()`.
    - **What counts for the checks:**
      - "Exhibitors pending" means status `pending` only; a withdraw request is neither.
      - A cancelled Review Event counts as none.
      - A Reviewer's own withdrawal, and an Expo window opening early, are caught by the daily sweep only.
    - **Due dates:** a due date staff set on a dateless Event is kept when it gains a date, and a cleared due stays empty when the date moves.
    - **Signature and tests:**
      - `cic_plan_verify( $kind, $id, $now = 0 )`.
      - Two checks' regexes were updated for the `try`.
      - `plan-reg` uses a made-up Organization ID, and `plan-move` resets an Expo's deadline fields (test only).
      - Three commits per task.
    Cost if wrong: a step ticks a day later, or a small rule tweak.
23. Task 5:
    - **Ruling (fix round):** Apply clears the due date of an open step with no offset on a dated Event. This follows the plan's rule "no offset: no due date" and ruling 10 (Apply overwrites staff edits on open steps). It supersedes the implementer's R-T5-1. Cost if wrong: staff lose a hand-set due date on steps with no offset when they Apply, and can set it again.
    - **Accepted:**
      - `changed` counts tasks; a refused `cic_task_update` is skipped and not counted.
      - The log detail uses fixed plurals, even for 1.
      - `cic_plan_add_step()` and `cic_plan_gone()` were extracted from `cic_plan_start()`.
24. Task 6 implementer rulings, accepted:
    - The hints read " Up to 30 items." and " Up to 10 links."
    - Switching templates with unsaved changes asks "Leave without saving? Your changes to this template will be lost."
    - The single `fields.steps` message shows under the first step it plausibly fits, else at the form's end.
    - A visible status line, and a singular Apply confirm for one.
    - An owner who isn't staff stays an option, labelled "A former staff member".
    - Apply is enabled with 0 uses.
    - The tab keeps `cicRel.plans.templates` current.
    - **After review:** `aria-describedby` points at the note only while it shows, and the status line reads "Deleting…" and "Applying…".
    Cost if wrong: small UI changes.
25. Task 7 implementer rulings, accepted:
    - Plan and checklist details show only in My tasks rows.
    - The panel's task forms also show Checklist and Links.
    - When two people tick the same checklist at once, the later save wins (documented).
    - **After review:** a tick builds the checklist from the row's checkboxes and disables them while saving.
    Cost if wrong: small.
26. Task 8 rulings:
    - **Ruling (review):** a template step's owner is checked only when the step is new or its owner changed (`cic_plan_new_owners()`), as tasks do. Ruling 5 treats a former staff owner as a lasting state, and before this change such an owner froze every write to the template while the CSV preview said the rows were fine. Cost if wrong: a template can keep a former staff owner indefinitely, and that step already goes to whoever starts the plan.
    - **Implementer rulings, accepted (cost if wrong: one string, or a hand edit):**
      - **Rows and matching:**
        - A bad `days_from_event` reads "days_from_event: use a whole number from -730 to 730, such as -14."
        - `title` is required only on a row that adds a step.
        - On an `id` match, a `template` cell naming another template is a problem: steps can't move and a file can't rename a template.
        - A title match takes the first step no earlier row claimed.
        - New rows claim no keys, so two new rows with one title both add.
        - An empty `ticks_when` never clears a check.
        - A step row's `id` is a string (`{template}-{key}`).
      - **Wording and helpers:**
        - The bad-kind message names five kinds.
        - The button reads "Export plan template steps".
        - `cic_imp_staff()` was extracted and is shared by the tasks and steps planners.
        - The guide splits meaning from allowed values.
        - The guide uses straight apostrophes.
      - **After review:**
        - The preview refuses a step past 100 with the save's wording, "A template can have at most 100 steps.", counting the steps earlier rows add (this supersedes R-T8-13).
        - The `ticks_when` guide reads `Empty means "Staff tick it": staff mark the step done.`
        - `task-revoke` takes `manage: true`.
        - The row name is joined so accented names stay whole.
27. Task 9 implementer rulings, accepted:
    - Spec 43's search test now waits for the panel's name before pressing Escape. It was a race in the test, which also flaked in phase 6. Cost if wrong: a ~17 ms slower click-to-panel stays undiagnosed (see Parked).
    - `docs/developing.md`'s phase 7 section was left as Tasks 1 to 8 wrote it.
    - PHPCS errors in `dev/checks.php`, which CI doesn't scan, were ignored.
28. Final review Important, fixed. **Ruling:** Apply leaves out steps deleted from that plan. When `cic_task_delete()` removes a plan task, the step key is remembered per Event or Expo in the template's `cic_tpl_dropped`. A reasonable staff member reads "Apply adds new template steps", not "undoes my deletions". Cost if wrong: a step deleted by mistake can't come back through Apply; staff add it by hand.
    - Accepted with it:
      - Starting a plan clears that plan's dropped list (R-FF-1).
      - The list is written without `wp_slash`, because its keys can't hold slashes (R-FF-7).
29. Final review minors, fixed. Each line is a **Ruling:**
    - A plan step's Event or Expo can't change: the server refuses it with "This step belongs to a plan, so it stays with its Event or Expo." and the form disables the selects. Moving a step would give the other Event a one-step plan and block it from starting its own. This includes removing the Event (R-FF-2). In a tasks CSV, it is a row problem only when Overwrite would apply it (R-FF-3). `relTaskBody()` leaves disabled selects out (R-FF-6). Cost if wrong: staff who want a step on another Event add a new task there.
    - The daily run ticks plan steps before sending task emails, so a step met overnight isn't emailed as open. Cost if wrong: none.
    - The meta cache is primed before the loops over plan tasks: `update_meta_cache` where a loop reads meta only, `_prime_post_caches` where it reads post fields too (R-FF-5). This upgrades parked lines from Tasks 2 and 4. Cost if wrong: none.
    - A duplicate's Plan box preselects the original's template (`_cic_ev_dup_of`), while the original is not in the Trash, is in the same Series and its template exists; otherwise the Series rule applies (R-FF-4). Cost if wrong: in those edge cases staff change the select.
    - The docs now call Import and export the fourth of five tabs.
30. The final review's fix wave was re-reviewed and approved. Its residual minors are parked, and there was no second fix wave.

**Parked or left over:**

- **Flag for Joey:** `cic_task_expos()` (the Expo select in task forms) lists stale draft and published Expos, past ones first.
- The fix wave was checked by `dev/checks.php` and specs 44 to 46, not by a second full run. Spec 43's fix was verified on its own. CI runs the whole suite on the pull request.
- With this branch's `relationships-tasks.js`, the click-to-panel time on the Relationships page went from about 13 ms to about 30 ms. It was measured but not diagnosed; nothing in that file runs on click.
- `cic_tpl_dropped` is never pruned. An entry for a plan whose Event or Expo was later deleted stays until the template is deleted or that plan restarts. It is harmless.
- Known limit: removing an Event's or Expo's date and then setting a new one leaves its open steps due on the old dates (code note `plan-moved-date-removed-then-set-keeps-old-dues`).
- Known limit: a semicolon in a checklist item, link address or label doesn't round-trip through the CSV (code note `imp-list-cell-separator-in-a-name`). `ticks_when` can't be cleared from a file.
- A Quick Edit or bulk first publish of an Event waits for the daily sweep to tick its steps (ruling R-T4-13).
- Minor findings parked by task reviews and triaged by the final review as fine to leave:
  - **Start and Apply:**
    - A partial plan if `cic_task_add` fails partway.
    - No lock on concurrent Apply or Start.
    - A refused update during Apply isn't reported.
    - Apply isn't run end to end on an Expo (same code path as Events).
    - "Start plan" is offered on past or cancelled Expos.
  - **Plan templates tab:**
    - A combined step refusal can land under the wrong step.
    - Apply is enabled at 0 uses.
    - There is no warning on reload.
    - Move up isn't exercised.
  - **Small or test-only:**
    - `GET rel/templates` builds templates twice.
    - uid matching is case-sensitive.
    - The 100-step count for a template a CSV file creates is covered only by source checks.
    - Some tests were written after the code (Tasks 6 to 8, and one fix-wave test, each shown failing by turning the fix off).

**For the next phase:**

- **Phase 8 (people the site already knows):**
  - `cic_rev_reviewer_status` and `cic_expo_reg_changed( $expo_id )` already fire when a Reviewer's or Table Registration's status changes. Hook touchpoint logging there, or beside them, rather than adding new hooks inside `inc/reviews/` or `inc/expo/`.
  - `cic_event_saved` and `cic_expo_saved` fire after any Event or Expo save.
  - A task can now be about an Expo (`cic_task_expo`). Use `cic_expo_get()` for Expo rows; Expos are not posts.
- **Reuse:**
  - Change a template only through `cic_plan_save()`, which takes the whole step list. Never unset steps, because keys are for life.
  - Start plans only through `cic_plan_start()`, and change plan tasks through `cic_task_update()`.
  - A plan is found with `cic_plan_of( $kind, $id )`.
  - Prime meta with `update_meta_cache( 'post', $ids )` before looping over task IDs.
- **Phase 11:** the OS's event templates come in through the `steps` CSV kind. Templates are matched by name (made when missing), and steps by `id`, then by template and title.
- **e2e:**
  - Spec 46's `plan-reset` deletes "E2E Plan …" templates, Events and Expos.
  - Rebuild the site before a full run, which takes about 45 minutes here.
  - The container restarted twice during this session. Docker didn't come back on its own: start it with `setsid -f sh -c 'dockerd > /tmp/dockerd.log 2>&1'`, then `npm run e2e:start`. Commit after each step, because uncommitted work was lost once.

## Phase 8: People the site already knows

- Date: 2026-12-10
- Pull request: [#79](https://github.com/JoeyHartz/careers-industry-wp/pull/79)
- Status: DONE

Plan: [`2026-12-10-relationships-phase-8-people-known.md`](../plans/2026-12-10-relationships-phase-8-people-known.md). Design: the brief's `## Design` for phase 8 (prototype Winner A, kept on `prototype/to-link-list`). Branch `claude/wonderful-meitner-uavqza`.

### Shipped

- After a Review Event or an Expo is over, every approved Reviewer, accepted Panelist and Exhibitor Representative who took part is linked to a Contact. An exact match is linked on its own, a near match waits for staff in "To link", and anyone else gets a new Contact. Their taking part is logged once as a touchpoint on the Contact, and once on each Organization, however often the run repeats. Students and Administrators are skipped.
- `careers-industry-core/inc/relationships/people.php`: the pure rules (`cic_people_key`, `cic_people_why` with four reasons, `cic_people_summary`, `cic_people_counts`), the readers, the run (`cic_people_run`, under `cic_people_lock()`), the held store (`cic_people_held`) and the done store (`cic_people_done`), the daily tick in the accounts daily job (30-day window), Link, Create and Not now, and erasure through the `cic-contacts` eraser. Log action `people_logged`.
- Routes: `GET ci/v1/rel/people`, and `POST ci/v1/rel/people/{key}` (link, create, later). `rel/index` gains `toLink`.
- The Relationships page's Contacts tab gains a "To link" segment (`relationships-people.js`). Rows are grouped by event, with the first suggestion's Link as the primary button and a Compare detail. Below 782px, Compare shows as blocks.
- Expo and Review Event screens gain a "People who took part" section: a count, a link to To link, and "Log who took part now" (`cic_people_run`) once the event is over.
- Fixed along the way: spec 45's Mark done now announces after the list is redrawn (`relationships-tasks.js`), and spec 42's save helper waits for the saved page.
- Tests: checks in `dev/checks.php` (3453 in all), spec 47 (25 tests), and helper routes in `tests/e2e/mu-plugins/ci-e2e.php`. Docs: Codebase pages and facts, `docs/developing.md`, `docs/editing.md`, `CONTEXT.md` and `docs/agents/`.

### Rulings

1. The module loop changed in `careers-industry-core.php`, not in `relationships/core.php`: that is where the loop lives.
2. Every Contact `cic_contact_is_near` accepts gets a reason and is held. The fourth reason, "Same email before the @", covers the same local part at another domain. (An earlier ruling that dropped near matches without a reason was reversed in the final review, to follow the plan and design.)
3. People with no valid email are left out by the readers and are not counted in `skipped`.
4. Presenters stay out, though partner and alumni presenters exist. Raised for the next phase.
5. `uninstall-wipe.php` is unchanged: its `cic\_%` pattern already deletes both options, and a check pins it.
6. Holding the same row again writes no `people_logged` row, so the daily recheck adds no log noise.
7. Touchpoints from the run, Link and Create have author 0. The log row still names the staff member.
8. Organization touchpoints get a done record (`o:` keys), so one that staff deleted is never written again.
9. `cic_people_done` is never pruned. It is marked `shortcut:` in `people.php`.
10. An unknown action answers 400: "Action: choose Link, Create or Not now."
11. The To link list uses the plan's `cic-rel-pl__` prefix, which the Plan templates tab shares.
12. Spec 43's Contacts segment list now expects "To link".
13. Button accessible names carry the person and the event where needed, so no two buttons share a name (WCAG 2.4.6). The visible text stays as the brief words it.
14. Below 782px, Compare shows one block per suggestion (1.4.10).
15. Compare headings show the email on a second line, so same-name Contacts can be told apart.
16. There is no people section on an Expo's own Review Event screen (the Expo's screen has it), nor on a cancelled event.
17. A run posted for an event not yet over flashes "This event isn’t over yet, so there is nobody to log." and runs nothing.
18. A busy run returns `cic_people_busy()`. Staff see it as an error, and the daily tick skips that event and tries again the next day. An event that is busy on its 30th day waits for staff's button.
19. `cic_people_lock()` drops this request's cached copies of both options (and their `notoptions` entries) after taking the lock. This fixes a lost write when the daily run handles several events in one request.
20. Review Focus 5's test guards the pair of locked-field checks, because `cic_rel_contact_save` drops locked fields too. It cannot single out `cic_people_fill`'s check.
21. Test-only helper routes `people-rev`, `people-race` and `people-hold` were added to `ci-e2e.php`.
22. Spec 42 was fixed in its test helper: it waits for the saved page and retries a Publish click that WordPress ignored during its background draft save. Spec 45 was fixed in code.

### Parked or left over

- The review's dropped and minor items, all judged low or out of reach at this load:
  - an Erasure that goes ahead while the lock is busy can still be overwritten by the run holding it;
  - a Review Event left 'moved' by a save that died part way counts as over at its old time;
  - three roles read "A and B and C";
  - the "over and not cancelled" rule is written in about six places (some at `$now`, some at `time()`);
  - `&seg=tolink` stays in the address;
  - a row whose suggested Contacts were all deleted gives no reason;
  - the run's result notice sits above the section the page lands on;
  - the lock and author-0 source checks only catch some ways of writing the code;
  - the `cic_people_tick` docblock doesn't mention busy skips.
- Not proven in review:
  - colour contrasts (not measured);
  - a time zone edge case for sites west of Chicago in `cic_tp_clean`;
  - staff Create doesn't re-check whether the person has since become a student or an Administrator;
  - a student's Reviewer row with no account id and another email is not recognised.
- 16-privacy failed once in an ordered five-spec run, also at an earlier commit. It passed alone, on rerun and in the full run (772/772).

### For the next phase

- Partner and alumni presenters (Program presenters) are not logged as people. Decide whether they should be.
- `cic_people_done` grows by one key per person and Organization per event (marked `shortcut:`). Prune keys of events past `CIC_PEOPLE_DAYS` once the option passes a few hundred KB.
- Later code that reads or writes `cic_people_held` or `cic_people_done` takes the lock through `cic_people_lock()`, never `cic_lock( 'people' )` directly.

## Phase 9: Saved jobs report and Add as prospect

- Date: 2026-12-11
- Pull request: [#83](https://github.com/JoeyHartz/careers-industry-wp/pull/83)
- Status: DONE

Plan: [`2026-12-11-relationships-phase-9-saved-jobs.md`](../plans/2026-12-11-relationships-phase-9-saved-jobs.md). Design: the brief's `## Design` for phase 9 (prototype Winner A with C's "Not an Organization yet" row, kept on `prototype/saved-jobs-tab` at 6353927). Branch `claude/relationships-phase-9-saved-jobs`.

### Shipped

- Staff with Manage relationships see which students saved which job postings, counted per Organization: on a sixth Relationships tab, Saved jobs (Report, with Export CSV), and in a Saved jobs fold on each Organization's panel. Students show by name, program and class year, linked to their account, never with an email.
- Saved jobs › Not yet Organizations lists the employers in the job feed that match no Organization by name or domain, each with Add as prospect, which makes it a Prospect and takes it off the list. Prospects stay off every public page.
- `careers-industry-core/inc/relationships/saved.php` (`cic_sj_*`: keys, hosts, the job-site list `CIC_SJ_JOB_SITES`, matching, grouping, the report, the panel's `saved`, the CSV, Add as prospect), loaded after `people` in the module loop.
- Routes: `GET ci/v1/rel/saved`, `GET ci/v1/rel/saved/export`, `POST ci/v1/rel/saved/prospect`; `cic_rel_org_panel()` gains `saved`. Log action `saved_export` ("Saved jobs exported").
- `careers-industry-core/assets/relationships-saved.js` (`cicRel.saved.show`), `&tab=saved` and `&tab=saved&seg=employers`.
- Tests: `dev/checks.php` (3526 checks), spec 48 (17 tests) with helper routes `sj-reset`, `sj-seed` and `sj-feed`; spec 45's tab list. Docs: Codebase pages and facts, the checks pages, "Relationships: saved jobs report and Add as prospect (phase 9)" in `docs/developing.md` with Known limits (1) to (7), "Saved jobs" in `docs/editing.md`, `docs/agents/`.
- Full suite at fef1e48: 786 passed, 1 failed (`15-convert`, unrelated: it passed 4 of 4 alone on a rebuilt site). After the final review's fixes, the Relationships, Jobs and smoke specs passed 287 of 287.

### Rulings

- Ruling: only accounts whose kind is `student` count as students who saved — the brief says "which students saved which jobs", and alumni and partner saves would muddy "student interest" — cost if wrong: staff miss alumni interest; adding alumni is a one-line change in `cic_sj_saves()`.
- Ruling: a saved posting that has left the feed still counts, matched by its key's company and link, and is marked "(no longer in the job feed)" — the brief's success measure counts every account's `cic_saved`, and saves outlive postings — cost if wrong: counts include old postings; a filter is small.
- Ruling: matching is partner job's Organization, then exact name key, then a non-job-site link host against the Organization's email domains and website — the brief says "by domain or name", and feed postings carry no employer domain, only an apply link, often a job site's — cost if wrong: a few employers listed under the wrong heading; the job-site list is one constant.
- Ruling: an ambiguous match (two Organizations with one name key, or one host) counts as no match — a wrong Organization would put students' interest on the wrong record — cost if wrong: the employer shows under Not yet Organizations, where Add refuses it as already an Organization.
- Ruling: Add as prospect creates through `cic_org_create()` then `cic_rel_org_save()`, as the import does, so the log shows `org_created` and two `org_relationship` rows (none → engaged, engaged → prospect) — reusing the writers keeps Prospect rules and cache busts in one place — cost if wrong: one extra log row.
- Ruling: no cache; the report is built on each request — staff-only, opened rarely, and a cache would show stale counts right after an Add — cost if wrong: a slow tab on a very large site; a transient keyed on the feed and a saves stamp can be added.
- Ruling: the export is logged (`saved_export`, "{n} rows"), as phase 5 logs `rel_export` — it is a file of student names leaving the site — cost if wrong: one log row per export.
- Ruling: the student link goes to the account's edit screen (`get_edit_user_link()`), and no email is in the report or the CSV — the design's answer to question 12 — cost if wrong: staff look the email up on the account.
- Ruling: no domain word is added; "Saved jobs" is the screen's name — the brief names it a report, not a record — cost if wrong: a glossary line.
- Ruling: the Design section's Partial state shows only on the Not yet Organizations segment (the Report doesn't depend on the feed being fresh beyond `live`) — the prototype placed it there — cost if wrong: one line on the Report.
- Ruling: no plan-review pause, as in phases 2 to 8; Joey reviews the plan in the pull request — the config says Plan review: pr — cost if wrong: none.
- Ruling: the phase branch is `claude/relationships-phase-9-saved-jobs`, cut from `relationships-phase-9-needs-prototype`, which carries the Design section and the NEEDS_OWNER log entry this phase's entry replaces — cost if wrong: none.
- Ruling: the feed is `stale` when cic_jobs_fetch() returns data while the option cic_jobs_last_error is set (a fetch failed since the last good one; the option is deleted on success), with asOf from cic_jobs_stale's time — the plan's "cic_jobs_fail while not fresh" never happens in the code (cic_jobs_fail is set only with no last good copy) — cost if wrong: the stale line shows a few minutes late or early.
- Ruling: Task 1 registers saved_export in core.php (CIC_LOG_REL_ACTIONS, cic_log_label) and admin.php's Filter list, moved from Task 2, because the existing generic checks fail on any logged action without them — cost if wrong: none.
- Ruling: implementer's choices accepted: a `partner` flag on postings; a shared name key falls through to the host step; Add checks "already an Organization" before "not in the feed"; helpers cic_sj_students and cic_sj_data; $by unused in cic_sj_add_prospect (the writers log the signed-in user) — cost if wrong: small.
- Ruling: shared hosting and form hosts are added to CIC_SJ_JOB_SITES (google.com, forms.gle, github.io, office.com, microsoft.com, notion.site, wixsite.com, squarespace.com, typeform.com, airtable.com, jotform.com, dropbox.com, box.com), so a link there never credits the company owning the parent domain — a posting linking to docs.google.com isn't Google's — cost if wrong: an Organization like Google matches by name only, never by link.
- Ruling: every panel answer (reads and writes) builds the Organization's saved jobs, as the brief's panel shape asks; the feed comes from its transient and saves from one users query — a lazy fold load would add a route and a second request — cost if wrong: a slower panel on a very large site.
- Ruling: spec 48 checks the site-wide totals as growth over a reading taken before seeding, and the seeded Organizations and employers exactly — other specs' students share the site — cost if wrong: none.
- Ruling: Task 3 may change spec 45's tab-list assertion (one line), which counts the Relationships tabs — the sixth tab is the brief's — cost if wrong: none.
- Ruling: implementer's choices accepted: "1 employer in the job feed isn’t an Organization yet."; an export failure shows in the count line; after a refusal focus moves to the row's status line; relSjPostings as a fifth top-level helper; the display-name markup test rewrites route answers with page.route (WordPress strips tags from display names) — cost if wrong: small.
- Ruling: the feed time keeps the plan's "M j, Y, g:i a" format, staff-only — cost if wrong: a format string.
- Ruling: student display names are decoded (wp_specialchars_decode) in cic_sj_students(), so "&" doesn't show as "&amp;"; saved.php joins Task 3's files for this fix — cost if wrong: none.
- Ruling: an added employer keeps its row ("Added … as a Prospect." with Open) until the page reloads, while the segment count drops at once — staff keep their place and the Open button — cost if wrong: a count lower than the rows shown until reload.
- Ruling: the fix wave takes the final review's Nice 1 (no "Every employer … is an Organization." under the failed-feed line), 3 (key the raw name in Add as prospect) and 4 (prime partner jobs' meta), plus the Known limits numbering — each is a small, visible or cheap fix — cost if wrong: none.
- Ruling: Nice 2 (a company split between a matched and a job-site posting drops the latter's saves into "Not an Organization yet") is recorded as a Known limit, not fixed — grouping across postings changes the matching rule the plan fixed — cost if wrong: an Organization's count runs low for such companies.
- Ruling: the failure is unrelated to this branch (it changes no theme or public page; the Task 4 agent's rerun collided with a controller run on the same site) — cost if wrong: CI's e2e run would show it.
- Ruling: a feed company whose name sanitize_text_field() changes ("Wren <Labs> %41 Co") is matched on both name keys: postings carry the cleaned name's key too (set in cic_sj_postings), cic_sj_match and cic_sj_employers try it after the raw key, and Add as prospect refuses when either key names an existing Organization — the fix wave's raw-key change otherwise lets a second Add make a duplicate Prospect — cost if wrong: none.
- Ruling: a saved key of a posting no longer in the feed has no cleaned-name key, so a company that matches an Organization only once cleaned counts under "Not an Organization yet" — documented as a Known limit — cost if wrong: a rare low count for such companies.
- Ruling: Add as prospect refuses a name that sanitize_text_field() empties ("<Confidential>", "%41%42") with 400 under fields.name: "That employer’s name has nothing an Organization can keep. Add it from Add organization with a name you choose." — otherwise each click makes a nameless Prospect — cost if wrong: none.
- Ruling: the round 3 fix (one refusal, a check and a spec case) matched the ruling line for line; read by the controller, no second re-review — cost if wrong: CI and the PR review

### Parked or left over

- Minor findings left as they are (judged by the final review as not worth fixing before merge): two Add as prospect requests in the same instant can make two Prospects (no lock; the button disables while its request is out); `&seg=employers` stays in the address on other tabs; spec 43's no-tab assertion is vacuous; spec 48's stale test checks the time's format, not its source; spec 48 can fail falsely on a local site where a failed spec 16 left its `job-abc` student; an Add answered while staff are on the Report announces nothing.
- Known limits (1) to (7) in `docs/developing.md` (phase 9), among them: ambiguous matches count as none; a company split between a matched posting and a job-site posting; a read-back key has no cleaned-name key.
- Flag for Joey: students can save any text as a job (`POST /me/saved`), and under ruling 2 it counts as a posting "(no longer in the job feed)". It is escaped everywhere, but a student could inflate an Organization's count with a made-up key naming its company.
- No email, cache or alumni count (rulings 1 and 6).

### For the next phase

- Phase 10 (staff knowledge pages) doesn't build on this one. The Relationships page now has six tabs (`['tasks','orgs','contacts','io','plans','saved']`); a seventh is wired the way `saved` is in `relationships.js`'s `setTab()` and spec 45's tab list.
- Read saves only through `cic_sj_saves()` (students only) and match employers through `cic_sj_match()`; never read `cic_saved` directly for a report.
- e2e: spec 48's `sj-feed` sets the job feed's state without any network call; `sj-reset` restores it. Never run two e2e runs on one site at once: a collision looked like a `15-convert` failure in this session.

## Phase 10: Staff knowledge pages

- Date: 2026-12-11
- Pull request: [#86](https://github.com/JoeyHartz/careers-industry-wp/pull/86)
- Status: DONE

Plan: [`2026-12-11-relationships-phase-10-knowledge-pages.md`](../plans/2026-12-11-relationships-phase-10-knowledge-pages.md). Design: the brief's `## Design` for phase 10 (prototype Winner A, the list then the page, with B's marked current row; kept on `prototype/knowledge-tab` at 80104f6). Branch `claude/relationships-phase-10-knowledge-pages`.

### Shipped

- Staff with Manage relationships keep private knowledge pages (How-to, Policy, Event wrap-up) on a seventh Relationships tab, Knowledge: a searchable list in three kinds, a reading view kept in the address (`#kn-{id}`), and one form for adding and editing. Text takes light formatting (paragraphs, `##` headings, `-` lists, web addresses as links), drawn only in the browser and never as stored HTML.
- A page links to Events, Expos and Organizations. Each Organization's panel has a Knowledge pages fold; the Event edit screen has a Knowledge pages box and each Expo's screen a Knowledge pages section, each with Add a page (prefilled through `&kp_event`, `&kp_expo`, `&kp_org`).
- `careers-industry-core/inc/relationships/knowledge.php` (`ci_knowledge`, stored `private`, every capability mapped to `cic_manage_relationships`; `CIC_KP_KINDS`; the cleaner, lookups, writers, readers, the Event box and the Expo section), loaded after `saved` in the module loop.
- Routes: `GET`/`POST ci/v1/rel/knowledge`, `POST`/`DELETE ci/v1/rel/knowledge/{id}`; `cic_rel_org_panel()` gains `knowledge`. Log action `knowledge_deleted` ("Knowledge page deleted"). `ci_knowledge` joins the uninstall wipe. CONTEXT.md gains **Knowledge page**.
- `careers-industry-core/assets/relationships-knowledge.js` (`cicRel.kp`), `&tab=knowledge`.
- Tests: `dev/checks.php` (3610 checks); spec 49 (10 tests) with helper routes `kp-reset`, `kp-seed`, `kp-get`, including every door in the plan's Review Focus 1 for someone signed out, a student, and an Administrator without the permission; the tab lists in specs 43, 45 and 48. Docs: Codebase pages and facts, the checks pages, the phase 10 section of `docs/developing.md` with Known limits (1) to (9), "Knowledge pages" in `docs/editing.md`, code notes for the open limits, `docs/agents/`.
- Full suite: at 47f1323, 799 passed, 0 failed (40.3m), including `07-accessibility`; the Learn site's check, 40 passed.

### Rulings

- Ruling 1: knowledge pages link to Expos as well as Events (a third picker and a section on each Expo's screen) — the brief says "Events", but CONTEXT.md says the Expo is not an Event, and the design's own story is an Expo wrap-up — cost if wrong: one picker and one section to remove. Flagged in the pull request.
- Ruling 2: pages are stored with `post_status` `private` — a second lock behind the closed post type — cost if wrong: none for staff; readers must name the status. Corrected in the docs during the build: WordPress restricts private posts only for queries with `perm => readable`, so the lock is the post type's closed doors (not public, no query var, not in REST or search), which spec 49 tests, with private status as defence in depth.
- Ruling 3: links are repeated single-value meta rows (`cic_kp_event`, `cic_kp_expo`, `cic_kp_org`) — one meta query finds a record's pages — cost if wrong: none.
- Ruling 4: text over 50,000 characters is refused, not cut — cutting loses staff's words silently — cost if wrong: a limit to change.
- Ruling 5: the formatting is drawn only in the browser; PHP never renders a page's text — cost if wrong: a PHP twin if a later screen needs it.
- Ruling 6: "Updated {date} by {name}" comes from `post_modified` and `cic_kp_by`; no revisions — cost if wrong: two staff saving at once, the later save wins (a Known limit). Flagged in the pull request: the final review notes pages are long shared text, so a conflict check may be worth a later phase.
- Ruling 7: the Event picker lists every Event not in the Trash, up to 500, newest first — wrap-ups are about past Events — cost if wrong: a long select. An Event beyond the 500 opens Add a page with no Event chosen (Known limit 9).
- Ruling 8: a search keeps the chosen segment — cost if wrong: one line.
- Ruling 9: knowledge pages are never in a privacy export or erased by email — the School's record about no one, as phase 6 rules for tasks — cost if wrong: an exporter to add. Flagged in the pull request.
- Ruling 10: CONTEXT.md gains **Knowledge page** — cost if wrong: one glossary entry.
- Ruling 11: no plan-review pause; Joey reviews the plan in the pull request — the config says Plan review: pr — cost if wrong: none.
- Ruling 12: the branch is cut from `relationships-phase-10-needs-prototype`, which carries the Design section and the NEEDS_OWNER entry this one replaces — cost if wrong: none.
- Ruling 13: `knowledge_deleted` is logged with subject 0 and the title as its detail, in `CIC_LOG_REL_ACTIONS` only — the plan said the page ID, but any action outside `CIC_LOG_ORG_ACTIONS` is read as an account ID, so the row would land in some user's Activity and fail check A1; plan templates, People and saved-jobs exports log the same way — cost if wrong: none.
- Ruling 14: `cic_kp_ids( $v, $max )` keeps at most `$max + 1` IDs, so the cleaner can still refuse "choose at most 50" — cost if wrong: none.
- Ruling 15: the Expo's Knowledge pages section shows for a Cancelled Expo too (People who took part still hides) — a page about why it was cancelled is still staff knowledge — cost if wrong: one condition.
- Ruling 16: specs 43, 45 and 48 change their tab assertions for the seventh tab — cost if wrong: none.
- Ruling 17: `cic_kp_expos()` lists Cancelled Expos marked " (cancelled)", so Add a page from a Cancelled Expo prefills; the Event box hides Add a page while the Event is an auto-draft (it would 404 on save) — cost if wrong: one filter.
- Ruling 18: review findings that only flag untrue docs prose are fixed, not parked — AGENTS.md requires the prose to describe the code — cost if wrong: none.
- Ruling 19: two staff editing one page stays Ruling 6's accepted limit; flagged for Joey — cost if wrong: lost edits in a rare collision.
- Ruling 20: the silent case of Add a page from an Event outside the 500 is Known limit (9) — cost if wrong: one sentence.
- Ruling: the tab reads its own address names (`kp_event`, `kp_expo`, `kp_org`), not My tasks' `event`/`expo` — sharing them made a reload after My tasks' filter open Add a page instead of the page, and dropped the filter (final review, kept finding) — cost if wrong: none.
- Ruling: a typed entity in a title (`&amp;`) shows literally in the Event box and Expo section (`htmlspecialchars` with double-encoding); the Plan box and the task `<option>`s in `admin.php` keep `esc_html()` and the problem, recorded as the open code note `plan-box-esc-html-entity-in-title` — outside this phase's files — cost if wrong: a title shows "&" where staff typed "&amp;".

### Parked or left over

- Open code notes (Known limits in `docs/developing.md`): an empty `## ` or `- ` line draws an empty heading or item; search and segment are lost on reload; unpressed segment counts measure 3.8:1 under the test admin's colour scheme; the Event box keeps its auto-draft form until the block editor reloads; opening a missing `#kn-{id}` moves no focus; `cic_kp_events()` loads every Event before keeping 500; `plan-box-esc-html-entity-in-title`.
- Minor findings left as they are: pressing Cancel before the list's reload after a 404 can briefly open a gone page; in a browser without `history.replaceState`, closing the panel focuses the page heading rather than the opener; no test covers the `&kp_event`/`&kp_expo` prefill's Event wrap-up kind.
- Final review findings dropped by the validator (17 of 18), among them: a lost response to a create can make a duplicate page on retry; link rows are rewritten delete-then-add; the list sends every page's full text; the three picker buttons are all named "Add"; the Kind select defaults to How-to; no `beforeunload` question when leaving the admin page.
- Flags for Joey: Ruling 1 (Expos linked), Ruling 9 (no privacy export), Ruling 6/19 (the later save wins).

### For the next phase

- Phase 10 is the last phase in the brief. The Relationships page has seven tabs (`['tasks','orgs','contacts','io','plans','saved','knowledge']`).
- The Knowledge tab reads only its own address names (`kp_*`); give any new tab's prefill its own names too, or a reload on another tab can pick them up.
- e2e: spec 49's `kp-seed` writes through `cic_kp_add()` with an optional `at`; `kp-reset` deletes only pages marked `cic_e2e_kp`.
