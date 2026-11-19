# Illinois Design Expo: design

Agreed in a design session on 2026-11-18 and 19. Terms are defined in [`CONTEXT.md`](../../../CONTEXT.md) (section "Illinois Design Expo"). The Expo's Review Event is covered by the amendment to [ADR 0001](../../adr/0001-review-events-keyed-by-webtools-uid.md).

## Goal

Run the Illinois Design Expo on the site, the way portfolio reviews are run. Partners register for tables by choosing a Sponsorship Package. Students, faculty and alumni sign up to attend. The day has a career fair, a portfolio review and a Program of Workshops, Talks and Panels, all of which can run at the same time. Each person sees what is relevant to them. The pages are ordinary block-editor pages, built from the site's blocks, patterns and styles.

## Phases

Each phase ships on its own and has its own plan.

1. **Expo, Sponsorship Packages, Table Registrations, Exhibitors** (points 1–17, 52–55).
2. **Expo Attendees, the Expo's Review Event, the pages, "Show to", photos** (points 18–24, 44–51).
   - The Program and My Expo pages, the "Presenters" choice in "Show to", and the Representative's view of My Expo come with phase 3. Their content doesn't exist until then.
   - Until then, a Representative's link shows their table and the Expo's details.
3. **Program, Pitches, Panels, Expo Schedule, My Expo** (points 25–39).
4. **Day-of check-in, reports, Expo Survey, Return Invitations** (points 40–43, 56–60).

## The Expo

1. **On the site, not Webtools.** Staff create each year's Expo in admin (Careers & Industry › Events › Illinois Design Expo). Its fields are:
   - a title (default "Illinois Design Expo <year>");
   - one date, with doors-open and close times (America/Chicago);
   - a venue name and address;
   - a short public intro;
   - a status: draft, published, cancelled or past.
2. **The current Expo.** The Expo pages always show the next published Expo whose day hasn't ended. Once it ends, it shows as "past" until staff publish the next one. Past Expos stay in admin, read-only, for reports.
3. **Deadlines.** Staff set three dates:
   - **Table registration closes.** Defaults to 21 days before.
   - **Pitches close.** Defaults to 30 days before.
   - **Attendee sign-up closes.** Defaults to 23:59 the day before.

   After a deadline, the matching button says so and offers the contact form (interest "Career fair"). Staff can still add people in admin.
4. **No calendar mapping.** The "Illinois Design Expo" page is no longer a destination for Webtools events: the default map `Professional Development → expo` and the page choice are removed. Stored overrides that say `expo` count as "full calendar only".
5. **Not the spring fair.** The events page's spring fair countdown (the FAA Spring Career & Internship Fair) is unchanged. The Expo has its own date and countdown feature.
6. **New Expo from last year.** "New Expo" offers to copy the previous Expo's:
   - Sponsorship Packages;
   - Spaces (phase 3);
   - entries that aren't Program Items (phase 3), keeping their times on the new date;
   - deadline offsets.

   It never copies registrations, attendees, Program Items or Pitches.
7. **Cancelling the Expo.** Staff can cancel an Expo. Everyone taking part is emailed, and its Review Event is cancelled through the usual Session Change.

## Sponsorship Packages

8. **What one is.** Staff edit packages for each Expo. Each package has:
   - a name;
   - a price in whole dollars (0 is allowed);
   - benefits, one per line;
   - how many tables it includes (at least 1);
   - an optional limit on how many can be sold (empty means no limit);
   - an order;
   - an active switch.
9. **Sold out.** A package with a limit is sold out when its pending and confirmed registrations reach the limit. Withdrawn and declined registrations don't count. A sold-out package shows "Sold out" and can't be chosen.
10. **Not partnership levels.** Packages are unrelated to the partner list's Partnership level.

## Table Registrations

11. **Who.** Any approved member of a Partner Organization can register: an employer or community partner, or an alum with employer status (`cic_is_alum_employer`). Partners without an organization are asked to contact staff. There is one Table Registration per organization per Expo.
12. **What they give.**
    - **Required:** a Sponsorship Package; at least one Representative (name and email; their account is linked when one exists with that email); a "We're looking for" blurb of up to 400 characters.
    - **Optional:** disciplines (the existing program list); the website (prefilled from last time); a logo (PNG, JPEG or WebP, up to 2 MB, kept on the Partner Organization and reused).

    Every member of the organization sees and can edit the registration until the Expo.
