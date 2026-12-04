# careers-industry-core/inc/accounts/career-interests.php

A student's Career Interests, the Pathways and Industries they tick as work they want to go into. Keeping them, reading the ones that count now, who may change them, the staff report and counts, and the address that saves each tick.

A student can tick the Pathways and Industries they want to work in. Together these are their Career Interests. They tick them on the Pathways page, or on a screen of their account page right after they first set it up.

Page: `/codebase/careers-industry-core/inc/accounts/career-interests/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/career-interests.mdx`)

Documented: 11. With facts: 11.

## `cic_ci_clean`

- Id: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_clean`
- Page: `/codebase/careers-industry-core/inc/accounts/career-interests/#fn-cic_ci_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/career-interests.mdx`)

Cleans what a request sent into lists fit to keep: only IDs from the two allowed lists, each once, in the allowed lists' order. Anything else gives empty lists.

- Runs when:
  - rest `POST /ci/v1/me/career-interests`: from the route callback
  - test `dev/checks.php`: lifted and run by the checks: allowed IDs only, once each, in page order
- Called by:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_career_interests`
- Assumes:
  - PURE. Only integers and strings of digits count as IDs; anything else sent gives empty lists.

## `cic_ci_options`

- Id: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_options`
- Page: `/codebase/careers-industry-core/inc/accounts/career-interests/#fn-cic_ci_options` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/career-interests.mdx`)

Lists the published Pathways and Industries that can be ticked, in the Pathways page's order, each with its ID, name, majors and the address of its own page.

- Runs when:
  - rest `POST /ci/v1/me/career-interests`: from the route callback
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the end-to-end helper, to tick a real Pathway and to report the options
- Calls:
  - `careers-industry-core/inc/site-data.php#cic_q`
  - `careers-industry-core/inc/pathways.php#cic_pathway_name`
  - `careers-industry-core/inc/site-data.php#cic_majors_of`
  - `careers-industry-core/inc/pathway-pages.php#cic_pp_url`
- Called by:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_career_interests`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_names`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_report`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/site-data.php#cic_site_data`
- Reads:
  - post `ci_pathway`: published only, in menu order then title
  - post `ci_industry`: published only, in menu order then title
- Assumes:
  - Only a Pathway's name is decoded with `cic_pathway_name`; an Industry's title is used as stored.

## `cic_ci_stored`

- Id: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_stored`
- Page: `/codebase/careers-industry-core/inc/accounts/career-interests/#fn-cic_ci_stored` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/career-interests.mdx`)

Reads everything kept for a person, hidden ticks included, as two clean lists of IDs.

- Runs when:
  - rest `POST /ci/v1/me/career-interests`: from the route callback
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
- Called by:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_career_interests`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_counts`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_forget`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_report`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - user-meta `cic_career_interests`: both lists, made integers and without repeats; hidden ticks included

## `cic_career_interests`

- Id: `careers-industry-core/inc/accounts/career-interests.php#cic_career_interests`
- Page: `/codebase/careers-industry-core/inc/accounts/career-interests/#fn-cic_career_interests` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/career-interests.mdx`)

A person's Career Interests as they stand now: the kept IDs whose Pathway or Industry is published, in the Pathways page's order.

- Calls:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_options`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_clean`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_stored`
- Called by:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_names`
  - `careers-industry-core/inc/accounts/directory.php#cic_dir_card`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/accounts/signin.php#cic_me_front`
- Reads:
  - user-meta `cic_career_interests`: through `cic_ci_stored`
  - post `ci_pathway`: through `cic_ci_options`
  - post `ci_industry`: through `cic_ci_options`
