# Events are created on the site; the Webtools calendar is not a source

The site used to read its events from the university's Webtools calendar and layer its own data on top (page, audience, photo, sign-ups, Review Events), which left every Event with two homes and an identity borrowed from a feed the site did not control. We decided that staff create and maintain every Event on the site, which is the only place its details are kept, and that the site neither reads from nor sends to Webtools. Each Event has its own page under its Event Type's page (or directly under Fairs & Events when it has none), and the site publishes its own Site calendar for people to subscribe to.

This supersedes ADR 0001. An Event is identified by its own permanent ID on the site, so a change of title, time, place or Event Type never detaches its sign-ups, and a Review Event is identified by its Event. The Expo's Review Event is identified through its Expo, as before.

## Considered Options

- **Keep reading the Webtools feed.** Rejected: an Event could not have a page of its own with a stable address, and edits had to be made in one place and decorated in another.
- **Create on the site and export .ics files into Webtools.** Rejected because Webtools does not import events ("We do not allow bulk importing", Webtools Answer Board, checked 2026-11-20; an iCal import was still only an enhancement request in November 2025) and documents no way to write events to it.
- **Create on the site and track a hand-entered Webtools copy of each Event.** Rejected as more to keep in step than it is worth. Staff may still enter an Event in Webtools by hand when they want it on the campus calendars; the site does not know or care.

## Consequences

- Nothing was carried over from the feed. The site was not yet released, so existing sign-ups and Review Events were dropped rather than moved.
- Events no longer reach the School and campus master calendars on their own. That reach is given up unless staff enter an Event in Webtools by hand.
- There are no recurring series. A repeat is a separate Event made by duplicating; duplicates stay linked so the lists can show them as one entry.
- A change of an Event's time or place is applied at once and the people signed up are told. A cancellation is always a separate step that staff confirm, and turning booking off or changing the Event Type is not allowed once Reviewers or students are involved.
- If Webtools later allows imports or offers a way to write events, sending Events to it can be added without changing where they are kept.
