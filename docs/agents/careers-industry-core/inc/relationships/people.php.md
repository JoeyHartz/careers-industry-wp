# careers-industry-core/inc/relationships/people.php

People the site already knows. Who took part in a Portfolio Reviews Event's Review Event or an Expo once it is over, and the run that links each of them to a Contact (or makes one, or holds them for staff to link) and logs their touchpoints, daily and from a button.

After a Review Event or an Expo is over, the site already knows the people who took part in it: its approved Reviewers, the Representatives of its confirmed Table Registrations, and the Panelists and moderators who accepted. This file holds the rules and the readers for that: it lists who took part, one person per email per event, with all their roles together.

Page: `/codebase/careers-industry-core/inc/relationships/people/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Documented: 36. With facts: 36.

## `cic_people_event_key`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_event_key`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_event_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Makes an event's key: `rev-` and the Review Event's ID, or `expo-` and the Expo's ID.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: people the site knows" checks
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_people_section`
  - `careers-industry-core/inc/relationships/people.php#cic_people_of_expo`
  - `careers-industry-core/inc/relationships/people.php#cic_people_of_review`
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
- Assumes:
  - A kind other than `expo` is a Review Event (`rev`).

## `cic_people_key`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_key`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Makes a person's key at one event: the event key, a dash, and the first 12 characters of a hash of their email.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: people the site knows" checks
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_put`
- Assumes:
  - Twelve hex characters of the md5 are enough to keep two emails apart at one event.

## `cic_people_why`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_why`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_why` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Says why a Contact might be the same person, best reason first, or nothing when there is no reason.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: people the site knows" checks
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_sugg`
- Assumes:
  - Each of `cic_contact_is_near`'s three ways of being near has a reason here, so every near Contact gets one; a check in `dev/checks.php` runs a list of near pairs through both.

## `cic_people_summary`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_summary`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_summary` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Writes the summary of a person's touchpoint: their roles, then "at" and the event's title.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: people the site knows" checks
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_finish`
- Reads:
  - other `CIC_PEOPLE_ROLES`
- Assumes:
  - The roles come in the order they should be named.

## `cic_people_org_summary`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_org_summary`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_org_summary` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Writes the summary of an Organization's touchpoint for an event: "Exhibitor at" the Expo, or "Took part in" the event.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: people the site knows" checks
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_org_tp`

## `cic_people_counts`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_counts`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_counts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Writes a run's counts as staff read them: how many were linked, how many new Contacts were made, and how many are left to link.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: people the site knows" checks
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_people_run_post`
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`

## `cic_people_in_window`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_in_window`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_in_window` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Says whether an event is one the daily run looks at: it has ended, no more than 30 days ago.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: people the site knows" checks
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_tick`
- Reads:
  - other `CIC_PEOPLE_DAYS`

## `cic_people_put`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_put`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_put` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Adds one row a reader found to its list of people: a new person, or one more role for someone already in it.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_key`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_of_expo`
  - `careers-industry-core/inc/relationships/people.php#cic_people_reviewers`
- Assumes:
  - An account's email wins over the row's; a caller passes 0 for an account that shouldn't count (a Representative's whose email differs).
  - A row with no valid email is left out.

## `cic_people_reviewers`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_reviewers`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_reviewers` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Adds a Review Event's approved Reviewers to a list of people.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_put`
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_of_expo`
  - `careers-industry-core/inc/relationships/people.php#cic_people_of_review`
- Reads:
  - table `wp_cic_rev_reviewers`: status `approved`

## `cic_people_of_review`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_of_review`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_of_review` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Lists who took part in a Portfolio Reviews Event's Review Event: its approved Reviewers, once it has ended.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_event_key`
  - `careers-industry-core/inc/relationships/people.php#cic_people_reviewers`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_is_expo_uid`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_timing`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
- Assumes:
  - Whether the Review Event has ended is judged at `time()`, not at a given moment.
  - The row's settings are read (`cic_rev_timing` needs them).

