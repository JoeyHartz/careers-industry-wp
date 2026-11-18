# Portfolio reviews: design

Agreed in a design session on 2026-11-17. Terms are defined in [`CONTEXT.md`](../../../CONTEXT.md). Two decisions have ADRs: [0001](../../adr/0001-review-events-keyed-by-webtools-uid.md) (identity) and [0002](../../adr/0002-one-zoom-link-per-review-event.md) (Zoom).

## Goal

Run portfolio reviews from start to finish on the site. Students sign up to have their portfolio reviewed. Faculty, partners and alumni sign up as Reviewers, giving their Availability and Expertise Areas. Students pick the Reviewer and Slot that best match what they want. Sessions are in person or on Zoom.

## Review Events

1. **Which events count.** An Event is a Review Event when it lands on the `reviews` page. That happens through the existing category → page map (default `Meeting → reviews`) or a staff override (`cic_ev_over[key].page`).
2. **One per date.** Each date of a recurring series is its own Review Event.
3. **Identity.** A Review Event is identified by its Webtools UID plus its local date (ADR 0001).
   - If its title, time or location changes in Webtools, it stays the same Review Event.
   - If its time or date moves, the change is applied automatically (the calendar is the source of truth): the page, Availability and Review Sessions move with it, everyone booked gets an updated calendar invite and an email, and staff get an FYI. (Changed 2026-11-18; originally staff chose to shift or cancel.)
   - If it disappears from the feed (deleted, or marked cancelled in Webtools), it is hidden right away: it leaves every list, its page no longer offers booking or volunteering, and staff get an alert. Nothing is cancelled and nobody is emailed until staff confirm Cancel (then everyone is emailed) or choose Keep. (Changed 2026-11-18.)
4. **Sub-page.** Each Review Event has a page generated on the fly at `/events/portfolio-reviews/<date>-<title-slug>/`.
   - The page shows the event's details, its Webtools description as the intro, how it works, the Reviewer list and booking.
   - The Portfolio Reviews page's list of dates links to each sub-page.
5. **Visibility.**
   - Anyone sees the event details, the Expertise Areas covered and the number of open Slots.
   - Signed-in users see Reviewer names, titles and organisations, except Reviewers who chose not to be listed publicly.
   - Zoom links and bookings are never public.

## Reviewers

6. **Who.** People with faculty, employer, community or alumni accounts sign up in one click, and are approved automatically. Anyone else uses a short form (name, email, organisation, title, bio, Expertise Areas, Availability). Those sign-ups wait for staff approval, and the form offers to create an account.
7. **Approval switch.** A per-event setting can require staff approval for everyone. Students only see approved Reviewers.
8. **Expertise Areas.** Staff maintain the list. A Reviewer picks one or more and adds a short bio or title-and-company line.
9. **Availability.** Reviewers tick the Slots they offer. A shortcut copies their Availability to other dates in the same series.
   - A booked Slot can't be removed silently. Removing it is a cancellation (point 19).
10. **Hybrid events.** At a hybrid event, each Reviewer chooses in-person or on Zoom (Reviewer Mode).

## Who sees what

10a. **By role.** The Review Event page is laid out for who is looking.
    - Students: booking first (Expertise Areas → matched Reviewers → time → share portfolio), their booking status, student-worded steps; no volunteer section.
    - Faculty, partners and alumni: the volunteer and Availability view; no booking.
    - Signed out: two entry points, "Students: sign in with NetID to book" and "Faculty, partners & alumni: volunteer".
10b. **Event lists.** On the Fairs & Events list and the Portfolio Reviews page, a Review Event's button links to its page: "Book a review" for students, "Volunteer to review" for faculty, partners and alumni, "Details" when signed out. Review Events never use the generic event sign-up.

## Format

