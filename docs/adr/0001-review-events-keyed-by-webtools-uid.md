# Review Events are identified by Webtools UID and date, not by title and location

_Superseded by [ADR 0005](0005-events-are-created-on-the-site-not-read-from-webtools.md) (2026-11-20): Events are created on the site and identified by their own ID._

_Since 1.50.0 (2026-11-21) this describes the Expo's Review Event only: an Event's Review Event is identified by its Event's key (`cic_event_key()`, uid `event-<ID>`), which never changes, so a move keeps its ID. A move of either sends booked people updated invites; staff are not sent an FYI._

Elsewhere on the site an Event's key is a hash of its title and location (`cic_ev_key()`), and event sign-ups add its start time. A Review Event carries far more state: Reviewers, Availability, Review Sessions, surveys. With the usual key, any staff edit in Webtools (a reworded title, a new room, a time shifted by 15 minutes) would orphan all of it and look like one event deleted and another created. So a Review Event is identified by the Webtools UID (the ICS `UID`, or the RSS `guid` on the fallback feed) plus the date of the occurrence. The UID survives edits, and the date separates the occurrences of a recurring series.

## Consequences

- A change of time or location attaches to the same Review Event and is applied automatically: Availability and Review Sessions move with it, people booked get updated invites, and staff get an FYI. (Amended 2026-11-18: originally staff chose to shift or cancel; the event page showed the old time in the meantime, which confused students.) A date change still re-keys the Review Event, as the staff Shift did.
- An event missing from the feed is never cancelled automatically. A feed failure or a temporary unpublish must not email every student. Staff confirm the cancellation.
- If Webtools ever re-issues UIDs, for example when an event is deleted and recreated rather than edited, the Review Event is treated as missing and staff reattach or cancel it.

## Amendment (2026-11-18): the Expo's Review Event

The Expo is created on the site, not in Webtools, so the Review Event staff create for it has no Webtools UID. It gets a site-generated UID (prefixed so it can never collide with a Webtools one) plus the Expo's date, and the same identity rules apply. It never goes missing from the feed, because it is not in the feed: moving the Expo's date or time is the "event moved" change, and cancelling the Expo is the "event cancelled" change, both decided by staff on the Expo. Since phase 3 (2026-11-19) the Expo's Review Event takes its time from its Schedule Entry in the Expo Schedule: staff moving that entry is the "event moved" change, and moving the Expo to a new date moves the entry and the Review Event with it.
