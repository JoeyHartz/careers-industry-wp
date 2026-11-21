# Session Changes are the only writer of Review Session state; the Review Event lifecycle only decides

Booking, cancelling, moving, withdrawing, cancelling a Review Event, shifting it and erasing a person each used to take (or skip) the event lock, write sessions, bump the invite SEQUENCE and choose who to email in their own way, so the same rule was fixed in several places and the privacy erasers cancelled sessions without the lock and alerted staff once per session. Now every change to Review Sessions is a Session Change: one cause, touching exactly one Review Event, applied by a single entry point that takes that event's lock, re-reads the facts, asks a pure planner what to write and who to tell (given `now`), and applies the plan. It is the only code that writes session status, Slots, SEQUENCE or invites, and on `event_moved`, `event_cancelled`, `zoom_changed` and `event_place_changed` it also writes the Review Event row (its time and status, including the ID change on a date change, ADR 0001; its Zoom link; its place), because those writes must share the lock with the sessions' and come before the invites rendered from the row: an updated invite must show the new link or place, and a booking made meanwhile must land on the row as it ends up. The Review Event lifecycle module decides whether a calendar change is applied, flagged or kept, owns status policy and staff alerts about the event, and then asks for a Session Change; it never writes sessions itself. Permission checks stay at the entry points (REST, admin, signed links); the Session Change trusts its caller.

## Considered Options

- **Callers hold the lock and the module assumes it.** Rejected: that is how the lock got skipped.
- **A public plan (dry runs, batching, plugin filters on the plan, caller-supplied writes under the lock).** Rejected: no second adapter needs it, and caller-supplied writes undo the locality.
- **One Session Change spanning several Review Events with ordered locks.** Rejected: an eraser loops one Review Event at a time instead; "exactly one lock" is the simpler invariant.

## Consequences

- `dev/checks.php` tests the planner with literal facts; the database and mail are applied directly and covered by e2e smoke tests only.
- The internal hooks `cic_rev_booked`, `cic_rev_cancelled`, `cic_rev_withdrawn` and `cic_rev_alert` are replaced by direct calls.
- `cic_rev_booked` returned (2026-11-19) as a notification fired after a booking's Session Change, outside the lock; its listeners (the Expo signs the student up to attend) write no Review Session state.
- A busy lock means nothing changed; privacy erasers report not-done so WordPress retries them.
