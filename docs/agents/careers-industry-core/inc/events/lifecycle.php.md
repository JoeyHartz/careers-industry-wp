# careers-industry-core/inc/events/lifecycle.php

What a change to an Event does to its people. Moving their sign-ups and emailing them after a save, cancelling and restoring, and stopping an Event with people from leaving the site.

This file looks after the people of an Event when staff change it. When a save moves the Event to a new time or place, their sign-ups move with it and they get an email. When staff cancel it, everyone signed up is told. When nobody was told, staff can restore it.

Page: `/codebase/careers-industry-core/inc/events/lifecycle/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Documented: 25. With facts: 0.

## `cic_event_moved_says`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_moved_says`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_moved_says` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Turns the code that `cic_event_after_save` hands back, when it could not move an Event's people, into the sentence staff read.

- Facts: none recorded yet.

## `cic_event_change_notice_rev`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_change_notice_rev`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_change_notice_rev` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

The notice in the Details box of an Event with a Review Event: how many people will be sent an updated invite if the time or place changes.

- Facts: none recorded yet.

## `cic_event_change_notice`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_change_notice`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_change_notice` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

The notice in the Details box of a Published Event: how many people are signed up and will be emailed about a change of time or place.

- Facts: none recorded yet.

## `cic_event_move_plan`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_move_plan`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_move_plan` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Decides whether a save touches an Event's sign-up records, and whether the people get their reminder email again because the Event moved to another day.

- Facts: none recorded yet.

## `cic_event_signup_copy`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_signup_copy`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_signup_copy` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Makes the copy of an Event that each sign-up record keeps: its title, when it is, and its place, worded as a new sign-up words them.

- Facts: none recorded yet.

## `cic_event_put_time_back`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_put_time_back`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_put_time_back` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Undoes the new time of a save whose people could not be moved: the Event's start, end and all day go back as they were, and its place too when asked.

- Facts: none recorded yet.

## `cic_event_after_save`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_after_save`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_after_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

After staff save an Event's facts, brings its people along: their sign-ups follow the new start and words, people move up the waitlist, and everyone is emailed when a Published Event's time or place changed.

- Facts: none recorded yet.

## `cic_event_cancel_says`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel_says`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_cancel_says` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

The sentence on the cancel confirmation of an Event without a Review Event: how many people cancelling will email.

- Facts: none recorded yet.

## `cic_event_cancel_sentence`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel_sentence`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_cancel_sentence` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Picks the cancel confirmation's sentence: the sign-ups' one, or for an Event with a Review Event, one that names the people booked, reviewing or on its waitlist.

- Facts: none recorded yet.

## `cic_event_rev_told`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_rev_told`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_rev_told` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Works out how many of a Review Event's people a cancel told, counting anyone who joined while the cancel was waiting its turn.

- Facts: none recorded yet.

## `cic_event_mailed_says`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_mailed_says`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_mailed_says` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Writes "N people were emailed." for a cancelled Event.

- Facts: none recorded yet.

## `cic_event_cancel`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_cancel`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_cancel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Cancels a Published Event that has not passed. Every live sign-up is closed and its person emailed, its Review Event is cancelled first, and the Event keeps its page, marked Cancelled, but leaves the lists.

- Facts: none recorded yet.

## `cic_event_restore`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_restore`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_restore` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Brings back a Cancelled Event whose cancel emailed nobody: it is no longer Cancelled, it is back in the lists, and its Review Event is open again.

- Facts: none recorded yet.

## `cic_event_leave_decision`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_decision`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_leave_decision` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Decides whether an Event may move from one post status to another: a Published Event with people may not leave Published.

- Facts: none recorded yet.

## `cic_event_leave_refusal`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_refusal`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_leave_refusal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Asks, for an Event as it is stored now, whether it may move to another status, and gives the sentence that refuses it if not.

- Facts: none recorded yet.

## `cic_event_held`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_held`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_held` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Remembers, for the rest of one request, that a save tried to take an Event out of Published and was refused.

- Facts: none recorded yet.

## `cic_event_leave_record`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_leave_record`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_leave_record` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Saves a refusal on the Event, so the Details box and the block editor can show it.

- Facts: none recorded yet.

## `cic_event_delete_counts`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_counts`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_delete_counts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Counts what a permanent delete of an Event takes with it: its sign-up records, and its Review Event's Reviewers and Review Sessions.

- Facts: none recorded yet.

## `cic_event_delete_count`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_count`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_delete_count` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Adds up `cic_event_delete_counts` into one number: how many records a permanent delete must confirm.

- Facts: none recorded yet.

## `cic_event_delete_parts`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_parts`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_delete_parts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Words what a permanent delete also takes, naming only the parts there are: "2 sign-up records and 4 Review Sessions".

- Facts: none recorded yet.

## `cic_event_delete_says`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_says`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_delete_says` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

The sentence on the permanent delete confirmation: what deleting the Event also deletes, and that it can't be undone.

- Facts: none recorded yet.

## `cic_event_kept_says`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_kept_says`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_kept_says` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

What Empty Trash or a bulk Delete Permanently says about the Events it kept because they have records.

- Facts: none recorded yet.

## `cic_event_bulk_delete_split`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_bulk_delete_split`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_bulk_delete_split` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Sorts the posts of an Empty Trash or a bulk Delete Permanently: Events in the Trash with records are kept, the others deleted, and anything else is left alone.

- Facts: none recorded yet.

## `cic_event_delete_allowed`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_delete_allowed`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_delete_allowed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Remembers, for one request, that staff confirmed the permanent delete of an Event on the confirmation screen.

- Facts: none recorded yet.

## `cic_event_rest_status`

- Id: `careers-industry-core/inc/events/lifecycle.php#cic_event_rest_status`
- Page: `/codebase/careers-industry-core/inc/events/lifecycle/#fn-cic_event_rest_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/lifecycle.mdx`)

Works out which status a save through the REST API asks for: the one it sends or the one stored, with a Published date still to come counted as scheduled.

- Facts: none recorded yet.
