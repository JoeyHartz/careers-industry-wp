# careers-industry-core/inc/relationships/saved.php

The saved jobs report. Which students saved which postings, grouped by the Organization each posting matches, the employers in the job feed that aren't Organizations yet, the export, and Add as prospect.

Students save postings on the job board. Each saved posting is kept in the student's account as a short line of text, its saved key. This file reads every student's saved keys and tells staff which Organizations the students are interested in: for each Organization, which of its postings were saved, and by whom.

Page: `/codebase/careers-industry-core/inc/relationships/saved/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Documented: 18. With facts: 18.

## `cic_sj_key`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_key`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Makes a posting's saved key, the same way the job board does: its link, title, company and location, joined with `|`.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: saved jobs" checks
- Called by:
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_by_key`
  - `careers-industry-core/inc/jobs-tracking.php#cic_track_boards`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_postings`
- Assumes:
  - The job board in `site.js` builds the key the same way, from the same raw feed values.

## `cic_sj_parse_key`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_parse_key`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_parse_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Reads a saved key back into its link, title, company and location, for a saved posting that is no longer in the feed.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: saved jobs" checks
- Called by:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_group`
- Assumes:
  - Only the title can hold a `|`; a link, company or location with one is read back wrong.

## `cic_sj_host`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_host`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_host` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Finds the host of a web address: the part such as `acme.com`, lowercased, without a leading `www.`.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: saved jobs" checks
- Called by:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_employers`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_look`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_match`

## `cic_sj_job_site`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_job_site`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_job_site` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Says whether a host is a job site, or a shared hosting or form host, whose links say nothing about the employer.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: saved jobs" checks
- Called by:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_employers`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_match`
- Reads:
  - other `CIC_SJ_JOB_SITES`

## `cic_sj_match`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_match`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_match` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Finds the Organization a posting belongs to: a partner job's own, else the one with the company's name (as written, then cleaned), else the one whose website or email domain is the apply link's host.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: saved jobs" checks
- Calls:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_host`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_job_site`
- Called by:
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_employers`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_group`
- Assumes:
  - `$look` holds only published Organizations, so an `org` in the Trash or a draft is passed over.

## `cic_sj_group`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_group`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_group` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Groups the saved postings by the Organization each matches, counts the ones that match none, and counts the students and postings in all.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: saved jobs" checks
- Calls:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_parse_key`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_match`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
- Called by:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_data`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_for_org`
- Assumes:
  - Each saved key's student IDs are the students to count; the caller has left out everyone who isn't a student.

## `cic_sj_employers`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_employers`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_employers` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Lists the employers in today's job feed that aren't Organizations yet, with how many open postings they have and how many students saved them.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: saved jobs" checks
- Calls:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_match`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_host`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_job_site`
- Called by:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_add_prospect`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_data`
- Assumes:
  - A posting with `partner` true is a partner job and has its own Organization.

## `cic_sj_postings`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_postings`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_postings` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Reads today's postings, the approved partner jobs and the job feed's stored Active jobs, and says how the feed stands.

- Calls:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_key`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
  - `careers-industry-core/inc/accounts/submissions.php#cic_jobsub_public`
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_state`
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_active`
- Called by:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_add_prospect`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_data`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_for_org`
- Reads:
  - post-meta `cic_org`: on each approved `ci_job_sub`, primed for all of them at once with `update_meta_cache()`
  - option `cic_jobs_last_error`: through `cic_jobs_state`: set after an import, the state is `stale`; set with no import, `failed`
  - option `cic_jobs_import`: through `cic_jobs_state`: its `time`, for `asOf` when stale
  - post `ci_job`: the Active records not hidden, through `cic_jobs_active` (or its transient `cic_jobs_active`)
- Assumes:
  - A feed job hidden from the board is left out, as one that left the feed is.

## `cic_sj_look`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_look`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_look` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Reads every published Organization's ID, name key and hosts, for matching postings to them.

- Calls:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_host`
- Called by:
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_add_prospect`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_data`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_for_org`
- Reads:
  - post `ci_org`: published only
  - post-meta `cic_domains`
  - post-meta `cic_org_site`
- Assumes:
  - WordPress may store `&` in a title as `&amp;`, so titles are decoded before their name key, as the import does.

## `cic_sj_saves`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_saves`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_saves` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Reads which students saved which postings: each saved key with the IDs of the students who saved it.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
  - `careers-industry-core/inc/accounts/core.php#cic_umeta_arr`
