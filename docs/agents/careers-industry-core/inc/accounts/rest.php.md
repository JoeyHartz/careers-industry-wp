# careers-industry-core/inc/accounts/rest.php

The REST API addresses the account page calls, under ci/v1/me and ci/v1/signups. The account data they answer with, the tabs each person sees, and the first sign-in, profile, files, sharing, saved jobs, applications, Event sign-ups and deleting an account.

The account page is one page that changes without reloading. When you open it, or save your profile, or upload a resume, its JavaScript sends a request to the site's REST API and gets plain data back, written in JSON. This file adds the addresses those requests go to, all starting `/wp-json/ci/v1/`.

Page: `/codebase/careers-industry-core/inc/accounts/rest/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/rest.mdx`)

Documented: 8. With facts: 8.

## `cic_account_tabs`

- Id: `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`
- Page: `/codebase/careers-industry-core/inc/accounts/rest/#fn-cic_account_tabs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/rest.mdx`)

Works out which tabs of the account page a person sees, in order, each with the part of the address that opens it and its label.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/accounts/perms.php#cic_can`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_roles_for`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_account_ok`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`
  - `careers-industry-core/inc/accounts/external.php#cic_is_external`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_account_tabs_page`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - other `the WordPress account`: through `get_userdata`: its roles, through `cic_user_kind`
  - other `capability `cic_directory``: through `user_can`, for the Students tab
- Assumes:
  - Each tab is `[ hash, label ]`, and the first is always `''` (Overview, or "Your account" for a Pending account). An account that doesn't exist gets `[]`.
  - Functions from files other than `core.php` are each asked for only when `function_exists` finds them (`cic_user_kind` and `cic_user_status` are called without that check), except `cic_rev_account_ok`, which is asked only after `cic_rev_reviewing` was found.

## `cic_account_tabs_page`

- Id: `careers-industry-core/inc/accounts/rest.php#cic_account_tabs_page`
- Page: `/codebase/careers-industry-core/inc/accounts/rest/#fn-cic_account_tabs_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/rest.mdx`)

The person's account tabs from `cic_account_tabs`, worked out once per account while a page is drawn, so the header's account menu and the Site tour don't each pay for it.

- Runs when:
  - test `dev/checks.php`: the `account tabs page:` checks, with a stand-in `cic_account_tabs` that counts its calls
- Calls:
  - `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`
- Called by:
  - `careers-industry-core/inc/accounts/site-tour.php#cic_site_tour_front`
  - `careers-industry/inc/chrome.php#ci_account_button`
- Assumes:
  - The tabs don't change while a page is drawn; REST answers (`cic_me_data`) call `cic_account_tabs` fresh instead.
  - The memo is a `static` kept per account for the rest of the request.

## `cic_me_data`

- Id: `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Page: `/codebase/careers-industry-core/inc/accounts/rest/#fn-cic_me_data` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/rest.mdx`)

Builds everything the account page needs for one person: their tabs, who they are, their profile and files, what they share, their saved jobs and applications, their sign-ups, appointments and inquiries, what they may do, and the lists of choices the page's forms offer.

- Runs when:
  - rest `POST /ci/v1/me/advising/move`: from the route callback in `manage.php`, which adds `moved_note` to the account data when the earlier appointment had already ended
