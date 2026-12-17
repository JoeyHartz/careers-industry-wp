# careers-industry-core/inc/accounts/orgs.php

Organizations as records. Their post type and staff edit screen, linking and removing Members, the data Members see on their account page, and alumni asking to be Employer Partners.

People from the same company or nonprofit share one record: an Organization. This file makes that record exist. It says what an organization is in WordPress, which email domains belong to it, and who its Members are. It also handles what happens when someone leaves: they lose access, and what the organization sent in stays.

Page: `/codebase/careers-industry-core/inc/accounts/orgs/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Documented: 16. With facts: 16.

## `cic_org_get`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_org_get` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Reads one Organization: its ID, name, type and email domains. Anything that isn't an organization gives nothing.

- Runs when:
  - admin `Organization meta box (add_meta_boxes_ci_org)`: the box on a `ci_org` edit screen reads the type and domains to show
  - rest `POST /ci/v1/me/org`: from the callback in `org-public.php`
- Called by:
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_allows`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_apply`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_page_url`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_front`
  - `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail_context`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_org`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
- Reads:
  - post `ci_org`: one post, by ID; anything that is not a `ci_org` gives `null`
  - post-meta `cic_type`: `employer` when empty
  - post-meta `cic_domains`
- Assumes:
  - The post status is not checked: a draft, private or trashed organization is returned like a published one.

## `cic_orgs_all`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_orgs_all` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Reads every Organization, A to Z by name.

- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_org_select`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_orgs`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_public_lists`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_for_email`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_view`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_ids`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`
  - `careers-industry-core/inc/relationships/people.php#cic_people_values`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`
- Reads:
  - post `ci_org`: every one, `post_status` `any` (which leaves out the Trash and auto-drafts), by title A to Z; WordPress loads all their meta in one more query
  - post-meta `cic_type, cic_domains`: through `cic_org_get`
- Assumes:
  - No limit: every organization is loaded on every call.

## `cic_clean_domains`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_clean_domains`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_clean_domains` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Tidies a list of email domains: takes off a leading `https://`, `www.` or `@` and anything after a `/`, keeps only real-looking domains, drops personal ones such as gmail.com, and removes repeats.

- Runs when:
  - hook `save_post_ci_org`: the organization screen's Email domains box, split at commas
  - test `dev/checks.php`: lifted and run on a typed list with spaces after the commas, a path, `www.`, `@`, capitals and a personal domain
- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_is_free_email`
- Called by:
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_create`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_org`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
- Assumes:
  - PURE apart from the `cic_free_domains` filter that `cic_is_free_email` applies.
  - Each item is trimmed and lowercased before the `https://`, `www.` and `@` at its start are removed, so ` https://beta.com`, ` @beta.com` and `HTTPS://WWW.beta.com` all become `beta.com`.

## `cic_org_create`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_org_create`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_org_create` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Makes a new, published Organization with a name, a type and, if given, one email domain.

- Runs when:
  - call `tests/e2e/setup.sh`: `wp eval` makes Acme Labs, Beta Co and Gamma Studio
  - call `tests/e2e/mu-plugins/ci-e2e.php`: test fixtures
- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_clean_domains`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_decide`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_run`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_add_prospect`
  - `careers-industry-core/inc/seed.php#cic_seed_employers`
- Writes:
  - post `ci_org`: a new published post, titled with the cleaned name
  - post-meta `cic_type`: `community` or `employer` (anything else)
  - post-meta `cic_domains`: the one domain, cleaned; an empty list when there is none or it isn't allowed
  - table `wp_cic_log`: an `org_created` line, subject 0, with the name
- Sends:
  - event `save_post_ci_org`: through `wp_insert_post`: `cic_rel_default` stores `engaged` and logs `org_relationship` (`Name: none → engaged`)
- Assumes:
  - The caller has checked the person is staff (or is a test).
  - It does not look for an organization that already has the name or the domain.

## `cic_org_for_email`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_org_for_email`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_org_for_email` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Finds the Organization an email belongs to: the first one whose domains include the email's domain.

- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_email_domain`
  - `careers-industry-core/inc/accounts/external.php#cic_is_free_email`
  - `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_emp`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_external`
- Reads:
  - post `ci_org`: every one, through `cic_orgs_all`
  - post-meta `cic_domains`
- Assumes:
  - The first organization by title whose domains include the email's domain wins; a subdomain (`mail.acme.com`) does not match `acme.com`.
  - 0 for an email at a personal domain such as gmail.com, or with no `@`.

## `cic_user_org`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_user_org` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Says which Organization a person belongs to, or 0.