- Called by:
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_data`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_for_org`
- Reads:
  - user-meta `cic_saved`: accounts with the `ci_student` role

## `cic_sj_students`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_students`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_students` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Builds the row the report shows for each student, once per student: name, program, class year and a link to the account. Never an email.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_major_label`
- Called by:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_data`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_for_org`
- Reads:
  - user-meta `cic_grad_year`
- Assumes:
  - The rows are for staff only; no email is read.
  - Each student's row is built once per call; callers pass every ID they need at once.

## `cic_sj_with_rows`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_with_rows`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_with_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Swaps each posting's student IDs for the students' rows, ordered by name.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: saved jobs" checks
- Called by:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_data`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_for_org`

## `cic_sj_ids`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_ids`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_ids` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Lists every student in some postings, each once.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: saved jobs" checks
- Called by:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_data`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_for_org`

## `cic_sj_data`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_data`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_data` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Builds the whole report, with the list of unmatched postings the export needs.

- Calls:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_postings`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_saves`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_look`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_group`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_ids`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_students`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_with_rows`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_employers`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/relationships/relationship.php#cic_org_relationship`
- Called by:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_csv`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_report`
- Assumes:
  - It is built on each call, with no cache (ruling 6 of the phase's plan).

## `cic_sj_report`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_report`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_report` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

The saved jobs report as staff read it: each Organization's saved postings and students, the saves that match no Organization, the totals, the feed's state and the employers that aren't Organizations yet.

- Runs when:
  - rest `GET /ci/v1/rel/saved`
- Calls:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_data`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_saved`
- Assumes:
  - The caller has checked Manage relationships: the report names students.

## `cic_sj_for_org`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_for_org`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_for_org` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

One Organization's saved jobs, for its panel: how many students saved its postings, and the postings.

- Runs when:
  - rest `GET /ci/v1/rel/org/{id}`: and every route that answers with an Organization panel, as its `saved`
- Calls:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_postings`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_group`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_saves`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_look`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_with_rows`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_students`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_ids`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
- Assumes:
  - The caller has checked Manage relationships: the postings name students.

## `cic_sj_csv`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_csv`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_csv` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

The report as a CSV file, one row per saved posting per student, logged in the activity log.

- Runs when:
  - rest `GET /ci/v1/rel/saved/export`
- Calls:
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_data`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/relationships/csv.php#cic_csv_write`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_saved_export`
- Sends:
  - log `saved_export`: subject 0, `{n} rows`; in `CIC_LOG_REL_ACTIONS`, labelled "Saved jobs exported"
- Assumes:
  - The caller has checked Manage relationships: the file names students.

## `cic_sj_add_prospect`

- Id: `careers-industry-core/inc/relationships/saved.php#cic_sj_add_prospect`
- Page: `/codebase/careers-industry-core/inc/relationships/saved/#fn-cic_sj_add_prospect` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/saved.mdx`)

Adds an employer from the job feed as an Organization that is a Prospect, with its website when the feed gives one.

- Runs when:
  - rest `POST /ci/v1/rel/saved/prospect`
- Calls:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_postings`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_employers`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_look`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_create`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_save`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_saved_prospect`
- Reads:
  - post `ci_org`: every status but the Trash, for the name key
- Writes:
  - post `ci_org`: a new employer Organization
  - post-meta `cic_relationship`: `prospect`, through `cic_rel_org_save`
  - post-meta `cic_org_site`: through `cic_rel_org_save`, when the employer has a domain
- Sends:
  - log `org_created`: from `cic_org_create`
  - log `org_relationship`: from `cic_rel_set`, once when the new Organization becomes Engaged and once when it becomes a Prospect
  - response `400 refusals under `fields.name``: already an Organization; no longer in the job feed; a name that cleans to nothing ("That employer’s name has nothing an Organization can keep. Add it from Add organization with a name you choose.")
- Assumes:
  - The caller has checked Manage relationships and the request's nonce.
  - `$by` is not used: the writers log the signed-in user.
