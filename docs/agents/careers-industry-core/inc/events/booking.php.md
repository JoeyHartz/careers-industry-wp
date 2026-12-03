# careers-industry-core/inc/events/booking.php

Booking. The Review Event a Portfolio Reviews Event owns when students book Review Sessions, how it follows its Event, and when it is open to the public.

Most Events take sign-ups: a student presses Sign up and has a place. A Portfolio Reviews Event can have booking on instead. Then students book a Review Session with a Reviewer, in a Slot of its time.

Page: `/codebase/careers-industry-core/inc/events/booking/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Functions: 14. Documented: 14. With facts: 0.

## `cic_event_rev_uid`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_uid`
- Lines: 16–18, hash `72ea8eba1f`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_uid` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Makes the name an Event's Review Event has in the table: `event-` and the Event's ID, like `event-7`.

- Facts: none recorded yet.

## `cic_event_rev_event_id`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_event_id`
- Lines: 21–23, hash `8e4a135775`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_event_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Reads which Event a Review Event belongs to from its name: `event-7` gives 7, and the Expo's names give 0.

- Facts: none recorded yet.

## `cic_event_rev`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev`
- Lines: 26–32, hash `5ffe07a3f4`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Finds an Event's Review Event: its row, with its settings read, or `null` when it has none.

- Facts: none recorded yet.

## `cic_event_rev_copy`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_copy`
- Lines: 41–49, hash `b3445e54bc`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_copy` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Picks what a Review Event copies from its Event: the title, place, description, page address and whether it is all day. The title, place and address are cut to fit the table's columns; the description is not cut.

- Facts: none recorded yet.

## `cic_event_rev_ensure`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_ensure`
- Lines: 58–102, hash `b48fe39c20`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_ensure` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Makes an Event's Review Event if it should have one and doesn't yet: a Published Event, not Past or Cancelled, with booking on.

- Facts: none recorded yet.

## `cic_event_rev_place_told`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_place_told`
- Lines: 109–111, hash `1866d97cb6`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_place_told` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Says whether a new place for an Event is told to the people booked on its Review Event, or only copied quietly.

- Facts: none recorded yet.

## `cic_event_rev_follow`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_follow`
- Lines: 132–226, hash `ceeaa6748e`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_follow` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

After a save, brings an Event's Review Event in step with it. New words are copied quietly. A new time moves its Slots and Review Sessions and sends updated invites, and a new place is told to the people booked.

- Facts: none recorded yet.

## `cic_event_rev_counts`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_counts`
- Lines: 234–247, hash `594c4d720e`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_counts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Counts what hangs off a Review Event: its Reviewers, its Review Sessions, those still to come, its waitlist, and the people it has now.

- Facts: none recorded yet.

## `cic_event_booking_refusal`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_booking_refusal`
- Lines: 257–270, hash `9964c11e8f`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_booking_refusal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Decides whether a save may change an Event's booking, and gives the sentence that refuses it if not.

- Facts: none recorded yet.

## `cic_event_rev_move_kind`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_move_kind`
- Lines: 281–286, hash `5cbfdc41f5`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_move_kind` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Decides what a save does to a Review Event's time: nothing, take the new time quietly, or move its Slots and Review Sessions.

- Facts: none recorded yet.

## `cic_event_rev_drop`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_drop`
- Lines: 295–322, hash `060331e2cf`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_drop` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Deletes an Event's Review Event when staff turn booking off and nobody is attached to it.

- Facts: none recorded yet.

## `cic_event_rev_live_for`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_live_for`
- Lines: 330–332, hash `f6ec19e44f`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_live_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Decides whether a Review Event is open to the public, from its Event's facts: only while the Event is Published, not Cancelled and has no password.

- Facts: none recorded yet.

## `cic_event_rev_live`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_live`
- Lines: 340–350, hash `682cc11445`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_live` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Says whether a Review Event is open to the public now, reading its Event each time.

- Facts: none recorded yet.

## `cic_event_rev_delete`

- Id: `careers-industry-core/inc/events/booking.php#cic_event_rev_delete`
- Lines: 362–389, hash `12dde59fda`
- Page: `/codebase/careers-industry-core/inc/events/booking/#fn-cic_event_rev_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/booking.mdx`)

Deletes a Review Event and everything of it: survey answers, Review Sessions, Reviewers, waitlist, and the row itself.

- Facts: none recorded yet.
