# careers-industry-core/inc/expo/reps.php

A Representative's own link. Who a link belongs to, what it shows, the email that sends it, and the address that answers it.

A Representative is a person named on a Table Registration as staffing the organization's table at the Expo. Many of them have no account on the site, so they can't sign in to see their day.

Page: `/codebase/careers-industry-core/inc/expo/reps/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/reps.mdx`)

Documented: 5. With facts: 5.

## `cic_expo_rep_by_token`

- Id: `careers-industry-core/inc/expo/reps.php#cic_expo_rep_by_token`
- Page: `/codebase/careers-industry-core/inc/expo/reps/#fn-cic_expo_rep_by_token` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/reps.mdx`)

Finds the Representative a link belongs to, from the ID and token in it. A wrong token, or an ID that isn't there, gives nothing.

- Runs when:
  - rest `GET /ci/v1/expo/rep`: from the route callback in this file
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_reps`: the row by its id: id, reg_id, user_id, name, email, token
- Assumes:
  - Null for an id below 1, an empty token, a missing row, a row with an empty token, or a token that `hash_equals` finds different.

## `cic_expo_rep_link`

- Id: `careers-industry-core/inc/expo/reps.php#cic_expo_rep_link`
- Page: `/codebase/careers-industry-core/inc/expo/reps/#fn-cic_expo_rep_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/reps.mdx`)

Makes a Representative's own link: the Expo page's address with their ID and token added.

- Calls:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_for`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`
- Reads:
  - post `the Expo page`: its permalink, through `cic_expo_page_url`
- Assumes:
  - It appends `?rep=<id>&t=<token>` to the page's permalink as text, so a permalink that already has a query string (plain permalinks) gets a second `?`.
  - An empty string when there is no Expo page.

Known quirks:

- **bug, open** (`expo-rep-link-plain-query-string`, found batch 2 (Expo)): The Representative link adds `?rep=...&t=...` as plain text. With plain permalinks, where the Expo page URL already has `?page_id=`, the link gets a second '?'.

  `cic_expo_invite_link` builds its link with `add_query_arg`, which picks ? or & as needed. `cic_expo_rep_link` joins the strings. This works with the live site's pretty permalinks. With plain permalinks, `rep` would be swallowed into `page_id` and the link would not work.

  Evidence: careers-industry-core/inc/expo/reps.php:39; compare careers-industry-core/inc/expo/program.php:859-866, which uses add_query_arg.

## `cic_expo_rep_context`

- Id: `careers-industry-core/inc/expo/reps.php#cic_expo_rep_context`
- Page: `/codebase/careers-industry-core/inc/expo/reps/#fn-cic_expo_rep_context` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/reps.mdx`)

Finds a Representative's Table Registration and its Expo, while the link still works. Otherwise gives nothing.

- Runs when:
  - rest `GET /ci/v1/expo/rep`: from the route callback in this file
- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_get`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_rep_link_live`
- Called by:
  - `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`
- Reads:
  - table `wp_cic_expo_regs`: the Representative's Table Registration, through `cic_expo_reg_get`
  - table `wp_cic_expo_expos`: its Expo, through `cic_expo_get`
- Assumes:
  - Only a registration that is `confirmed` or `withdraw_req` counts.
  - Null once `cic_expo_rep_link_live` says the link is over for the Expo (cancelled, or ended more than 7 days ago).

## `cic_expo_rep_front`

- Id: `careers-industry-core/inc/expo/reps.php#cic_expo_rep_front`
- Page: `/codebase/careers-industry-core/inc/expo/reps/#fn-cic_expo_rep_front` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/reps.mdx`)

Builds what a Representative's link shows: their name, the organization, the table, the Expo's details, the registration's status and a read-only My Expo. Nothing else.

- Runs when:
  - rest `GET /ci/v1/expo/rep`: from the route callback in this file
- Calls:
  - `careers-industry-core/inc/expo/reps.php#cic_expo_rep_context`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_org_name`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_for`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_rep_who`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_regs`: through `cic_expo_rep_context`
  - table `wp_cic_expo_expos`: through `cic_expo_rep_context`
  - other `Partner Organization`: its name, through `cic_expo_org_name`
  - table `wp_cic_expo_entries`: the read-only My Expo, through `cic_expo_my_for`
  - table `wp_cic_expo_people`: the Program Items they present or accepted a Panel on, matched by account or email, through `cic_expo_rep_who`
  - table `wp_cic_expo_items`: published items, through `cic_expo_rep_who` and `cic_expo_my_for`
  - table `wp_cic_expo_spaces`: through `cic_expo_my_for`
- Assumes:
  - It hands back name, org, table, the Expo's title, start, end, venue and address, the registration's status, and `my`; no student, other Representative or email address.

## `cic_expo_reps_mail`

- Id: `careers-industry-core/inc/expo/reps.php#cic_expo_reps_mail`
- Page: `/codebase/careers-industry-core/inc/expo/reps/#fn-cic_expo_reps_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/reps.mdx`)

Emails each Representative of a confirmed Table Registration their own link, once each. A Representative added later gets theirs the next time it runs.

- Calls:
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail_context`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/reps.php#cic_expo_rep_link`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_mail_vars`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_page_url`
  - `careers-industry-core/inc/accounts/external.php#cic_join_url`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
- Called by:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_act`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_reg_update`
- Reads:
  - table `wp_cic_expo_reps`: the registration's Representatives with `sent = 0`
  - other `users`: whether an account uses each address, through `get_user_by`
  - table `wp_cic_expo_expos`: through `cic_expo_mail_context`
  - post `ci_org`: the organization name, through `cic_expo_mail_context`
  - post `the Expo page`: through `cic_expo_rep_link` and `cic_expo_page_url`
- Writes:
  - table `wp_cic_expo_reps`: `sent` set to 1 to claim each row before queueing, and back to 0 when the queue refused it
  - table `wp_cic_mailq`: the queued email, through `cic_email_queue`
- Sends:
  - email `expo_rep_confirmed`: queued, once to each Representative with a valid address, with their link; the account line and join link only when no account uses the address
- Assumes:
  - Nothing for a registration that isn't `confirmed`, or when `cic_expo_mail_context` finds no Expo.
  - A Representative is left unsent when there is no Expo page, so a later save sends it.
  - Of two saves at once, only the one whose claim changes the row queues the email.
