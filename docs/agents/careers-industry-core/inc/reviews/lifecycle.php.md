# careers-industry-core/inc/reviews/lifecycle.php

What a Review Event's status allows and when each of its windows opens and closes, and staff's Shift and Cancel for a whole Review Event.

A Review Event is always in one of three statuses: `active`, `moved` or `cancelled`. `active` is the usual one. `moved` means its Event or the Expo has a new time that the Review Event hasn't taken yet. `cancelled` means staff cancelled it.

Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Functions: 10. Documented: 10. With facts: 0.

## `cic_rev_timing`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_timing`
- Lines: 23–39, hash `404ae8a01a`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_timing` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Works out every "when" about a Review Event at one moment: when booking opens and closes, whether it is bookable now, whether it is over, and whether reminders are due.

- Facts: none recorded yet.

## `cic_rev_session_end`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_session_end`
- Lines: 42–44, hash `8578cba541`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_session_end` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Works out when a Review Session ends: one Slot after it starts.

- Facts: none recorded yet.

## `cic_rev_same_day`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_same_day`
- Lines: 47–49, hash `8527c481b8`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_same_day` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Says whether two moments fall on the same calendar day in a given time zone.

- Facts: none recorded yet.

## `cic_rev_takes_changes`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_takes_changes`
- Lines: 54–56, hash `68ac95b99f`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_takes_changes` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Says whether a Review Event takes bookings and changes that add or move Review Sessions. Only an `active` one does.

- Facts: none recorded yet.

## `cic_rev_is_bookable`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_bookable`
- Lines: 62–64, hash `3bd0fc5473`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_is_bookable` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Says whether students can book a Review Event right now: booking is open, and an Event's Review Event only while its Event is open to the public.

- Facts: none recorded yet.

## `cic_rev_is_listed`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_listed`
- Lines: 70–72, hash `e7fd033958`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_is_listed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Says whether a Review Event shows in the lists: while it is `active` or waiting on a move, and an Event's only while its Event is open to the public.

- Facts: none recorded yet.

## `cic_rev_is_cancelled`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
- Lines: 75–77, hash `876298cc3b`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_is_cancelled` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Says whether staff cancelled a Review Event.

- Facts: none recorded yet.

## `cic_rev_shift_blocked`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift_blocked`
- Lines: 82–91, hash `14471edfb0`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_shift_blocked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Says why staff can't Shift a moved Review Event to its new time, or gives an empty string when they can.

- Facts: none recorded yet.

## `cic_rev_shift`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_shift`
- Lines: 100–108, hash `7f1ac7a509`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_shift` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Staff's Shift: moves a moved Review Event to its new time, with every Reviewer's offered times and every booked Review Session, through the Session Change `event_moved`.

- Facts: none recorded yet.

## `cic_rev_cancel_event`

- Id: `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_cancel_event`
- Lines: 114–116, hash `2f6fef5486`
- Page: `/codebase/careers-industry-core/inc/reviews/lifecycle/#fn-cic_rev_cancel_event` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/lifecycle.mdx`)

Staff cancel a whole Review Event, through the Session Change `event_cancelled`: every session still to come is cancelled and everyone it touched is emailed once.

- Facts: none recorded yet.
