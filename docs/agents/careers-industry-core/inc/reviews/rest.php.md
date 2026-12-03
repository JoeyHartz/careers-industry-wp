# careers-industry-core/inc/reviews/rest.php

The REST API addresses of Portfolio reviews. What anyone may read about a Review Event, and the addresses students and Reviewers use to book, cancel, choose times and open a portfolio, with the checks on who may use each.

A Review Event's page does most of its work without loading a new page. When a student books a time, or a Reviewer ticks the times they offer, the page's JavaScript sends a request to the site's REST API and gets plain data back. This file adds those addresses, all starting `/wp-json/ci/v1/reviews/`.

Page: `/codebase/careers-industry-core/inc/reviews/rest/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Documented: 7. With facts: 0.

## `cic_rev_public`

- Id: `careers-industry-core/inc/reviews/rest.php#cic_rev_public`
- Page: `/codebase/careers-industry-core/inc/reviews/rest/#fn-cic_rev_public` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Builds what anyone may see of a Review Event: its title, place, times, format, Expertise Areas and booking windows. No people, links or notes.

- Facts: none recorded yet.

## `cic_rev_token`

- Id: `careers-industry-core/inc/reviews/rest.php#cic_rev_token`
- Page: `/codebase/careers-industry-core/inc/reviews/rest/#fn-cic_rev_token` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Reads the token a Reviewer's private link carries out of a request, from `token` or its short form `t`.

- Facts: none recorded yet.

## `cic_rev_rest_can`

- Id: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_can`
- Page: `/codebase/careers-industry-core/inc/reviews/rest/#fn-cic_rev_rest_can` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Decides who may use a Reviewer's sign-up addresses: its owner, whoever holds its token, or staff. Everyone else gets the same refusal, whether or not the sign-up exists.

- Facts: none recorded yet.

## `cic_rev_rest_live`

- Id: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_live`
- Page: `/codebase/careers-industry-core/inc/reviews/rest/#fn-cic_rev_rest_live` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Says whether a Review Event is open to the public by its ID: it exists, and an Event's only while that Event is Published, not Cancelled, has no password and isn't in the Trash.

- Facts: none recorded yet.

## `cic_rev_private`

- Id: `careers-industry-core/inc/reviews/rest.php#cic_rev_private`
- Page: `/codebase/careers-industry-core/inc/reviews/rest/#fn-cic_rev_private` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Wraps an answer about one person in a REST response that browsers and anything in between are told never to keep a copy of.

- Facts: none recorded yet.

## `cic_rev_rest_student`

- Id: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_student`
- Page: `/codebase/careers-industry-core/inc/reviews/rest/#fn-cic_rev_rest_student` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Decides who may use the booking addresses: a signed-in student whose account is approved.

- Facts: none recorded yet.

## `cic_rev_rest_session_can`

- Id: `careers-industry-core/inc/reviews/rest.php#cic_rev_rest_session_can`
- Page: `/codebase/careers-industry-core/inc/reviews/rest/#fn-cic_rev_rest_session_can` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/rest.mdx`)

Decides who may cancel a Review Session: its student, its Reviewer (by account or token), or staff. Everyone else gets the same refusal, whether or not the session exists.

- Facts: none recorded yet.