13. **Status.** A registration moves through these states:
    - **pending → confirmed** (by staff)
    - **pending → declined** (by staff, with an optional note)
    - **pending → withdrawn** (by the partner, straight away)
    - **confirmed → withdrawal requested** (by the partner)
    - **withdrawal requested → withdrawn** (by staff), or **→ confirmed** (staff refuse)

    Separately, payment is **not invoiced**, **invoiced** or **paid**. Staff set it, and it is shown to the organization.
14. **No online payment.** The site shows the price and "We'll invoice you after we confirm your table." Refunds happen outside the site.
15. **Table numbers.** Staff give each confirmed registration a table label (up to 20 characters). The table's Space is added in phase 3.
16. **What a confirmed registration unlocks.**
    - The organization is listed as an Exhibitor.
    - Its members who hold the directory permission and have agreed to the student terms see attending students (phase 2).
    - Its Representatives can be invited to Panels (phase 3).
17. **Exhibitor list.** It shows confirmed registrations only: the logo, organization name, website, "looking for", disciplines and, for people taking part, the table label. Everyone can see it, including signed-out visitors. When staff confirm, they can link the organization to its public partner logo entry, which then gets "Illinois Design Expo" added to its "Ways engaged".

## Expo Attendees (phase 2)

18. **Who.** Approved students, faculty and alumni (including alumni with employer status). One click: no form.
19. **Cancelling a sign-up.**
    - The person's Workshop Places are released to the waitlist.
    - A student's Review Session at the Expo is cancelled through the usual Session Change.
20. **Review booking signs students up.** Booking a Review Session at the Expo's Review Event signs the student up, if they aren't already.
21. **Who sees attending students.** Members of an Exhibitor's organization, and attending faculty and alumni, but only those who already hold the `directory` permission and have agreed to the student terms.
    - It uses the existing directory rules: only the items each student shares, and every profile view is logged.
    - Students never see other attendees.
    - Exhibitors never see faculty or alumni attendees.
22. **The Expo's Review Event.** Staff create it from the Expo admin. It gets a site-made UID (`expo-<expo id>`) and the Expo's date (ADR 0001 amendment). Its page and everything else are the existing Review Event's. Its time is set by its Schedule Entry (phase 3); until then, by the Expo's hours.

## Representatives (phase 2)

23. **Without an account.** A Representative without an account gets a signed link to a read-only My Expo (their table, Fixed Entries, any Panel), the day-before email and the Expo Survey. Their first email invites them to create an account.
24. **Two roles at once.** An alum can be both a Representative and an Expo Attendee. Their view shows both.

## Program (phase 3)

25. **Formats.** A Program Item is a Workshop, a Talk or a Panel. Each has:
    - a title and a description;
    - its presenters (or accepted Panelists, with one moderator);
    - an optional image;
    - for a Workshop, an optional capacity.
26. **Program Pitches.** They come from:
    - members of an organization with a Table Registration (a pending one is enough);
    - alumni Expo Attendees (pitching signs an alum up).

    Faculty don't pitch; staff add them directly. A pitch has:
    - the format (Workshop or Talk);
    - a title and a description;
    - the intended audience;
    - the length (30, 45, 60 or 90 minutes);
    - co-presenters (name and email);
    - AV or room needs.

    Pitches close at the Pitch deadline.
27. **Staff decisions.** Staff approve a pitch, decline it, or ask for changes, with a note. An approved pitch becomes a Program Item that staff then schedule.
28. **Panels.** Staff create Panels and invite people from three pools: Representatives of Exhibitors, alumni Expo Attendees and faculty Expo Attendees.
    - Invitees accept or decline from a signed email link, or in their account.
    - Anyone who hasn't answered is reminded after 5 days.
    - Only accepted Panelists are shown.
29. **Visibility.**
    - Everyone sees each Program Item's title, format, description, presenters and image.
    - Times and Spaces are shown only to signed-in people taking part in that Expo (point 34).