- Runs when:
  - hook `save_post_ci_org`: to check the person being removed belongs to this organization
  - rest `POST /ci/v1/me/profile`: from the callback in `rest.php`: a Member's company is the organization's
  - rest `POST /ci/v1/me/jobs`: from the callback in `submissions.php`, to file the job under the organization
  - rest `POST /ci/v1/me/proposals`: from the callback in `submissions.php`
  - rest `GET /ci/v1/directory/(?P<id>\d+)`: from the callback in `directory.php`, for the log line
  - rest `GET /ci/v1/expo/me`: from the callback in `expo/rest.php`
  - rest `POST /ci/v1/expo/registration/logo`: from the callback in `expo/rest.php`
  - call `tests/e2e/mu-plugins/ci-e2e.php`: test fixtures
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_all`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/alumni.php#cic_alumni_public`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_can_edit`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_front`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
  - `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/accounts/signin.php#cic_me_front`
  - `careers-industry-core/inc/accounts/submissions.php#cic_sub_owner_ok`
  - `careers-industry-core/inc/accounts/submissions.php#cic_subs_for`
  - `careers-industry-core/inc/expo/day.php#cic_expo_people`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_member_reg`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_can`
  - `careers-industry-core/inc/expo/pitches.php#cic_expo_pitch_create`
  - `careers-industry-core/inc/expo/program.php#cic_expo_person_org`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_is_exhibitor`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_create`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
  - `careers-industry-core/inc/expo/rest.php#cic_expo_rest_my_reg`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_member`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_account_values`
- Reads:
  - user-meta `cic_org`
  - post `ci_org`: only its post type, to check the record still is an organization
- Assumes:
  - The organization's status is not checked: a Member of a draft or trashed organization still gets its ID.

## `cic_org_members`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_org_members`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_org_members` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Lists the accounts that belong to an Organization, by name.

- Runs when:
  - admin `Organization meta box (add_meta_boxes_ci_org)`: the Members table
  - call `tests/e2e/mu-plugins/ci-e2e.php`: test fixtures
- Called by:
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_front`
  - `careers-industry-core/inc/expo/day.php#cic_expo_people`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_return_list`
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_box`
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_box_save`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_org`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
  - `careers-industry-core/inc/relationships/trash.php#cic_org_trash_refusal`
- Reads:
  - user-meta `cic_org`: the accounts whose `cic_org` is this ID, at most 500, by display name
- Assumes:
  - Every account linked to the organization is returned, whatever its role or status.

## `cic_org_link`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_org_link`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_org_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Makes a person a Member of an Organization, drops their waiting request to list one they left, and logs it.

- Runs when:
  - call `tests/e2e/setup.sh`: `wp eval` links the test partners
  - call `tests/e2e/mu-plugins/ci-e2e.php`: test fixtures
- Calls:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_req_drop`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/core.php#cic_acct_decide`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`
- Reads:
  - user-meta `cic_org`: the organization before
- Writes:
  - user-meta `cic_org`: the organization's ID, replacing any earlier one
  - post-meta `cic_org_list_req`: the old organization's, when it was theirs and they were moved, through `cic_org_list_req_drop`
  - table `wp_cic_log`: an `org_linked` line about the person, with the organization's title
- Sends:
  - event `added_user_meta / updated_user_meta`: for `cic_org`: `cic_rel_member_joined` makes a Prospect Engaged
- Assumes:
  - The caller has checked `$oid` is a `ci_org`.

## `cic_org_remove_member`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_org_remove_member`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_org_remove_member` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Someone left their organization: unlinks them, drops a request to be Listed they made for it, and, unless they are an Administrator, takes away their access and signs them out everywhere.

- Runs when:
  - hook `save_post_ci_org`: the Remove (left the organization) button in the Members table
  - call `tests/e2e/mu-plugins/ci-e2e.php`: test fixtures
- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_req_drop`
  - `careers-industry-core/inc/accounts/core.php#cic_is_admin_user`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
- Reads:
  - user-meta `cic_org`
  - other `the account's roles`: the first one is kept as `cic_prev_role`
  - post-meta `cic_org_list_req`: every organization's, read with SQL through `cic_org_list_req_drop`, to find the ones this person made
