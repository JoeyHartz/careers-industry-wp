# careers-industry-core/inc/reviews/rest.php

The REST API addresses of Portfolio reviews. What anyone may read about a Review Event, and the addresses students and Reviewers use to book, cancel, choose times and open a portfolio, with the checks on who may use each.

A Review Event's page does most of its work without loading a new page. When a student books a time, or a Reviewer ticks the times they offer, the page's JavaScript sends a request to the site's REST API and gets plain data back. This file adds those addresses, all starting `/wp-json/ci/v1/reviews/`.

Page: `/codebase/careers-industry-core/inc/reviews/rest/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Documented: 7. With facts: 7.

## `cic_rev_public`

- Id: `careers-industry-core/inc/reviews/rest.php#cic_rev_public`
- Page: `/codebase/careers-industry-core/inc/reviews/rest/#fn-cic_rev_public` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Builds what anyone may see of a Review Event: its title, place, times, format, Expertise Areas and booking windows. No people, links or notes.

- Runs when:
  - rest `GET /ci/v1/reviews/(?P<slug>[a-z0-9-]+)`: from the route callback: the whole answer for a signed-out visitor, the start of it for a signed-in one
- Calls:
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_timing`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_format`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_areas`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_areas`
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_event_open`
- Called by:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_front`
- Reads:
  - table `wp_cic_rev_reviewers`: the approved Reviewers' areas and times, through `cic_rev_event_areas` and `cic_rev_event_open`
  - table `wp_cic_rev_sessions`: booked sessions, through `cic_rev_event_open`
  - option `cic_rev_areas`: through `cic_rev_areas`
- Assumes:
  - The caller has checked the row may be shown (not cancelled, its Event live): it returns the same facts for any row.
  - `signup_close` and `book_close` are the same moment (`close`).

## `cic_rev_token`

- Id: `careers-industry-core/inc/reviews/rest.php#cic_rev_token`
- Page: `/codebase/careers-industry-core/inc/reviews/rest/#fn-cic_rev_token` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Reads the token a Reviewer's private link carries out of a request, from `token` or its short form `t`.

- Runs when:
  - rest `DELETE /ci/v1/reviews/reviewer/(?P<rid>\d+)`: from the route callback
  - rest `DELETE /ci/v1/reviews/session/(?P<sid>\d+)`: from the route callback
  - rest `POST /ci/v1/reviews/reviewer/(?P<rid>\d+)/terms`: from the route callback
  - rest `GET /ci/v1/reviews/session/(?P<sid>\d+)/portfolio`: from its permission callback
- Called by:
  - `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`
  - `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`
- Reads:
  - request `token`: else `t`, from the body or the query

## `cic_rev_rest_can`

- Id: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`
- Page: `/codebase/careers-industry-core/inc/reviews/rest/#fn-cic_rev_rest_can` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Decides who may use a Reviewer's sign-up addresses: its owner, whoever holds its token, or staff. Everyone else gets the same refusal, whether or not the sign-up exists.

- Runs when:
  - rest `GET /ci/v1/reviews/reviewer/(?P<rid>\d+)`: the permission callback
  - rest `PATCH /ci/v1/reviews/reviewer/(?P<rid>\d+)`: the permission callback
  - rest `DELETE /ci/v1/reviews/reviewer/(?P<rid>\d+)`: the permission callback
  - rest `POST /ci/v1/reviews/reviewer/(?P<rid>\d+)/copy`: the permission callback
  - rest `POST /ci/v1/reviews/reviewer/(?P<rid>\d+)/terms`: the permission callback
- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer_can`
  - `careers-industry-core/inc/reviews/rest.php#cic_rev_token`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `rid`
  - request `token`: or `t`, through `cic_rev_token`
- Writes:
  - table `wp_cic_rev_reviewers`: through `cic_rev_reviewer_can` → `cic_rev_claim`, even on a GET
- Sends:
  - response `cic_rev_forbidden`: `This link doesn’t work.`, 401 signed out or 403 signed in, the same for a sign-up that doesn't exist
- Assumes:
  - For cookie sign-in, WordPress has already checked the REST nonce: without it the request counts as signed out.

## `cic_rev_rest_live`

- Id: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_live`
- Page: `/codebase/careers-industry-core/inc/reviews/rest/#fn-cic_rev_rest_live` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Says whether a Review Event is open to the public by its ID: it exists, and an Event's only while that Event is Published, not Cancelled, has no password and isn't in the Trash.

