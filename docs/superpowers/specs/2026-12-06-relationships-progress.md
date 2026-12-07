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
