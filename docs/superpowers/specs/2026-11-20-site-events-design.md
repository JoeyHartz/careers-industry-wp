# Events created on the site: design

Agreed in a design session on 2026-11-20. Terms are defined in [`CONTEXT.md`](../../../CONTEXT.md) (Events, Portfolio reviews). The decision has an ADR: [0005](../../adr/0005-events-are-created-on-the-site-not-read-from-webtools.md), which supersedes [0001](../../adr/0001-review-events-keyed-by-webtools-uid.md).

Points marked **(builder's call, made here)** were not put to the site owner; they are the writer's choices and can be changed without going back, as long as the agreed behaviour holds.

## Goal

Make the site the one place Events are created and kept. Today the site reads events from the Webtools calendar and decorates them with its own data (page, audience, photo, sign-ups, Review Events), so every event has two homes and no page of its own. After this change staff create each Event on the site, each Event has its own page under its Event Type's page, and the site publishes its own calendar for people to subscribe to. The site neither reads from nor sends to Webtools.

## Non-goals

- No export to, import into, or tracking of Webtools. (It has no import; see the ADR.)
- No recurrence rules. A repeat is a separate Event.
- No carrying over of feed events, their sign-ups or their Review Events. The site is not released; the switch starts empty.
- Approved proposals do not become Events. Proposals stay as they are.
- The Expo, its Schedule, and its Review Event do not change, except that they appear in the Site calendar and the full list (points 21, 36).
- No per-type calendars and no private (signed-in only) Events.

## Anti-goals

- An edit to an Event (title, time, place, type) must never detach its sign-ups or Review Sessions, or look like one event deleted and another created.
- No email may go to people because of a switch or a save that staff did not understand to be a cancellation.
- A link to an Event's page must not break because the Event was retitled, retyped or has passed.

## Approaches

Three ways to store and edit an Event were considered.

- **A private content type (chosen).** An Event is a WordPress post of a new private type; the facts are fields in a Details box, as Portfolios, Roles and Industries are edited now; the free area is the post's own content, edited in the block editor with the site's blocks, styles and patterns, as pages are. Drafts, revisions and trash come with it. No screen combines a Details box with the block editor today (the Details-box types have the block editor switched off), so this is a new combination. Its page is served by an address rule under the type page, as a Review Event's page is today.
- **A custom table and hand-built form**, as the Expo has. Good for the facts, but the block editor only works on post content, so the free area would need a hidden companion post per Event: two records per Event again.
- **A real page per Event**, child of the type page. The address is free, but Events would crowd the Pages list, a type change is a re-parenting, and the theme's page set-up assumes it owns every page.

For Review Events and sign-ups: the Expo's Review Event already runs without Webtools (a site-made identity; staff changes on the Expo are the "moved" and "cancelled" changes). An Event with booking on uses that same path. Sign-ups keep their table and are keyed to the Event.

## The Event

1. **One record, one occurrence.** An Event has a start and an end, which may be on different days, or is all-day (date or date range, no times). Times are Chicago time, as everywhere on the site.
2. **Facts** (fixed fields):
   - title (required)
   - start and end (start required to publish; end defaults to one hour after start **(builder's call, made here)**)
   - place: free text; optional
   - description: plain paragraphs, shown in full on the page and trimmed on cards
   - photo: one image from the media library; optional
   - Event Type: none, or one of Workshops, Guest Speakers, Exhibitions, Portfolio Reviews, Field Trips
   - audience: students, partners, or both (default both). A display filter on the lists, as now; never a restriction.
   - sign-up: off or on, with an optional limit (see Sign-ups)
   - outside link: optional URL and button label (for example a registration page elsewhere)
   - booking: off or on; only offered when the type is Portfolio Reviews (see Review Events)
3. **Free area.** Below the facts, staff may add WordPress's own blocks in the site's styles and the site's patterns (Recap, Photo strip, Callout, Promo, Cards and the rest of the **Careers & Industry** pattern group), as on any page. WordPress draws it. It is one area, editable at any time; staff swap promotion for a recap themselves. It may be empty. The site's live *features* (job board, events lists, Expo parts, forms) are not offered in an Event's free area **(builder's call, made here)**: they stay page-only, as the theme has them now, and can be opened up later.
4. **Identity.** An Event is identified by its permanent ID. Nothing else (title, date, place, type) is part of its identity.
5. **Only administrators** create, edit, publish, cancel and duplicate Events: the same people who can use the Events menu, Review Events and the Expo screens today (`manage_options`), not everyone who can edit Site Content **(builder's call, made here)**. Publishing and cancelling can send email, which is why it follows the Events menu.

## States

6. **Draft:** staff only. Its address returns "not found" to everyone else.
7. **Published:** on its page, the lists and the Site calendar.
8. **Cancelled:** a Published Event staff have called off. The page stays and says "Cancelled" prominently; sign-up and booking are closed; it leaves the lists; in the Site calendar it is marked cancelled for 30 days and then dropped **(builder's call, made here)**. Cancelling is its own action with a confirmation screen that says how many people will be emailed. Nothing else cancels an Event.
9. **Past:** a Published Event whose end has gone by. Worked out from the clock, not set by staff. The page stays public and says the event has passed; it leaves the lists.
10. A Cancelled Event can be restored to Published only while nobody has been emailed about it, i.e. it had no sign-ups and no booking **(builder's call, made here)**. Otherwise staff duplicate it.
11. Moving a Published Event that is not yet Past back to Draft, or to the trash, is refused while it has live sign-ups, Reviewers or Review Sessions; the screen says to cancel it instead. With none, both are allowed.
11a. A Past or Cancelled Event may be moved to the trash: its page then returns "not found", its sign-up and review records are kept, and restoring it brings the page back. Deleting it permanently also deletes its sign-ups and, for a Review Event, everything that hangs off it, after a confirmation that says how many records go **(builder's call, made here)**.

## Addresses

12. An Event's page is at `<its type page>/<title-as-slug>-<YYYY-MM-DD of its start>`, for example `/events/workshops/resume-clinic-2027-02-09`. With no type it is directly under Fairs & Events: `/events/resume-clinic-2027-02-09`. If two Events would share an address, the later-created one gets `-2`, `-3`.
13. The address is recomputed when the title, start date or type changes on save. Every address an Event has ever had keeps working and redirects (permanently) to the current one. A real page at the same address always wins over an Event.
14. Existing Review Event addresses use the date first (`2027-02-09-title`). That form goes; all Events, including those with booking on, use point 12. No redirect from the old form is needed (nothing is released). The Expo's Review Event keeps a page under Portfolio Reviews, with an address in the same form as point 12 **(builder's call, made here)**.
15. Draft Events get an address only when first published; before that, staff use a preview.

## The Event page

16. Fixed layout, top to bottom:
    - breadcrumb to the type page (or Fairs & Events)
    - title, with a "Cancelled" or "This event has passed" notice when it applies
    - when (see point 17), place, audience when not "both"
    - photo, or the default image (point 18)
    - description
    - actions: Sign up (when on), the outside link (when set), Add to calendar (point 34)
    - for a Review Event: the booking area that the Review Event page shows today, in place of Sign up
    - the free area
    - when the Event is in a Series: "Other dates", listing the Series' other upcoming Published Events with links
17. **When** is shown as: one day with times ("Tue, Feb 9 · 4–5 pm"); a range across days ("Mar 3 – Apr 11"); all-day ("Mar 3"). While a multi-day Event is running, lists and the page show "On now, until Apr 11".
18. **No photo:** a default image for its Event Type, or a plain site default when it has no type. The five type defaults and the site default ship with the theme **(builder's call, made here)**; staff can replace them later by setting a photo on the Event.
19. The page title and the description used by search engines and link previews come from the Event's title and the start of its description.

## Lists

20. **Each type page** (Workshops and the others) shows that type's upcoming Published Events in its existing "next" and "dates" sections. Each entry links to the Event's page.
21. **Fairs & Events** lists every upcoming Published Event, typed or not, plus the Expo. The one link that opens Webtools today, "Full Illinois calendar" on that list, is replaced by a "Subscribe" link to the Site calendar. The home page's "Full calendar" tiles already go to Fairs & Events and stay.
22. Order is by start. A multi-day Event that has started sorts as starting now, and stays until its end.
23. Other places that show events today (the home page, the account's events, the staff sign-up screens) read from the same Events.

## Series

24. **Duplicate** on an Event makes a new Draft with every fact, the photo and the free area copied, and the date empty. Sign-ups, the sign-up count, Reviewers, Availability and Review Sessions are never copied. The sign-up limit and the booking settings (slot length, gap, format) are copied.
25. The original and the copy are linked as a **Series**. Duplicating any Event in a Series adds to the same Series. Staff can unlink an Event from its Series on its edit screen.
26. On the lists, a Series' upcoming Published Events show as one entry: the title, photo and place of the next one, with its dates ("Feb 9, Feb 16, Feb 23 and 3 more"), each date linking to its own page. A Series with one upcoming Event shows as an ordinary entry. This replaces the feed's "Tuesdays · 4 pm" pattern wording.
27. Sign-up and its limit are per Event, never shared across a Series.

## Sign-ups

28. Sign-up keeps what it has: any approved account with the "Sign up for events" permission can sign up, until the Event starts (also for a multi-day Event: nobody signs up or moves off the waitlist once it is "On now"); an optional limit; a waitlist that moves up on its own; confirmation at once; a reminder the day before; check-in on the staff screen. The on/off switch and the limit move from the calendar settings screen to the Event's own edit screen. A new Event has sign-up on with no limit, as every event has today **(builder's call, made here)**. People can sign up from the Event's page and, as now, from its entry on the lists.
29. A sign-up belongs to the Event by its ID. The copies of title, time and place kept on each sign-up are refreshed when the Event changes.
30. **Time or place changed** on a Published Event with live sign-ups: applied at once, and everyone confirmed or on the waitlist gets an "event changed" email showing the old and new details. A change of title, description, photo, audience, type or free area sends nothing. The edit screen says, before saving, "N people are signed up and will be emailed about a change of time or place."
31. **Cancelled:** everyone confirmed or on the waitlist gets a cancellation email, and their sign-ups are closed.
32. Lowering the limit below the number confirmed removes nobody; it only stops new confirmations. Turning sign-up off with live sign-ups is refused; cancel the Event, or leave it on **(builder's call, made here)**.
33. A multi-day Event's sign-up is for the whole Event; the reminder goes out the day before its start.
33a. The test event for trying sign-ups stays as it is: an entry added to the lists for administrators and test accounts only, with no record and no page of its own, signed up for from the list **(builder's call, made here)**.

## Site calendar

34. **Add to calendar** on each Published Event's page downloads that one Event as a calendar file.
35. **Subscribe:** one public address serving every Published Event from 30 days ago onward, plus Cancelled ones as in point 8 **(builder's call, made here: the 30-day window)**. Each entry has the title, start and end (or all-day), place, a short description ending with the link to its page, and a stable identity so that a subscriber's calendar updates the entry rather than duplicating it when the Event changes.
36. The Expo appears in the Site calendar and the Fairs & Events list as one entry for its day, linking to the Expo page. Its Review Event appears as its own entry at its scheduled time. Only an Expo that is public counts.
37. Audience does not filter the Site calendar.

## Review Events

38. An Event of type Portfolio Reviews has a **booking** switch. Turning it on makes it a Review Event, with the settings Review Events have now (slot length, gap, format, Zoom link and the rest). Its page is the Event's page (point 16). A Portfolio Reviews Event without booking is an ordinary Event and may use ordinary sign-up.
39. Booking and ordinary sign-up are never both on for one Event.
40. Everything that hangs off a Review Event (Reviewers, Availability, Review Sessions, waitlist, surveys, Session Changes, emails and invites) behaves as it does now. What changes is where a Review Event comes from: its Event, instead of the feed.
41. **Time or place changed:** applied at once through the existing "event moved" handling: Availability and Review Sessions move, people booked get updated invites, staff get an FYI. A change of date no longer re-keys anything, because the Event's ID is the identity.
42. **Cancelled:** the Event's cancel action is the Review Event's cancellation, with the existing emails.
43. Once a Review Event has any Reviewer or Review Session, booking cannot be turned off and the Event Type cannot be changed. The screen says why and points to Cancel.
44. The "missing from the feed" state, its staff decisions (reattach, cancel), and the hourly matching against the feed all go.
45. The staff Review Events screens stay where they are; each Review Event there links to its Event's edit screen, and "create" there starts a new Event with the type and booking already set.

## Staff screens

46. **Events** in the staff menu gains an **All events** list as its first tab: upcoming first, with date, title, type, state, sign-ups (confirmed / limit, waitlist) and Series; filters for type and for upcoming, past, draft, cancelled; actions Edit, Duplicate, Cancel, View.
47. **Editing an Event:** the facts in a Details box, the free area in the section editor below, Publish as usual. Cancel and Duplicate are buttons on the screen. The Series and its other dates are shown with the unlink control.
48. The **Calendar and event pages** tab (feed address, cache, type mapping, per-event overrides, photos) is removed. Its help text and any wording elsewhere that tells staff to edit events in Webtools is rewritten.

## What goes

49. Reading the Webtools feed in every form: fetching, caching, the stale copy, the fallback feeds, the feed's own parser (the shared calendar parser and recurrence expander stay; advising uses them), the type-to-page mapping, per-event overrides, photo look-ups from the feed or event pages, the feed log, and their options and scheduled jobs.
50. The title-and-place hash as an event's identity.
51. Feed matching for Review Events (point 44).
52. Stored data from the old model is cleared on upgrade: sign-ups, Review Events and what hangs off them, except the Expo's Review Event and its data, which is kept **(builder's call, made here)**.

## Left to the builder

- Table, option, field and function names; how Series membership and past addresses are stored.
- How the Event's facts reach the theme's scripts, provided an Event page does not need the whole events list to draw itself.
- The wording of the new emails ("event changed", "event cancelled"), following the existing sign-up emails; both must be editable under Settings › Email like the others.
- The look of the Event page within the site's existing styles, and of the Series entry on lists.
- Whether the Event page takes part in the page snapshot mechanism; it must not serve a stale state (Cancelled, Past, sign-up counts).
- Uninstall and privacy: Events and anything new must be covered by the uninstall wipe and, where they hold personal data, the privacy export and erase, as the existing checks require.
- Tests: the plain PHP checks for the pure rules (address, state, when-text, Series grouping, what a change emails), and end-to-end coverage for create, publish, sign up, change time, cancel, duplicate, booking on, and the Site calendar. The end-to-end fake feed goes.
- Phasing. A suggested order, each step leaving the site working: (1) Events, their pages, lists and staff screens, with the feed removed; (2) sign-ups on Events, with change and cancel emails; (3) Review Events on Events; (4) Series, the Site calendar, and address redirects.