- Runs when:
  - rest `PATCH /ci/v1/reviews/reviewer/(?P<rid>\d+)`: from the route callback
  - rest `POST /ci/v1/reviews/reviewer/(?P<rid>\d+)/copy`: from the route callback
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/book`: from the route callback
  - rest `PATCH /ci/v1/reviews/session/(?P<sid>\d+)`: from the route callback
- Calls:
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev_live`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_rev_events`
  - post `ci_event`: an Event's Review Event: its Event's status, password and `cic_ev_cancelled`, through `cic_event_rev_live`
- Assumes:
  - `$event_id` is a Review Event ID, not a slug: a row found by slug does not count.

Known quirks:

- **question, open** (`rev-rest-live-not-on-four-change-routes`, found batch 1 (Reviews)): `cic_rev_rest_live`'s comment says a route that books or changes something answers as if the Review Event did not exist when its Event isn't live (B7). Four change routes don't call it: DELETE `reviewer/<rid>`, DELETE `session/<sid>`, DELETE `waitlist` and POST `reviewer/<rid>/terms`.

  DELETE `reviewer/<rid>` withdraws (through `cic_rev_withdraw` → `reviewer_withdrew`), and DELETE `session/<sid>` cancels (through `cic_rev_cancel`). Neither checks B7 on the way. Letting people cancel or withdraw while an Event is unpublished may be on purpose, but no comment says so. POST `waitlist` is covered inside `cic_rev_wait_join` (`cic_rev_is_bookable`), though it answers 400 `Booking for this event isn’t open.` rather than 404. The two GET routes only read, so the comment doesn't cover them.

  Evidence: careers-industry-core/inc/reviews/rest.php:83-91, careers-industry-core/inc/reviews/rest.php:139-155, careers-industry-core/inc/reviews/rest.php:266-277, careers-industry-core/inc/reviews/rest.php:311-328, careers-industry-core/inc/reviews/rest.php:333-353.
- **comment-mismatch, open** (`rev-rest-live-comment-omits-password`, found batch 1 (Reviews)): `cic_rev_rest_live`'s comment lists the conditions as Published, not Cancelled and not in the Trash, but `cic_event_rev_live` also refuses an Event that has a password.

  Evidence: careers-industry-core/inc/reviews/rest.php:84-86, careers-industry-core/inc/events/booking.php:349.

## `cic_rev_private`

- Id: `careers-industry-core/inc/reviews/rest.php#cic_rev_private`
- Page: `/codebase/careers-industry-core/inc/reviews/rest/#fn-cic_rev_private` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Wraps an answer about one person in a REST response that browsers and anything in between are told never to keep a copy of.

- Runs when:
  - rest `GET, PATCH, DELETE /ci/v1/reviews/reviewer/(?P<rid>\d+)`: the callbacks' answers
  - rest `POST /ci/v1/reviews/reviewer/(?P<rid>\d+)/copy`: its answer
  - rest `POST /ci/v1/reviews/reviewer/(?P<rid>\d+)/terms`: its answer
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/book`: its answer
  - rest `POST, DELETE /ci/v1/reviews/(?P<id>[a-f0-9]{32})/waitlist`: the callbacks' answers
  - rest `PATCH, DELETE /ci/v1/reviews/session/(?P<sid>\d+)`: the callbacks' answers
  - rest `GET, POST /ci/v1/reviews/survey/(?P<sid>\d+)`: the Session Survey's answer (`survey.php`)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `WP_REST_Response`: `$data` with `$status` (default 200)
  - header `Cache-Control: no-store, private`

## `cic_rev_rest_student`

- Id: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_student`
- Page: `/codebase/careers-industry-core/inc/reviews/rest/#fn-cic_rev_rest_student` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Decides who may use the booking addresses: a signed-in student whose account is approved.

- Runs when:
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/book`: the permission callback
  - rest `POST /ci/v1/reviews/(?P<id>[a-f0-9]{32})/waitlist`: the permission callback
  - rest `DELETE /ci/v1/reviews/(?P<id>[a-f0-9]{32})/waitlist`: the permission callback
  - rest `PATCH /ci/v1/reviews/session/(?P<sid>\d+)`: the permission callback
- Calls:
  - `careers-industry-core/inc/reviews/sessions.php#cic_rev_is_student`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - response `cic_rev_forbidden`: `Sign in with an approved student account to book a review.`, 401 signed out or 403 signed in
- Assumes:
  - For cookie sign-in, WordPress has already checked the REST nonce. It does not check that the student owns the session or that the Review Event is live: the callbacks do.

## `cic_rev_rest_session_can`

- Id: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`
- Page: `/codebase/careers-industry-core/inc/reviews/rest/#fn-cic_rev_rest_session_can` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Decides who may cancel a Review Session: its student, its Reviewer (by account or token), or staff. Everyone else gets the same refusal, whether or not the session exists.

- Runs when:
  - rest `DELETE /ci/v1/reviews/session/(?P<sid>\d+)`: the permission callback
- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_session_can`
  - `careers-industry-core/inc/reviews/rest.php#cic_rev_token`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `sid`
  - request `token`: or `t`, through `cic_rev_token`
- Writes:
  - table `wp_cic_rev_reviewers`: through `cic_rev_session_can` → `cic_rev_reviewer_can` → `cic_rev_claim`
- Sends:
  - response `cic_rev_forbidden`: `This link doesn’t work.`, 401 signed out or 403 signed in, the same for a session that doesn't exist
