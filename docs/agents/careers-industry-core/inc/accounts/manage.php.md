# careers-industry-core/inc/accounts/manage.php

Managing what someone sent from their account page. Cancelling and moving advising appointments, adding a follow-up to an inquiry, whether a record and an email are really theirs, and the Events open for sign-up on the Events tab.

People send things to Industry Relations from the site: advising requests, booked from the adviser's open hours, and inquiries, sent through the contact form. Once they have an account, their account page lists what they sent. This file lets them act on it there: cancel an advising appointment, move it to another open time, or add a follow-up to an inquiry.

Page: `/codebase/careers-industry-core/inc/accounts/manage/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/manage.mdx`)

Documented: 3. With facts: 3.

## `cic_me_owns`

- Id: `careers-industry-core/inc/accounts/manage.php#cic_me_owns`
- Page: `/codebase/careers-industry-core/inc/accounts/manage/#fn-cic_me_owns` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/manage.mdx`)

Says whether an advising request or an inquiry belongs to an account: it was sent while that account was signed in, or from that account's email, if the site knows the email is theirs.

- Runs when:
  - rest `POST /ci/v1/me/advising/cancel`: from the route callback, with `ci_adv_request`
  - rest `POST /ci/v1/me/advising/move`: from the route callback, with `ci_adv_request`
  - rest `POST /ci/v1/me/inquiry/followup`: from the route callback, with `ci_inquiry`
- Calls:
  - `careers-industry-core/inc/accounts/manage.php#cic_email_verified`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_adv_request`: its post type, which must match `$type`
  - post `ci_inquiry`: its post type, which must match `$type`
  - post-meta `ci_user`: the account that sent it while signed in
  - post-meta `ci_email`: compared without regard to capitals, only when the account's email is proven
- Assumes:
  - The callers answer the same 404 for a record that is missing and one that isn't theirs.

## `cic_email_verified`

- Id: `careers-industry-core/inc/accounts/manage.php#cic_email_verified`
- Page: `/codebase/careers-industry-core/inc/accounts/manage/#fn-cic_email_verified` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/manage.mdx`)

Says whether an account's email is proven to be theirs, so records sent from that email can be treated as theirs.

- Runs when:
  - hook `delete_user`: the `delete_user` hook in `privacy.php`, to decide whether records are matched by email
- Calls:
  - `careers-industry-core/inc/accounts/external.php#cic_is_external`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`
  - `careers-industry-core/inc/accounts/manage.php#cic_me_owns`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_advising`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_inquiries`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_verified_email`
  - `careers-industry-core/inc/expo/program.php#cic_expo_account_for`
  - `careers-industry-core/inc/expo/program.php#cic_expo_invite_mine`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_claim`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_mine`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewing`
- Reads:
  - user-meta `cic_email_ok`: only for partner and alumni accounts (`cic_ext`); any NetID account counts as proven
- Assumes:
  - Takes an account ID or a `WP_User`. A NetID account's email is taken as proven by campus sign-in, whatever its status.

## `cic_me_open_events`

- Id: `careers-industry-core/inc/accounts/manage.php#cic_me_open_events`
- Page: `/codebase/careers-industry-core/inc/accounts/manage/#fn-cic_me_open_events` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/accounts/manage.mdx`)

Lists up to 30 upcoming Events that take sign-ups on the site, for the account page's Events tab, with whether this person signed up and how many places are left.

- Calls:
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_map`
  - `careers-industry-core/inc/events.php#cic_events_for_site`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_cap`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_counts`
  - `careers-industry-core/inc/accounts/signups.php#cic_signup_when`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
- Reads:
  - table `wp_cic_signups`: this person's sign-ups (through `cic_signup_map`) and each Event's counts (through `cic_signup_counts`)
  - transient `cic_ev_site`: the upcoming Events, through `cic_events_for_site`
  - post `ci_event`: each Event's limit, through `cic_signup_cap`
- Assumes:
  - Stops at 30 Events that take sign-ups and haven't started, before reading their limits and counts. The sign-up route checks limits again, so `full` and `spots` are for display only.