- Calls:
  - `careers-industry-core/inc/accounts/rest.php#cic_account_tabs`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_advising`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_inquiries`
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
  - `careers-industry-core/inc/accounts/core.php#cic_user_netid`
  - `careers-industry-core/inc/accounts/core.php#cic_user_major_label`
  - `careers-industry-core/inc/accounts/core.php#cic_is_senior`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/accounts/core.php#cic_profile`
  - `careers-industry-core/inc/accounts/files.php#cic_files`
  - `careers-industry-core/inc/accounts/files.php#cic_file_url`
  - `careers-industry-core/inc/accounts/policies.php#cic_user_needs_agreement`
  - `careers-industry-core/inc/accounts/policies.php#cic_policy_url`
  - `careers-industry-core/inc/accounts/external.php#cic_is_external`
  - `careers-industry-core/inc/accounts/external.php#cic_2fa_method`
  - `careers-industry-core/inc/accounts/orgs.php#cic_user_org`
  - `careers-industry-core/inc/accounts/orgs.php#cic_can_submit`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_front`
  - `careers-industry-core/inc/accounts/orgs.php#cic_emp_req`
  - `careers-industry-core/inc/expo/returns.php#cic_expo_invites_on`
  - `careers-industry-core/inc/accounts/convert.php#cic_pemail_confirmed`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_can_edit`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_career_interests`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_options`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_list`
  - `careers-industry-core/inc/accounts/manage.php#cic_me_open_events`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_account_ok`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_student_sessions`
  - `careers-industry-core/inc/advising.php#cic_adv_topics`
  - `careers-industry-core/inc/accounts/perms.php#cic_can`
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_roles_for`
  - `careers-industry-core/inc/accounts/invites.php#cic_invites_by`
  - `careers-industry-core/inc/accounts/submissions.php#cic_subs_for`
  - `careers-industry-core/inc/accounts/alumni.php#cic_photo_url`
  - `careers-industry-core/inc/accounts/alumni.php#cic_public_prefs`
  - `careers-industry-core/inc/accounts/alumni.php#cic_alum_missing`
  - `careers-industry-core/inc/accounts/alumni.php#cic_alum_is_public`
  - `careers-industry/inc/pages.php#ci_page_url`
  - `careers-industry-core/inc/accounts/directory.php#cic_student_terms_ok`
  - `careers-industry-core/inc/accounts/directory.php#cic_student_terms_html`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_ok`
- Reads:
  - other `the WordPress account`: through `get_userdata`: display name, first and last name, email
  - user-meta `cic_req_role`
  - user-meta `cic_major`
  - user-meta `cic_major_other`
  - user-meta `cic_grad_year`
  - user-meta `cic_onboarded`
  - user-meta `cic_decision_note`: the note staff wrote with their last decision on the account (approve, decline, suspend or reactivate)
  - user-meta `cic_title`
  - user-meta `cic_alum_company`: only when the person belongs to no Organization
  - user-meta `cic_alum_program`
  - user-meta `cic_alum_year`
  - user-meta `cic_org_name`
  - user-meta `cic_share`: `items` and `at`
  - user-meta `cic_ci_asked`: only for someone who may change Career Interests
  - user-meta `cic_saved`
  - user-meta `cic_apps`
  - user-meta `cic_converted`: for an Alumni account
  - user-meta `cic_files`: through `cic_files`; only the slots in `CIC_FILE_SLOTS` are sent
  - user-meta `cic_profile`: through `cic_profile`
  - other `capabilities `cic_events`, `cic_directory`, `cic_propose` and `cic_invite``: through `user_can`
- Assumes:
  - `$uid` is an account that exists: a missing one is not checked for and fails on `$u->display_name`.
  - Everything in it is for the person themselves (it holds their email, notes and files' links), so it is only ever sent to them.
  - `seniorBanner` adds `(int) wp_date( 'n' ) >= 1`, which every month passes, so it is always the same as `senior`.

Known quirks:

- **dead-code, open** (`senior-banner-month-test-always-true`, found batch 3 (Accounts)): `seniorBanner` is `cic_is_senior( $uid ) && (int) wp_date( 'n' ) >= 1`. Every month number is 1 or more, so the second test is always true and `seniorBanner` always equals `senior`.

  Either the month check was meant to be something else (a later start month for the banner), or it can go and `seniorBanner` can be dropped in favor of `senior`.

  Evidence: careers-industry-core/inc/accounts/rest.php:127-128. cic_is_senior already limits it to January to June (`$m <= 6`), careers-industry-core/inc/accounts/core.php:308-316. account.js reads `seniorBanner` only at line 160 (the personal-email banner) and `senior` at 387, 649 and 842.

## `cic_me_advising`

- Id: `careers-industry-core/inc/accounts/rest.php#cic_me_advising`
- Page: `/codebase/careers-industry-core/inc/accounts/rest/#fn-cic_me_advising` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/rest.mdx`)

Lists a person's career advising appointments and meetings with staff, newest first, for the account page.

- Calls:
  - `careers-industry-core/inc/accounts/manage.php#cic_email_verified`
  - `careers-industry-core/inc/advising.php#cic_adv_req`
  - `careers-industry-core/inc/advising.php#cic_adv_when`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - post `ci_adv_request`: any status but the Trash, at most 50 (the most recently created), matched on the meta below
  - post-meta `ci_user`: the account's ID
  - post-meta `ci_email`: the account's email, only when `cic_email_verified` says the email is theirs
- Assumes:
  - `$u` is a `WP_User`. A request `cic_adv_req` can't read is left out.
  - `canChange` is true only for a `pending` or `confirmed` request that hasn't started; the routes that change one check again in `manage.php`.

## `cic_me_inquiries`