30. **Choosing items.** Any Expo Attendee can add any Program Item to their My Expo.
    - For a Workshop with a capacity, adding it reserves a Workshop Place or joins the waitlist, and promotion from the waitlist is automatic.
    - Overlapping Talks and Panels are allowed, with an "overlaps" note.
    - Overlapping Workshop Places are not allowed.
    - An item that overlaps the student's own Review Session gets a warning.
    - Staff see an interest count for each item.

## Expo Schedule (phase 3)

31. **Entries.** The Expo Schedule is made of Schedule Entries. Each has a title, a start, an end, a Space, an audience and a Fixed switch, and entries can overlap.
    - **Kinds:** the career fair, the Review Event, a Program Item, or another entry staff add.
    - **Audience:** everyone taking part, Exhibitors, presenters and Panelists, Reviewers, or staff.
32. **New Expo defaults.** A new Expo starts with three Fixed Entries for everyone: Check-in, Career fair and Lunch. Staff set their times and can untick Fixed.
    - The Review Event's entry is fixed for Reviewers only.
    - On a student's My Expo, their own Review Session appears instead.
33. **Spaces.** Staff list each Expo's Spaces, each with an optional capacity. The schedule warns staff, without blocking them, when:
    - two entries overlap in the same Space;
    - a person is in two entries at once (as a presenter, Panelist, Reviewer or Representative during their own talk);
    - a Workshop's capacity is larger than its Space's.
34. **Taking part.** The people taking part in an Expo are:
    - Expo Attendees;
    - members of organizations with a Table Registration (pending or confirmed);
    - Representatives;
    - presenters and accepted Panelists;
    - Reviewers at its Review Event;
    - staff.

    A member of a pending registration sees Exhibitor entries but not students.
35. **The one source of times.** Moving the Review Event's entry is the Review Event's "event moved" Session Change. Changing any Program Item's time or Space emails its presenters, its Panelists and everyone who added it.
36. **Run of show.** The Expo admin has the day as a grid of Spaces against time, with a print view and a CSV. It links to the Review Event's own run of show.

## My Expo (phase 3)

37. **What it shows.** One person's day, in time order:
    - the Fixed Entries for their audiences;
    - the items they chose;
    - their Workshop Places (and waitlist positions);
    - their Review Session;
    - their table;
    - what they present or are on a panel for.

    Fixed Entries can't be removed.
38. **Where it appears.** On the My Expo page, at the top of the landing page for people taking part, and in their account next to their other sign-ups.
39. **Add to calendar.** One .ics with the whole day.

## On the day and after (phase 4)

40. **Check-in.** Staff check in Expo Attendees and mark each Exhibitor's table arrived. Reviewers keep the Review Event's own check-in.
41. **Report.** After the day, staff see:
    - attendees by group;
    - check-ins;
    - interest counts against how many checked in;
    - Exhibitors who didn't arrive;
    - Pitch counts.

    It can be downloaded as a CSV.
42. **Expo Survey: who and when.**
    - It goes out at 9:00 the morning after, with one reminder 3 days later.
    - It goes to everyone who checked in, plus Representatives. No-shows don't get it.
    - Reviewers get it only if they were there in another group.
    - A person in several groups gets one survey, with every question meant for any of their groups.
43. **Expo Survey: questions.**
    - The question types are the Session Survey's.
    - Each question is tagged for one or more groups: students, faculty, alumni, Exhibitors, and presenters and Panelists.
    - A global list (Careers & Industry › Events › Illinois Design Expo › Survey) is copied into each new Expo and can be edited there until it is sent.
    - An optional section asks people to rate each Program Item on their My Expo.
    - Presenters see averaged ratings for their own items only. Staff see every answer.

## Pages (phase 2)

44. **Pages.** Ordinary block-editor pages under Illinois Design Expo, kept from year to year:

    | Page | What it holds |
    |---|---|
    | Expo (landing) | Overview, tailored to the viewer |
    | Exhibitors | The Exhibitor list |
    | Program | Workshops, Talks and Panels |
    | My Expo | One person's day |
    | For partners | Packages, registration, Representatives, Pitches |
    | For students | Sign-up, how to prepare, the portfolio review |

    The Expo's Review Event keeps its own page under Portfolio Reviews, and the Expo pages link to it. The Expo page is converted with Appearance › Convert pages.