## `cic_people_of_expo`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_of_expo`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_of_expo` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Lists who took part in an Expo once it is over: Representatives of confirmed Table Registrations, Panelists and moderators who accepted, and the approved Reviewers of its Review Event. Never presenters.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_event_key`
  - `careers-industry-core/inc/relationships/people.php#cic_people_put`
  - `careers-industry-core/inc/relationships/people.php#cic_people_reviewers`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_is_over`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
- Reads:
  - table `wp_cic_expo_reps`: of registrations with status `confirmed`
  - table `wp_cic_expo_regs`: status `confirmed`, and `org_id`
  - table `wp_cic_expo_people`: role `panelist` or `moderator`, status `accepted`; never `presenter`
  - table `wp_cic_expo_items`: status `published`
- Assumes:
  - Whether the Expo is over is judged at `time()` (`cic_expo_is_over`).

## `cic_people_events`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_events`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_events` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Lists the events that are over at a given moment and not cancelled: Portfolio Reviews Events' Review Events and Expos, the latest end first.

- Calls:
  - `careers-industry-core/inc/reviews/schema.php#cic_rev_tables`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_is_expo_uid`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_all`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_tick`
- Reads:
  - table `wp_cic_rev_events`: not cancelled, ended before `$now`
  - table `wp_cic_expo_expos`: through `cic_expo_all`
- Assumes:
  - An Expo's Review Event is left out: its Expo covers it.

## `cic_people_contacts`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_contacts`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_contacts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Lists every Contact not in the Trash with its name and email, read once per request, for the near-match rule.

- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_sugg`
- Reads:
  - post `ci_contact`: every one not in the Trash or an auto-draft
  - post-meta `cic_contact_email`
  - global `cic_people_memo`: `contacts`, kept for the request
- Writes:
  - global `cic_people_memo`: `contacts`

## `cic_people_sugg`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_sugg`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_sugg` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Finds the Contacts a person might be: up to five, each with its reason, best first.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_contacts`
  - `careers-industry-core/inc/relationships/people.php#cic_people_why`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_is_near`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_resolve`
- Assumes:
  - `cic_people_why` gives every near Contact a reason; a reason missing from the ranking here would drop that Contact.

## `cic_people_values`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_values`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_values` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Works out the job title and Organization a person's Contact is given. It never makes an Organization.

- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_create_contact`
  - `careers-industry-core/inc/relationships/people.php#cic_people_fill`
- Reads:
  - global `cic_people_memo`: `orgs`, kept for the request
- Writes:
  - global `cic_people_memo`: `orgs`
- Assumes:
  - Only a Representative's `orgId` counts; the readers give no one else one.

## `cic_people_fill`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_fill`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_fill` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Fills an existing Contact's empty job title and Organization from what the person gave. Nothing is overwritten.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_values`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_locked`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_link`
  - `careers-industry-core/inc/relationships/people.php#cic_people_resolve`
- Writes:
  - post-meta `cic_contact_title`: only when empty
  - post-meta `cic_contact_org`: only when empty
- Assumes:
  - A refused save changes nothing and is not reported.

## `cic_people_create_contact`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_create_contact`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_create_contact` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Makes a new Contact for a person: their name, email, job title and Organization.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_values`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_create`
  - `careers-industry-core/inc/relationships/people.php#cic_people_resolve`
- Writes:
  - post `ci_contact`: published, through `cic_rel_contact_save`
  - global `cic_people_memo`: adds the new Contact to `contacts` when it is kept

## `cic_people_sources`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_sources`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_sources` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Reads, once a request, every touchpoint source one event already has, so the run looks each up without a query.

- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_log_tp`
- Reads:
  - post-meta `cic_tp_source`: one query for the event's `p:` and `o:` sources, any status but auto-draft
  - global `cic_people_memo`: `tp`, kept for the request
- Writes:
  - global `cic_people_memo`: `tp[ event key ]`
- Assumes:
  - A touchpoint in the Trash still counts as there.

## `cic_people_log_tp`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_log_tp`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_log_tp` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Logs one touchpoint from a source, by the site, unless a touchpoint already carries that source.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_sources`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_add`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_finish`
  - `careers-industry-core/inc/relationships/people.php#cic_people_org_tp`
- Writes:
  - post `ci_touchpoint`: through `cic_tp_add`, author 0 (the site), for the run and for staff's Link and Create
  - post-meta `cic_tp_source`
  - global `cic_people_memo`: the new source added to `tp`
- Assumes:
  - The event's sources are read once a request; a touchpoint written in the same request by another path isn't seen, the done keys guard that.

## `cic_people_finish`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_finish`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_finish` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Logs a person's touchpoint about their Contact, then marks their key done and takes them off the "To link" rows.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_log_tp`
  - `careers-industry-core/inc/relationships/people.php#cic_people_summary`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_create`
  - `careers-industry-core/inc/relationships/people.php#cic_people_link`
  - `careers-industry-core/inc/relationships/people.php#cic_people_resolve`
