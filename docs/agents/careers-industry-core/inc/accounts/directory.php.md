# careers-industry-core/inc/accounts/directory.php

The student directory. Who may see it, the student information terms they agree to first, what each student shares, the card the directory shows for a student, and the three addresses the account page calls.

Students choose what to share about themselves: their resume, their portfolio, their contact details, their profile details and their Career Interests. This file shows what they share to the people who may see it: approved faculty, partners and alumni, and Administrators. Together, the students who share something make up the student directory, a tab on the account page.

Page: `/codebase/careers-industry-core/inc/accounts/directory/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/directory.mdx`)

Documented: 5. With facts: 5.

## `cic_student_terms_html`

- Id: `careers-industry-core/inc/accounts/directory.php#cic_student_terms_html`
- Page: `/codebase/careers-industry-core/inc/accounts/directory/#fn-cic_student_terms_html` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/directory.mdx`)

Builds the text of the student information terms, as HTML: an opening paragraph, seven numbered promises, and a closing warning.

- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_manage_view`
- Sends:
  - output `the student information terms, as HTML`: returned, not printed: an opening `<p>`, an `<ol>` of seven promises, a closing `<p>`; `cic_me_data` sends it as `studentTerms.html` and `account.js` inserts it as HTML
- Assumes:
  - PURE. The text carries no version: agreeing is tracked by `CIC_STUDENT_TERMS_VERSION`, so changing this wording does not ask anyone to agree again.

## `cic_student_terms_ok`

- Id: `careers-industry-core/inc/accounts/directory.php#cic_student_terms_ok`
- Page: `/codebase/careers-industry-core/inc/accounts/directory/#fn-cic_student_terms_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/directory.mdx`)

Says whether an account has agreed to the current version of the student information terms.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the end-to-end helper route that sets or clears an account's agreement, to report it
- Called by:
  - `careers-industry-core/inc/accounts/directory.php#cic_dir_viewer`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_can_view_portfolio`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_reviewer_sessions`
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_terms_ok`
- Reads:
  - user-meta `cic_student_terms`: compared with `===` to `CIC_STUDENT_TERMS_VERSION` (`2026-11-11`)

## `cic_dir_viewer`

- Id: `careers-industry-core/inc/accounts/directory.php#cic_dir_viewer`
- Page: `/codebase/careers-industry-core/inc/accounts/directory/#fn-cic_dir_viewer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/directory.mdx`)

Says whether an account may use the student directory: approved, with the `cic_directory` capability, and, unless you ask it to set the terms aside, agreed to the terms or an Administrator.

