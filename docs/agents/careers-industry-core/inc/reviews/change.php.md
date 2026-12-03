# careers-industry-core/inc/reviews/change.php

Session Changes. The one road every change to Review Sessions takes, from booking and cancelling to moving a whole Review Event, and how it decides who is emailed.

A Review Session changes for many reasons. A student books or cancels. A Reviewer cancels, withdraws or moves to Zoom. Staff move a session or cancel the whole Review Event. The Review Event's Event moves, or its place changes. Someone asks for their data to be erased. Each of these is one Session Change, and this file carries out every one of them.

Page: `/codebase/careers-industry-core/inc/reviews/change/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/index.mdx`)

Documented: 9. With facts: 0.

## `cic_rev_with_event`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_with_event`
- Page: `/codebase/careers-industry-core/inc/reviews/change/lock-and-facts/#fn-cic_rev_with_event` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/lock-and-facts.mdx`)

Runs a piece of code while holding one Review Event's lock, so no other change to that Review Event can happen in between. If the lock stays busy, it runs nothing and says so.

- Facts: none recorded yet.

## `cic_rev_change`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change`
- Page: `/codebase/careers-industry-core/inc/reviews/change/lock-and-facts/#fn-cic_rev_change` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/lock-and-facts.mdx`)

Carries out one Session Change from start to end: finds the Review Event, takes its lock, reads the facts, plans, writes, lets go, then emails and tells.

- Facts: none recorded yet.

## `cic_rev_change_event_id`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change_event_id`
- Page: `/codebase/careers-industry-core/inc/reviews/change/lock-and-facts/#fn-cic_rev_change_event_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/lock-and-facts.mdx`)

Finds which Review Event a change touches, from the session, sign-up or Review Event it names, before the lock is taken.

- Facts: none recorded yet.

## `cic_rev_change_none`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change_none`
- Page: `/codebase/careers-industry-core/inc/reviews/change/lock-and-facts/#fn-cic_rev_change_none` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/lock-and-facts.mdx`)

Picks the message for a change that names something that doesn't exist: "No such review.", "No such sign-up." or "No such review event."

- Facts: none recorded yet.

## `cic_rev_change_facts`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change_facts`
- Page: `/codebase/careers-industry-core/inc/reviews/change/lock-and-facts/#fn-cic_rev_change_facts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/lock-and-facts.mdx`)

Reads, under the lock, everything the plan needs to decide a change: the Review Event, the sessions involved, their Reviewers, the waitlist and the student's own bookings.

- Facts: none recorded yet.

## `cic_rev_change_plan`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change_plan`
- Page: `/codebase/careers-industry-core/inc/reviews/change/the-plan/#fn-cic_rev_change_plan` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/the-plan.mdx`)

Decides what one Session Change does, from the facts and the time: refuse it with a reason, or list what to write to the Review Event, its Reviewers and its Review Sessions, and who to email.

- Facts: none recorded yet.

## `cic_rev_change_write`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change_write`
- Page: `/codebase/careers-industry-core/inc/reviews/change/writing-and-telling/#fn-cic_rev_change_write` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/writing-and-telling.mdx`)

Saves a plan to the database as one transaction: a new session, the Review Event, its Reviewers and its sessions, and a new ID if it has one. If any write fails, every write before it is undone.

- Facts: none recorded yet.

## `cic_rev_change_tell`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change_tell`
- Page: `/codebase/careers-industry-core/inc/reviews/change/writing-and-telling/#fn-cic_rev_change_tell` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/writing-and-telling.mdx`)

After the lock is let go, carries out the telling part of a plan: each email, the staff alert, the waitlist, the log, and fresh lists for the site.

- Facts: none recorded yet.

## `cic_rev_change_mail`

- Id: `careers-industry-core/inc/reviews/change.php#cic_rev_change_mail`
- Page: `/codebase/careers-industry-core/inc/reviews/change/writing-and-telling/#fn-cic_rev_change_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/change/writing-and-telling.mdx`)

Sends one email of a plan: finds who it goes to, fills in its words, adds a calendar invite or cancellation for its sessions, and sends it at once or puts it in the waiting list.

- Facts: none recorded yet.