11. **Event Format** is in-person, virtual or hybrid. Staff set it for each Review Event. The default comes from the location: a Zoom URL means virtual; anything else means in-person.
12. **Virtual sessions.**
    - There is one Event Zoom Link per Review Event, entered by staff, with no Zoom API (ADR 0002).
    - Each virtual Reviewer has a numbered Reviewer Room ("Room 3 · Jane Doe"), a breakout room that students choose themselves.
    - The link appears only in confirmations, reminders and account pages. If staff change it, everyone with a virtual session is emailed.
13. **In-person sessions.** The location comes from Webtools. Staff can give each in-person Reviewer an optional table label.

## Students and Review Sessions

14. **Who can book.** Only approved student accounts.
15. **Choosing.** A student picks their Expertise Areas and sees approved Reviewers ranked by overlap, with their open Slots. They choose a Reviewer and a Slot.
16. **Shape of a session.** A Review Session is one student, one Reviewer and one Slot.
    - Staff set the Slot length (default 20 minutes) and the gap between Slots (default 0) for each Review Event.
    - A student can book one Review Session per event by default. Staff can raise the limit per event.
17. **Required to book.**
    - A portfolio: the PDF in the student's account, a URL, or both.
    - A "what I'd like feedback on" note.
    - Both can be edited until the session starts.
18. **Windows.**
    - Reviewer sign-up opens when the Review Event appears.
    - Student booking opens 7 days before by default.
    - Both close 24 hours before by default.
    - Staff can change all three per event.
19. **Cancelling.**
    - Students cancel from their account until booking closes, and the Slot reopens.
    - When a Reviewer cancels one Slot or the whole event, each affected student is emailed a link to rebook, and staff are told.
20. **Waitlist.** When no Slots are open, a student can join a "tell me if a Slot opens" list. When a Slot frees up, everyone on the list is emailed, and the first to book gets it.
21. **Who sees the portfolio.** Only the student's Reviewer, through the existing expiring, logged file links. A Reviewer without an account gets a signed link. Every Reviewer accepts the student-information terms once.

## Notifications

22. **Emails.**
    - Confirmations go to both the student and the Reviewer, with a calendar invite.
    - Both get a reminder the day before.
    - Each Reviewer also gets one email listing that day's Review Sessions, each with the student's note and portfolio link.
    - Staff are told when a Review Event moves (FYI) or goes missing (needs a decision), and about Reviewer cancellations.
    - Every email's wording is editable in Settings › Email.

## After the session

23. **Session Survey.**
    - Sent to both people 1 hour after the session ends, with one reminder the next day.
    - Administrators add, edit, delete and reorder questions in the WordPress dashboard. Question types are rating 1–5, yes/no, multiple choice, short text and long text, each with an audience (student, Reviewer or both) and a required switch.
    - Three built-in questions can be reworded and reordered but not deleted or retyped:
      - "Did your Reviewer attend?" (student)
      - "Did the student attend?" (Reviewer)
      - Review Notes (Reviewer)
    - Each answer keeps the wording it was answered under. There is one survey for the whole site.
24. **No-shows.** These come from the attendance questions. Staff see counts per event and on each person's record, and nothing happens automatically.
25. **Review Notes.** The student sees them in their account and gets an email when they arrive. Staff never see them.

## Staff (Administrators only)

26. **List.** Events › Portfolio reviews lists Review Events, with their alerts.
27. **Per-event screen.**
    - Settings: Event Format, Event Zoom Link, Slot length, gap, the three windows, sessions per student and the approval switch.
    - Reviewers: approve or decline, Reviewer Mode, Reviewer Room, table.
    - A Reviewers × Slots grid where staff add, move and cancel sessions (walk-ins included).
    - Check-in, a printable run-of-show, a CSV export, and survey results with No-shows.
28. **Elsewhere.** Settings holds the Expertise Areas list and the Session Survey editor. The admin dashboard shows upcoming Review Events and their alerts.

## Out of scope

- A Zoom API.
- Panels or group sessions.
- Automatic penalties for No-shows.
- Per-event surveys.
- Staff roles other than Administrator.