- Reads:
  - option `cic_people_done`
  - option `cic_people_held`
- Writes:
  - option `cic_people_done`
  - option `cic_people_held`: the person's row taken out
- Assumes:
  - The day is in the past: the run only runs events that are over.

## `cic_people_exhibitors`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_exhibitors`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_exhibitors` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Lists an Expo's Exhibitors: the Organizations of its confirmed Table Registrations.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_after`
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
- Reads:
  - table `cic_expo_regs`: `status = 'confirmed'`

## `cic_people_org_tp`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_org_tp`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_org_tp` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Logs an Organization's one touchpoint for an event, about the Organization alone, once ever.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_log_tp`
  - `careers-industry-core/inc/relationships/people.php#cic_people_org_summary`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_after`
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
- Reads:
  - option `cic_people_done`: the `o:` source, checked first
- Writes:
  - option `cic_people_done`: the `o:` source → the touchpoint's ID, after it is written
- Assumes:
  - Once logged, never written again for that event, even after staff delete it.

## `cic_people_resolve`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_resolve`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_resolve` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Decides what happens to one person who took part, and does it: skipped, linked to their Contact, held for staff to link, or given a new Contact.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_fill`
  - `careers-industry-core/inc/relationships/people.php#cic_people_finish`
  - `careers-industry-core/inc/relationships/people.php#cic_people_sugg`
  - `careers-industry-core/inc/relationships/people.php#cic_people_create_contact`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_is_student_user`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_for_user`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_by_email`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
- Reads:
  - option `cic_people_done`
  - option `cic_people_held`
- Writes:
  - option `cic_people_held`: the person's row, replaced in place, keeping its first `held` day
- Assumes:
  - The caller holds the `people` lock.

## `cic_people_run`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_run`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_run` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Runs one event: everyone who took part is linked, given a Contact or held, and each Organization that took part gets its touchpoint.

- Runs when:
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the `people-run` helper route
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the `people-race` helper route, twice in one request
- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_of_expo`
  - `careers-industry-core/inc/relationships/people.php#cic_people_of_review`
  - `careers-industry-core/inc/relationships/people.php#cic_people_exhibitors`
  - `careers-industry-core/inc/relationships/people.php#cic_people_event_key`
  - `careers-industry-core/inc/relationships/people.php#cic_people_resolve`
  - `careers-industry-core/inc/relationships/people.php#cic_people_org_tp`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_timing`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_is_expo_uid`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/relationships/people.php#cic_people_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/relationships/people.php#cic_people_busy`
  - `careers-industry-core/inc/relationships/people.php#cic_people_counts`
- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_people_run_post`
  - `careers-industry-core/inc/relationships/people.php#cic_people_tick`
- Reads:
  - option `cic_people_held`
- Sends:
  - log `people_logged`: subject 0, by whoever is signed in; only when someone was linked, created or held for the first time
  - response `cic_rel_busy`: `cic_people_busy()`'s WP_Error when the lock stays busy for 10 seconds, with nothing done
- Assumes:
  - The readers judge "over" at `time()`; the run also judges at `$now`, so a `$now` later than now still logs nothing still to come.

## `cic_people_tick`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_tick`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_tick` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

The daily run: every event that ended in the last 30 days goes through the run.

- Runs when:
  - call `careers-industry-core/inc/accounts/core.php`: the `cic_acct_daily` closure, after `cic_plan_tick` and before `cic_task_tick`
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the `people-run` helper route with `tick`
- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_events`
  - `careers-industry-core/inc/relationships/people.php#cic_people_in_window`
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
  - `careers-industry-core/inc/relationships/core.php#cic_rel_on`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - An event skipped because the lock was busy is tried again the next day only while it is in the window; one skipped on its last day is left for staff's "Log who took part now".

## `cic_people_answer`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_answer`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_answer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Writes the answer to a staff action on a "To link" row: what was done, the Contact, its name and how many are left to link.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_held_count`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_create`
  - `careers-industry-core/inc/relationships/people.php#cic_people_link`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people_act`

## `cic_people_lock`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_lock`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_lock` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Takes the people lock, and once it has it, forgets this request's copy of the held and done rows, so they are read from the database again.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_create`
  - `careers-industry-core/inc/relationships/people.php#cic_people_erase`
  - `careers-industry-core/inc/relationships/people.php#cic_people_later`
  - `careers-industry-core/inc/relationships/people.php#cic_people_link`
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
- Writes:
  - other `the object cache: options cic_people_held and cic_people_done, and notoptions`: this request's copy forgotten once the lock is got
