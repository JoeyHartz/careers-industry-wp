# Review Events are identified by Webtools UID and date, not by title and location

Elsewhere on the site an Event's key is a hash of its title and location (`cic_ev_key()`), and event sign-ups add its start time. A Review Event carries far more state: Reviewers, Availability, Review Sessions, surveys. With the usual key, any staff edit in Webtools (a reworded title, a new room, a time shifted by 15 minutes) would orphan all of it and look like one event deleted and another created. So a Review Event is identified by the Webtools UID (the ICS `UID`, or the RSS `guid` on the fallback feed) plus the date of the occurrence. The UID survives edits, and the date separates the occurrences of a recurring series.

## Consequences

- A change of time or location attaches to the same Review Event and is applied automatically: Availability and Review Sessions move with it, people booked get updated invites, and staff get an FYI. (Amended 2026-11-18: originally staff chose to shift or cancel; the event page showed the old time in the meantime, which confused students.) A date change still re-keys the Review Event, as the staff Shift did.
- An event missing from the feed is never cancelled automatically. A feed failure or a temporary unpublish must not email every student. Staff confirm the cancellation.
- If Webtools ever re-issues UIDs, for example when an event is deleted and recreated rather than edited, the Review Event is treated as missing and staff reattach or cancel it.