45. **Features.** Each new feature is offered in the inserter's Careers & Industry group. Each one brings no heading of its own and changes with the viewer inside itself:
    - **Expo status** (the next step, or current status);
    - **Expo date and countdown**;
    - **Sponsorship packages**;
    - **Table registration**;
    - **Expo sign-up**;
    - **Exhibitors**;
    - **Attending students**;
    - **Program**;
    - **My Expo**;
    - **Program Pitch**;
    - **Panel invitations**.
46. **"Show to".** Group blocks get a "Show to" setting in their Advanced panel.
    - **Choices:** Everyone, Signed out, Students, Faculty, Alumni, Partners, Exhibitors, Expo Attendees, Presenters.
    - **In the editor:** groups show a "Shown to: …" tag.
    - **What it is:** a way to tailor the page, not access control. Every private fact is protected inside a feature's API.
47. **What the landing page shows each viewer** (the default page content, built from features and "Show to" groups):

    | Viewer | What they see |
    |---|---|
    | Signed out | Photo hero (date, venue, hours) → what the Expo is → Exhibitors → Program preview (no times) → portfolio review → "For students" and "For partners" bands with sign-in → photos from last year → FAQ |
    | Student, not signed up | Hero with **Sign up** → Exhibitors → Program → book a review → how to prepare |
    | Taking part | My Expo first, then their group's sections |
    | Partner, no registration | Packages → register → call for Pitches → Exhibitors |
    | Partner, registered | Status (pending, confirmed, invoiced, paid) → Representatives → attending students (once confirmed) → My Expo → Pitches |
    | Faculty and alumni | Sign up → My Expo → Program → Pitch (alumni) → Panel invitations |
48. **Photos.**
    - **New styles:** Gallery › Mosaic, Gallery › Photo strip, Cover › Photo hero (navy overlay), Image › Rounded, Image › Orange shadow.
    - **New patterns:** Photo hero, Photo strip, Photo and figures, Recap.
    - All Expo patterns carry photo placeholders.
49. **Sub-menu.** An Expo sub-menu under the page heading, from a WordPress menu named "Expo". It highlights the current page and adds My Expo for people taking part.
50. **Past Expos.** No automatic archive. The Recap pattern holds photos and figures typed in by editors.
51. **Signed-out visitors** see the details, the Exhibitors and the Program without times. They see no students and never a sign-up form: a sign-in button takes its place.

## Emails

52. All emails are editable in Settings › Email, in a group named "Illinois Design Expo". Staff alerts go to `cic_notify_to('expo')`, which falls back like the others.
53. **Phase 1:**
    - registration received (to the registrant);
    - confirmed, declined, withdrawn, and marked invoiced or paid (to every member of the organization);
    - staff alerts for a new registration and a withdrawal request.
54. **Later phases:**
    - sign-up confirmed or cancelled;
    - Workshop Place reserved, waitlisted or promoted;
    - Pitch received, approved, declined or changes requested;
    - Panel invitation and reminder;
    - a change to your My Expo;
    - the day-before reminder with the .ics;
    - Expo cancelled;
    - Expo Survey and reminder;
    - Return Invitation.

## Privacy and upkeep

55. **Personal data.** Table Registrations, Representatives, sign-ups, Pitches, invitations and survey answers are personal data.
    - Each is added to the privacy exporter and eraser (`cic_priv_groups()`) and to `CIC_WIPE_TABLES`, with tests in `16-privacy.spec.js`.
    - Erasing a person removes them as a Representative, and removes their sign-up, Workshop Places and survey answers.
    - An erased Representative who was the only one leaves the registration with none, and staff are alerted.

## Return Invitations (phase 4)

56. **Who.**
    - Every current member of the previous Expo's Exhibitor organizations.
    - Faculty and alumni attendees.
    - Student attendees who are still students. Those now alumni are invited as alumni.
    - Never declined, suspended or removed accounts, or anyone who opted out.
57. **How.** Staff send them from the new Expo's admin. They see the list first, can untick people, and can send only once. Each email links straight to registration or sign-up.
58. **Early window.** An optional window, off by default, between dates staff set. During it, only organizations that were invited can register.
59. **Opt-out.** Each email has a "Don't invite me to future Expos" link, and the account has a matching checkbox. It is the site's first promotional email.
60. **Organizations with no members left** are listed for staff to follow up by hand.