- Assumes:
  - Does not check who may see them: callers do (`cic_ci_can_edit`, or the student's sharing in `cic_dir_card`).

## `cic_ci_names`

- Id: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_names`
- Page: `/codebase/careers-industry-core/inc/accounts/career-interests/#fn-cic_ci_names` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/career-interests.mdx`)

The same Career Interests, as names instead of IDs.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the end-to-end helper, to report what is shown
- Calls:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_options`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_career_interests`
- Called by:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_admin_rows`
  - `careers-industry-core/inc/accounts/directory.php#cic_dir_card`

## `cic_ci_can_edit`

- Id: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_can_edit`
- Page: `/codebase/careers-industry-core/inc/accounts/career-interests/#fn-cic_ci_can_edit` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/career-interests.mdx`)

Says whether an account has Career Interests to change: a student, or a student still waiting for approval.

- Runs when:
  - rest `POST /ci/v1/me/career-interests`: from the route callback
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/external.php#cic_is_external`
- Called by:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_admin_rows`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_counts`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/accounts/signin.php#cic_me_front`
- Reads:
  - user-meta `cic_req_role`
  - user-meta `cic_onboarded`
  - user-meta `cic_status`: empty or `pending`
  - user-meta `cic_ext`: through `cic_is_external`

## `cic_ci_forget`

- Id: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_forget`
- Page: `/codebase/careers-industry-core/inc/accounts/career-interests/#fn-cic_ci_forget` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/career-interests.mdx`)

Takes a deleted Pathway or Industry off everyone's list, and says how many people had it.

- Runs when:
  - hook `deleted_post`: for a `ci_pathway` or `ci_industry` deleted for good
- Calls:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_stored`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_career_interests`: every account that has it
- Writes:
  - user-meta `cic_career_interests`: the ID taken out of that kind's list, for each account that had it

## `cic_ci_tally`

- Id: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_tally`
- Page: `/codebase/careers-industry-core/inc/accounts/career-interests/#fn-cic_ci_tally` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/career-interests.mdx`)

Counts the report's rows: how many students ticked each Pathway and each Industry, by major and class, then how many ticked nothing, then how many there are in all.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks: the report's rows
- Called by:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_report`
- Assumes:
  - PURE. IDs not in `$names` are ignored, so someone with only such IDs counts as ticking nothing. Classes sort by major, then year as a number.

## `cic_ci_report`

- Id: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_report`
- Page: `/codebase/careers-industry-core/inc/accounts/career-interests/#fn-cic_ci_report` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/career-interests.mdx`)

Builds Reports › Career Interests: its title, description, column headings and rows, for approved students and the students who became alumni.

- Calls:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_options`
  - `careers-industry-core/inc/accounts/core.php#cic_user_major_label`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_stored`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_tally`
- Called by:
  - `careers-industry-core/inc/accounts/reports.php#cic_report`
- Reads:
  - post `ci_pathway`: through `cic_ci_options`
  - post `ci_industry`: through `cic_ci_options`
  - user-meta `cic_converted`: which `ci_alumni` accounts were students here
  - user-meta `cic_major`: through `cic_user_major_label`
  - user-meta `cic_grad_year`
  - user-meta `cic_career_interests`: through `cic_ci_stored`
- Assumes:
  - Counts every `ci_student` and converted alum, shared or not; pending students are not counted. The report's date range is ignored.

## `cic_ci_counts`

- Id: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_counts`
- Page: `/codebase/careers-industry-core/inc/accounts/career-interests/#fn-cic_ci_counts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/career-interests.mdx`)

Counts how many people who can still change their list ticked each Pathway and each Industry, for the warning staff see before they trash one.

- Runs when:
  - hook `admin_footer`: this file's hook, on the Pathways and Industries list and edit screens
- Calls:
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_can_edit`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_stored`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_career_interests`: `ci_student` and `ci_pending` accounts that have it; hidden ticks counted too

## `cic_ci_admin_rows`

- Id: `careers-industry-core/inc/accounts/career-interests.php#cic_ci_admin_rows`
- Page: `/codebase/careers-industry-core/inc/accounts/career-interests/#fn-cic_ci_admin_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/career-interests.mdx`)

Prints a student's Career Interests on staff's screen for one account, and whether they share them. For an alum who was a student here, it prints what they ticked as a student.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_can_edit`
  - `careers-industry-core/inc/accounts/career-interests.php#cic_ci_names`
  - `careers-industry-core/inc/accounts/directory.php#cic_student_shares`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
- Reads:
  - user-meta `cic_converted`
  - user-meta `cic_share`: through `cic_student_shares`: whether `career_interests` is shared
- Sends:
  - output `a `form-table` row "Career Interests"`: the names with `esc_html`, or "None ticked", and a note: shared, not shared, or kept for staff