- Writes:
  - user-meta `cic_org`: deleted
  - post-meta `cic_org_list_req`: deleted from their organization when they made it, through `cic_org_list_req_drop`
  - user-meta `cic_prev_role`: not for an Administrator; only when the role was not already `ci_pending`
  - other `role ci_pending`: the account's role becomes Pending (not for an Administrator)
  - user-meta `cic_status`: `removed` (not for an Administrator)
  - user-meta `session_tokens`: every sign-in ended, through `WP_Session_Tokens::destroy_all` (not for an Administrator)
  - table `wp_cic_log`: an `org_left` line, with the organization's title
- Assumes:
  - The caller has checked the person is staff and, from the organization screen, that the person belongs to this organization.
  - Anyone who is not an Administrator loses their access, even when they had no organization.

Known quirks:

- **question, open** (`removing-alum-member-demotes-account`, found batch 3 (Accounts)): Removing a Member who is an alum (linked through an approved Employer Partner request) moves their whole account to Pending with the status `removed`, so they lose their alumni account too, not only the organization. Their `cic_emp_req` stays `approved`.

  Question for the owner: should an alum who leaves their company keep their alumni account (unlink and end their employer status only)?

  Evidence: careers-industry-core/inc/accounts/orgs.php:141-147 demotes everyone who isn't an Administrator, with no check of their kind; orgs.php:131-153 never touches `cic_emp_req`; `cic_emp_decide` (orgs.php:585-591) links an alum with `cic_org_link` while they keep the Alumni role and sets the request to `approved`. The file's top comment says only 'When someone leaves, they lose access'.

## `cic_org_front`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_org_front`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_org_front` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Gathers what a Member sees about their organization on their account page: its name, type and domains, its Members, and the public details they may edit.

- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_members`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_can_edit`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_industry_choices`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_major_choices`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - user-meta `cic_org`
  - user-meta `cic_title`: each Member's job title
  - user-meta `cic_status`: through `cic_user_status`, for each Member whose role doesn't make them approved
  - other `the Members' accounts`: display name, email address and roles of up to 500 accounts linked to the organization
  - post-meta `cic_type, cic_domains`: through `cic_org_get`
  - post-meta `cic_org_site, cic_org_loc, cic_org_summary, cic_org_focus, cic_org_industries, cic_org_majors, cic_org_level, cic_org_listed, cic_org_strip, cic_org_ticks, cic_org_list_req, _thumbnail_id`: through `cic_org_details`
  - post `ci_industry`: the published ones, through `cic_org_industry_choices`