- Assumes:
  - `cic_people_held` and `cic_people_done` are saved with autoload off, so neither is in `alloptions`.

## `cic_people_busy`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_busy`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_busy` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

The refusal when another run or staff action is writing the "To link" rows.

- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_create`
  - `careers-industry-core/inc/relationships/people.php#cic_people_later`
  - `careers-industry-core/inc/relationships/people.php#cic_people_link`
  - `careers-industry-core/inc/relationships/people.php#cic_people_run`
- Facts: checked, nothing to record.

## `cic_people_link`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_link`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Links a held person to the Contact staff chose from the row's suggestions, and logs their touchpoint.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_fill`
  - `careers-industry-core/inc/relationships/people.php#cic_people_finish`
  - `careers-industry-core/inc/relationships/people.php#cic_people_after`
  - `careers-industry-core/inc/relationships/people.php#cic_people_answer`
  - `careers-industry-core/inc/relationships/people.php#cic_people_busy`
  - `careers-industry-core/inc/relationships/people.php#cic_people_unlogged`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/relationships/people.php#cic_people_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people_act`
- Reads:
  - option `cic_people_held`
- Assumes:
  - The caller has checked Manage relationships.

## `cic_people_create`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_create`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_create` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Makes a new Contact for a held person, whatever the suggestions, and logs their touchpoint.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_create_contact`
  - `careers-industry-core/inc/relationships/people.php#cic_people_finish`
  - `careers-industry-core/inc/relationships/people.php#cic_people_after`
  - `careers-industry-core/inc/relationships/people.php#cic_people_answer`
  - `careers-industry-core/inc/relationships/people.php#cic_people_busy`
  - `careers-industry-core/inc/relationships/people.php#cic_people_unlogged`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/people.php#cic_people_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people_act`
- Reads:
  - option `cic_people_held`
- Assumes:
  - The caller has checked Manage relationships.

## `cic_people_after`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_after`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_after` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

After staff link or create, gives the Contact's current Organization the event's touchpoint.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_exhibitors`
  - `careers-industry-core/inc/relationships/people.php#cic_people_org_tp`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_create`
  - `careers-industry-core/inc/relationships/people.php#cic_people_link`

## `cic_people_unlogged`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_unlogged`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_unlogged` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

The refusal when a person's touchpoint couldn't be written: nothing is marked, and the row stays.

- Called by:
  - `careers-industry-core/inc/relationships/people.php#cic_people_create`
  - `careers-industry-core/inc/relationships/people.php#cic_people_link`
- Facts: checked, nothing to record.

## `cic_people_later`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_later`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_later` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Not now: takes a person off the "To link" rows and changes nothing else. The next run that covers the event holds them again.

- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_busy`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/people.php#cic_people_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people_act`
- Reads:
  - option `cic_people_held`
- Writes:
  - option `cic_people_held`: the row taken out
- Assumes:
  - The caller has checked Manage relationships.

## `cic_people_held_rows`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_held_rows`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_held_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Lists the people held to link, each with the suggestions that are still Contacts.

- Calls:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_people`
- Reads:
  - option `cic_people_held`

## `cic_people_held_count`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_held_count`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_held_count` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Counts the people held to link: all of them, or one event's.

- Called by:
  - `careers-industry-core/inc/relationships/admin.php#cic_people_section`
  - `careers-industry-core/inc/relationships/people.php#cic_people_answer`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_index_data`
- Reads:
  - option `cic_people_held`

## `cic_people_erase`

- Id: `careers-industry-core/inc/relationships/people.php#cic_people_erase`
- Page: `/codebase/careers-industry-core/inc/relationships/people/#fn-cic_people_erase` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/people.mdx`)

Privacy: removes an email's "To link" rows and its done keys.

- Runs when:
  - call `careers-industry-core/inc/privacy.php`: the `cic-contacts` eraser, with the request's email and the account's
- Calls:
  - `careers-industry-core/inc/relationships/people.php#cic_people_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_people_held`
  - option `cic_people_done`
- Writes:
  - option `cic_people_held`
  - option `cic_people_done`