- Runs when:
  - filter `cic_file_can_view`: this file's filter, with the terms needed
  - rest `POST /ci/v1/directory/terms`: from the callback, with `$need_terms` false
  - rest `GET /ci/v1/directory`: from the callback
  - rest `GET /ci/v1/directory/(?P<id>\d+)`: from the callback
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_status`
  - `careers-industry-core/inc/accounts/directory.php#cic_student_terms_ok`
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_students_viewer`
- Reads:
  - user-meta `cic_student_terms`: through `cic_student_terms_ok`, unless `$need_terms` is false
  - user-meta `cic_status`: through `cic_user_status`, for an account not in an approved role
  - other `capabilities `cic_directory` and `manage_options``: through `user_can`; `cic_directory` belongs to the faculty, partner and alumni roles and to Administrators, and `perms.php`'s `user_has_cap` filter turns it off where Settings › Team and access (option `cic_perms`) or the account's own override (user meta `cic_perm_over`) switches the directory off; it is never given to students
- Assumes:
  - An account with `manage_options` passes without having agreed to the terms, although the comment above the function says Administrators have also agreed.

Known quirks:

- **comment-mismatch, open** (`directory-admins-skip-terms`, found batch 3 (Accounts)): The comment says the directory is for approved faculty, partners, alumni and Administrators "(who have also agreed to the terms)", but any account with manage_options gets in without having agreed.

  The behavior looks intended, since the account page also lets an Administrator in without asking. If so, the comment (and the perms.php safeguard wording) should say Administrators don't need to agree. If not, the code is too lenient.

  Evidence: careers-industry-core/inc/accounts/directory.php:31 (comment) vs :36 `return ! $need_terms || cic_student_terms_ok( $uid ) || user_can( $uid, 'manage_options' );`. careers-industry/assets/js/account.js:1143 also treats kind `admin` as agreed. perms.php:5-6 lists "after the viewer agrees to the student information terms" as a safeguard fixed in code.

## `cic_student_shares`

- Id: `careers-industry-core/inc/accounts/directory.php#cic_student_shares`
- Page: `/codebase/careers-industry-core/inc/accounts/directory/#fn-cic_student_shares` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/directory.mdx`)

Lists what a student shares right now, such as `resume` and `contact`. An empty list means the student isn't in the directory.

- Runs when:
  - filter `cic_file_can_view`: this file's filter: the file's slot must be shared
  - rest `GET /ci/v1/directory`: from the callback, to keep only students who share something
  - rest `GET /ci/v1/directory/(?P<id>\d+)`: from the callback: 404 when it is empty
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
- Called by:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_admin_rows`
  - `careers-industry-core/inc/accounts/directory.php#cic_dir_card`
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_students`
- Reads:
  - user-meta `cic_share`: its `items`, kept only when they are keys of `CIC_SHARE_ITEMS` (`policies.php`)
- Assumes:
  - A student who is suspended or removed is no longer in the `ci_student` role, so `cic_user_kind` stops calling them a student and they share nothing.

## `cic_dir_card`

- Id: `careers-industry-core/inc/accounts/directory.php#cic_dir_card`
- Page: `/codebase/careers-industry-core/inc/accounts/directory/#fn-cic_dir_card` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/directory.mdx`)

Builds what the directory shows about one student: a short card for the list, or the full profile, with only what the student shares.

- Runs when:
  - rest `GET /ci/v1/directory`: from the callback: a short card for each sharing student
  - rest `GET /ci/v1/directory/(?P<id>\d+)`: from the callback: the full card
- Calls:
  - `careers-industry-core/inc/accounts/directory.php#cic_student_shares`
  - `careers-industry-core/inc/accounts/core.php#cic_profile`
  - `careers-industry-core/inc/accounts/files.php#cic_files`
  - `careers-industry-core/inc/accounts/core.php#cic_user_major_label`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_career_interests`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_names`
  - `careers-industry-core/inc/accounts/files.php#cic_file_url`
- Called by:
  - `careers-industry-core/inc/expo/attendees.php#cic_expo_students`
- Reads:
  - other `the student's account`: `display_name`, and `user_email` when `contact` is shared, through `get_userdata`
  - user-meta `cic_share`: through `cic_student_shares`
  - user-meta `cic_profile`: through `cic_profile`: about, experience, education, portfolio, phone, personal_email
  - user-meta `cic_files`: through `cic_files`
  - user-meta `cic_major`
  - user-meta `cic_major_other`: through `cic_user_major_label`, when the major is `other`
  - user-meta `cic_grad_year`
  - user-meta `cic_career_interests`: through `cic_career_interests` and `cic_ci_names`, only when `career_interests` is shared
  - post `ci_pathway`: the Pathways' IDs and names, through `cic_ci_names` and `cic_career_interests`
  - post `ci_industry`: the Industries' IDs and names, the same way
- Assumes:
  - `$sid` is an existing account: `get_userdata` is not checked (callers first ask `cic_student_shares`, which needs a student).
  - Every card carries id, name, major, majorKey, year and shares whatever the student shares; profile, portfolio, resume, contact and Career Interests appear only when shared.
  - File links from `cic_file_url` are signed and expire 10 minutes after the card is built.