- Assumes:
  - Every Member sees every other Member's name, email address, job title and status.
  - `level`, `strip` and `ticks` are left out of `details`; `listed` and the waiting `request` (with the requester's user ID) are kept.

## `cic_org_public_fields`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_org_public_fields`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_org_public_fields` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Draws the "On the public pages" part of the organization's edit screen: the details Members may edit, the Partnership level, Listed, In the Strip, the Ways engaged ticks, and a waiting request to be Listed with its Approve and Decline buttons.

- Runs when:
  - admin `Organization meta box (add_meta_boxes_ci_org)`: only when the post has an ID, which on WordPress's edit screen is always: Add organization saves an empty draft first
- Calls:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_ways`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_blocked`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `cic_org_listed`
  - post-meta `cic_org_site, cic_org_loc, cic_org_summary, cic_org_focus, cic_org_industries, cic_org_majors, cic_org_level, cic_org_strip, cic_org_ticks, cic_org_list_req`: through `cic_org_details`
  - post `ci_industry`: the published ones, A to Z, for the checkboxes
  - other `the requester's account`: their display name, when a request to be Listed waits
  - table `wp_cic_expo_regs, wp_cic_expo_expos`: through `cic_org_ways`: confirmed Table Registrations at Expos in the last two academic years
  - table `wp_cic_rev_reviewers, wp_cic_rev_events`: through `cic_org_ways`: approved Reviewers at Review Events in the last two academic years, joined to their user meta `cic_org`
  - post `ci_job_sub`: through `cic_org_ways`: jobs whose `cic_live_at` falls in the last two academic years, by their post meta `cic_org`
- Sends:
  - output `the On the public pages fields`: printed inside the post form; inputs named `cic_pub[…]`, `cic_org_level` (employers only), `cic_org_listed`, `cic_org_strip`, `cic_org_ticks[]`
  - output `#cic-org-request`: only when a request waits and the organization isn't Listed: the note box and the Approve and Decline buttons, which post with `cic_acct_do` `list_approve` or `list_decline`
  - output `form #cic-org-list-form`: printed at `admin_footer`, outside the post form: posts to Organizations with the `cic_acct_do` nonce and the organization's ID
- Assumes:
  - `$type` is the organization's saved type: it decides whether the Partnership level appears and which page the Listed label names.

Known quirks:

- **dead-code, open** (`org-box-id-check-unreachable`, found batch 3 (Accounts)): The Organization box checks `$p->ID` before drawing the public details and the Members table, but on WordPress's edit screen the post always has an ID: Add organization saves an auto-draft before the screen opens. The fallback `?: [ 'type' => 'employer', 'domains' => [] ]` after `cic_org_get` is unreachable there too.

  The check sits in an anonymous function, so the note is on `cic_org_public_fields`, the function it guards. Harmless, but the check suggests a new organization has no public details yet, which isn't so.

  Evidence: careers-industry-core/inc/accounts/orgs.php:194-204 (the anonymous meta box callback: `cic_org_get( $p->ID ) ?: […]`, `if ( $p->ID )`, `$p->ID ? cic_org_members( $p->ID ) : []`); WordPress's post-new.php calls `get_default_post_to_edit( $post_type, true )`, which inserts an auto-draft, and `cic_org_get` returns an array for any `ci_org` post whatever its status.

## `cic_org_save_public_fields`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_org_save_public_fields`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_org_save_public_fields` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Saves what `cic_org_public_fields` showed: the details, the Partnership level, Listed, In the Strip and the ticks. Ticking Listed while a Member's request waits approves the request.

- Runs when:
  - hook `save_post_ci_org`: after the nonce `cic_org_save` and `manage_options` are checked
  - test `dev/checks.php`: the `edit screen:` checks that Listed and In the Strip go through `cic_org_set_listed` and `cic_org_set_strip` and the two warnings keep their words
- Calls:
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_clean_details`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_save_details`
  - `careers-industry-core/inc/helpers.php#cic_flash`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_set_listed`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_blocked`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_set_strip`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/site-data.php#cic_bust_site_data`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `cic_pub`: site, loc, summary, focus, industries[], majors[]
  - request `cic_org_level, cic_org_listed, cic_org_strip, cic_org_ticks`
  - post `ci_industry`: the published IDs, so only those can be saved
  - post-meta `cic_org_listed`: through `cic_org_set_listed`
  - post-meta `cic_org_list_req`: on every organization, through `cic_org_set_listed` and `cic_org_list_requests`
- Writes:
  - post-meta `cic_org_site, cic_org_loc, cic_org_summary, cic_org_focus, cic_org_industries, cic_org_majors`: through `cic_org_save_details`; a website with an error is left as it was
  - post-meta `cic_org_level`: set for an employer with a known level, deleted otherwise
  - post-meta `cic_org_listed`: through `cic_org_set_listed`: deleted when unticked; set to `time()` when ticked and not already set (through `cic_org_list_decide` when a request waits)
  - post-meta `cic_org_list_req`: through `cic_org_set_listed`: deleted when Listed is ticked and no request waits for a decision, or by `cic_org_list_decide` when it approves a waiting one
  - post-meta `cic_org_strip`: through `cic_org_set_strip`: 1, or deleted
  - post-meta `cic_org_ticks`: the known ticks, or deleted when none
  - transient `cic_flash_<user id>`: through `cic_flash`: "Website not saved: …", or "Not Listed: …" when the request can't be approved (not published, or `cic_org_list_decide` failed)
  - transient `cic_site_data`: deleted, through `cic_bust_site_data`
  - table `wp_cic_log`: an `org_public_saved` line whose subject is the organization's post ID
  - table `wp_cic_log`: an `org_list_approved` line, through `cic_org_list_decide`
- Sends:
  - email `org_listing_approved`: through `cic_org_list_decide`, when Listed is ticked while a Member's request waits and the organization is published
- Assumes:
  - The caller has checked the nonce and that the person is staff.
  - When `cic_org_list_decide` hands back an error (busy, or the request has gone), staff see "Not Listed: " and its message, and the box stays unticked.
  - `cic_org_list_decide` takes a short lock on the organization (`org_list_<id>`); while another request holds it, the decision fails with "Lots of requests right now…".
  - `cic_org_set_listed` and `cic_org_set_strip` may also bust the site data; the bust at the end runs anyway.

## `cic_emp_req`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_emp_req`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_emp_req` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Reads an alum's Employer Partner request, or an empty array when there is none.

- Runs when:
  - rest `POST /ci/v1/me/emp-request`: from the callback in this file, to refuse asking twice
  - hook `template_redirect`: the `?cic_empmail=` confirmation link, in this file
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_emp_requests`
  - `careers-industry-core/inc/accounts/admin.php#cic_queue_emp`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`
  - `careers-industry-core/inc/accounts/orgs.php#cic_is_alum_employer`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_alum_employer`
- Reads:
  - user-meta `cic_emp_req`: an empty array when there is none

Known quirks:

- **comment-mismatch, open** (`emp-req-comment-misses-fields`, found batch 3 (Accounts)): The comment above `cic_emp_req` lists the request's fields as company, email, status, at and note, but the request also holds `title`, and `decided` once staff decide.

  Evidence: careers-industry-core/inc/accounts/orgs.php:374 (the comment); orgs.php:446-451 (saves `title`); orgs.php:590 (`decided`).

## `cic_is_alum_employer`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_is_alum_employer`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_is_alum_employer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Says whether someone is an alum whose Employer Partner request was approved.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: a test route reports it
- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_req`
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
- Called by:
  - `careers-industry-core/inc/accounts/perms.php#cic_can`
  - `careers-industry-core/inc/accounts/signin.php#cic_me_front`
- Reads:
  - user-meta `cic_emp_req`
  - other `the account's roles`: through `cic_user_kind`: only the Alumni role counts
- Assumes:
  - It does not ask whether the alum still belongs to an organization.

## `cic_can_submit`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_can_submit`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_can_submit` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Says whether someone may submit a job, an event, an idea or a project. It passes the question to `cic_can`.

- Runs when:
  - rest `POST /ci/v1/me/jobs`: from the callback in `submissions.php`
  - rest `POST /ci/v1/me/proposals`: from the callback in `submissions.php`
- Calls:
  - `careers-industry-core/inc/accounts/perms.php#cic_can`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`

## `cic_emp_decide`

- Id: `careers-industry-core/inc/accounts/orgs.php#cic_emp_decide`
- Page: `/codebase/careers-industry-core/inc/accounts/orgs/#fn-cic_emp_decide` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/orgs.mdx`)

Staff approve or decline an alum's Employer Partner request, one decision at a time. Approving links the alum to an organization, new or chosen. Either way the alum is emailed.

- Runs when:
  - test `dev/checks.php`: reads its body for the order: lock, read, create, save, let go, email
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_req`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_create`
  - `careers-industry-core/inc/accounts/external.php#cic_email_domain`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_link`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/emails.php#cic_email_note`
  - `careers-industry-core/inc/accounts/signin.php#cic_account_url`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
- Reads:
  - user-meta `cic_emp_req`: must have status `pending`
  - post `ci_org`: only the chosen ID's post type
  - other `the alum's account`: first name, display name and account email, for the email
- Writes:
  - post `ci_org`: a new one named after the company, with the work email's domain, when approving with `new`
  - post-meta `cic_type, cic_domains`: on the new organization, through `cic_org_create`: `employer` and the work email's domain (an empty list when it isn't allowed)
  - user-meta `cic_org`: on approval, through `cic_org_link`
  - user-meta `cic_title`: on approval: the job title they gave
  - user-meta `cic_emp_req`: status `approved` or `declined`, the note, and `decided` (the time)
  - table `wp_cic_log`: an `emp_decided` line (and `org_created`, `org_linked` on approval)
- Sends:
  - email `partner_emp_approved`: sent at once to the alum's account email
  - email `partner_emp_declined`: sent at once to the alum's account email
  - response `WP_Error`: "Lots of requests right now. Please try again in a moment." when the lock is busy
- Assumes:
  - The caller has checked the nonce and that the person is an Administrator.
  - One decision at a time per alum: the lock `emp_req_<id>` is held from reading the request to saving it, and the log and email come after it is let go.
  - The alum's role is not changed: they stay an Alumni account, and `cic_is_alum_employer` now says yes.

Known quirks:

- **question, open** (`emp-decide-allows-community-org`, found batch 3 (Accounts)): Approving an alum's Employer Partner request accepts any organization, including a community one, so an alum can become an Employer Partner Member of a community organization.

  Evidence: careers-industry-core/inc/accounts/orgs.php:601 checks only `get_post_type( $oid ) !== 'ci_org'`; careers-industry-core/inc/accounts/admin.php:433-435 (`cic_org_select`) offers every organization; `cic_org_for_email` (orgs.php:101-112) may suggest a community one by domain.