- Id: `careers-industry-core/inc/accounts/rest.php#cic_me_inquiries`
- Page: `/codebase/careers-industry-core/inc/accounts/rest/#fn-cic_me_inquiries` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/rest.mdx`)

Lists the inquiries a person sent through the contact form, newest first, each with its message and follow-ups.

- Calls:
  - `careers-industry-core/inc/contact.php#cic_inquiry_allowed`
  - `careers-industry-core/inc/accounts/manage.php#cic_email_verified`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - post `ci_inquiry`: any status but the Trash, at most 50 (the most recently created), matched on the meta below; its content and title
  - post-meta `ci_user`
  - post-meta `ci_email`: only when `cic_email_verified` says the email is theirs
  - post-meta `ci_interest`: else the title up to its first `:`
  - post-meta `ci_followups`
- Assumes:
  - The inquiry's content starts with its header lines (`Interest:`, `Name:`, `Organization:`, `Email:`, as `inc/contact.php` writes them), then a blank line, then the message: everything up to the first blank line is cut off. Anything after a `--- Follow-up` line is cut off too, though nothing in the code writes one today: follow-ups are in `ci_followups`.

Known quirks:

- **dead-code, open** (`inquiry-followup-regex-unused`, found batch 3 (Accounts)): The second regular expression cuts off anything after a `--- Follow-up` line in an inquiry's text, "because follow-ups are listed separately". Nothing in the code writes such a line today: follow-ups go only into the post meta `ci_followups`.

  It may be left over for inquiries saved by an earlier version that appended follow-ups to the text. If no such inquiries remain, the second `preg_replace` can go.

  Evidence: careers-industry-core/inc/accounts/rest.php:302. The /me/inquiry/followup route in careers-industry-core/inc/accounts/manage.php:252-257 appends to `ci_followups` and leaves post_content unchanged. The contact form's body in inc/contact.php:160 has no such line. A grep for `--- Follow-up` finds only rest.php:302.

## `cic_rest_user`

- Id: `careers-industry-core/inc/accounts/rest.php#cic_rest_user`
- Page: `/codebase/careers-industry-core/inc/accounts/rest/#fn-cic_rest_user` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/rest.mdx`)

Makes the check "is someone signed in?" that WordPress runs before an address's work. Anyone not signed in gets 401 "Sign in first.".

- Runs when:
  - hook `rest_api_init`: called while the routes are registered, once for each of this file's eleven routes and once for `/me/career-interests` in `career-interests.php`; the closure it hands back is each route's `permission_callback`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `401 rest_forbidden "Sign in first."`: from the closure it hands back, to a request that isn't signed in (or has no REST nonce)
- Assumes:
  - Signed in is all it checks: any check of the kind of account is the route callback's own, and `me`, `me/agree`, `me/file/remove` and `me/saved` have none.

## `cic_ok`

- Id: `careers-industry-core/inc/accounts/rest.php#cic_ok`
- Page: `/codebase/careers-industry-core/inc/accounts/rest/#fn-cic_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/rest.mdx`)

Answers a request with the person's whole account data and the status 200.

- Runs when:
  - rest `GET /ci/v1/me`: from the route callback, which adds `Cache-Control: no-store`
  - rest `POST /ci/v1/me/onboard`
  - rest `POST /ci/v1/me/agree`
  - rest `POST /ci/v1/me/profile`
  - rest `POST /ci/v1/me/file`
  - rest `POST /ci/v1/me/file/remove`
  - rest `POST /ci/v1/me/share`: and code in nine other accounts files (`external.php`, `orgs.php`, `manage.php` and more) that answers with the account data
- Calls:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `200 the account data`: what `cic_me_data` builds

## `cic_bad`

- Id: `careers-industry-core/inc/accounts/rest.php#cic_bad`
- Page: `/codebase/careers-industry-core/inc/accounts/rest/#fn-cic_bad` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/rest.mdx`)

Makes the usual answer for a request with a mistake in it: status 400, a sentence, and a message for each field that needs fixing.

- Runs when:
  - rest `POST /ci/v1/me/onboard`
  - rest `POST /ci/v1/me/profile`
  - rest `POST /ci/v1/me/file`
  - rest `POST /ci/v1/me/share`
  - rest `POST /ci/v1/me/apps`
  - rest `POST /ci/v1/me/delete`: and code across the accounts, reviews and Expo survey files
- Called by:
  - `careers-industry-core/inc/accounts/invites.php#cic_invite_send`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_bad_file`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_bad_kind`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_add`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`
  - `careers-industry-core/inc/relationships/people.php#cic_people_link`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_save`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_about`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_note_save`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people_act`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_tp_add`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_add_prospect`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_add`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_set_profile`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_book`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_session_update`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_wait_join`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`
- Sends:
  - response `400 cic_invalid`: the message, and `fields`: an object of messages by field name (empty when none are given)
- Assumes:
  - PURE. It only builds the `WP_Error`, which the caller returns. It undoes nothing the caller saved before it.
