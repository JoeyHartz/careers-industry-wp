# Editing the site

How to change the Careers & Industry site in WordPress, as its editor. For working on the code, see [developing.md](developing.md).

**Writing for visitors.** Wording you edit in the block editor follows [voice.md](voice.md): how we speak to each audience, Illinois style for dates, times and names, and the sentences to use as written.

- [Building and changing pages](#building-and-changing-pages)
- [Converting the original pages to blocks](#converting-the-original-pages-to-blocks)
- [The site's features (section blocks)](#the-sites-features-section-blocks)
- [The header, footer and menus](#the-header-footer-and-menus)
- [Page snapshots](#page-snapshots)
- [Jobs, events, advising, inquiries, accounts and emails](#jobs-events-advising-inquiries-accounts-and-emails)
- [Events](#events)
- [Personal data and removing the plugin](#personal-data-and-removing-the-plugin)

## Building and changing pages

Any page can be built in the block editor (Pages › Add New, or open a page) from WordPress's own blocks, in the site's design system.

Any page can be built in the block editor from WordPress's own blocks, in the site's design system:

- **Patterns:** in the block inserter, the **Patterns** tab has **Careers & Industry** (page heading, pinned-heading section, cards, tiles, navy band, questions, facts, steps, rows, promo, tiers, image and text, callout) and **Careers & Industry: whole pages** (landing page, simple page). Start a new page with **Page heading**: it shows the page title big, with breadcrumbs, a label and an intro. A page without its own heading gets one from the theme: the page title alone (before 1.46.0, with the excerpt under it). To leave that out, give the page a Breadcrumbs or Title block, or a **Heading** block set to **H1**, such as the heading in a photo hero (1.45.1).
- **Every section as a pattern (1.31.0):** the **Patterns** tab also has one group per page (**Careers & Industry: Home**, **…: Internships for Credit**, **…: Event pages** and so on) with every section of the site as a pattern: its heading, text, lists, cards and buttons as ordinary blocks, and a feature where it shows something live. Insert one as a starting point, then change, move or delete anything in it. The numbers (2.1, 01) are the ones it has on its own page; change or delete them.
- **Motion (1.32.0):** the site's movement comes from block styles, so it stays on standard blocks you can edit. Choose them in a block's **Styles**:
  - **Heading › Rising headline**: each line rises in. A line that is all in italics gets the orange swash underline (it stays upright), as the home page's third line does. Put each line on its own line (Shift+Enter).
  - **Columns › Year by year**: the pinned-heading layout where the left column shows a big step number, its label, a progress rail and buttons for each step, following the groups in the right column (each group's eyebrow, like "01 · First year", names its step).
  - **Group › Stack on scroll**: the cards inside stack as you scroll, smallest first. A card whose eyebrow ends "commitment 3 of 5" shows the commitment bar. Each card is drawn as the site's own: its text on the left and its link (or buttons) as a button on the right; beside a heading the cards are a little smaller, as on the partners page.
  - **List › Timeline**: each item, written "**when** **step** text", becomes a step on a line that draws when it comes into view.
  - **List › Marquee**: the items scroll across the page.
  - **List › Big numbered steps** draws a line down its numbers and lights each one as you scroll; **Paragraph › Big number** counts up to its figure ("30+", "3.3").
  - **Advanced › Floating shapes** (on a group) adds the Expo's drifting orange circle and quarter circle; **Reveal on scroll** and **Magnetic** are there too.
  - Placeholder images show the site's drawn artwork until you replace them with a photo.
  - The editor shows the still version; the motion plays on the page, and not for visitors who turn motion off. Pages converted before 1.32.0 get it back on their own.
- **Styles:** select a block and open **Styles** in its sidebar. Buttons: Navy, Orange, Light (on navy), Big, Chip. Text: Eyebrow, Lede, Muted, Small, Big number. Headings: Display, Section, Aside, Card title, Orange accent, Outline. Groups: Section, Card, Navy card, Orange card, Tint card, Callout, Promo, Navy panel, Navy band, Note, Tile, Ruled, Orange shadow, Lift on hover. Columns: Split (pinned heading). Lists: Rows, Pills, Numbered, Checklist. Details: FAQ. Images: Framed, Rounded, Orange shadow. Cover: Rounded, Photo hero. Gallery: Mosaic, Photo strip.
- **Colors, sizes, spacing and shadows** are the design system's only (no custom values), and follow light and dark mode.
- **Motion:** each block's **Advanced** panel has **Reveal on scroll**; buttons also have **Magnetic** and **No arrow**.
- **Show to (1.43.0):** a Group's **Advanced** panel has **Show to**: Everyone, Signed out, Students, Faculty, Alumni, Partners (employers, community partners and alumni with employer status), Exhibitors (members of an organization with a Confirmed Table Registration) or Expo Attendees. It tailors the page to the visitor, so the Expo page can show students one part and partners another. It is **not access control**: the group's text is still in the page's source, so never put anything private in it. Staff see every group.
- **Photo styles (1.43.0):** **Gallery › Mosaic** and **Gallery › Photo strip** lay photos out in a grid or a strip, **Cover › Photo hero** puts a headline over a photo under a navy overlay, and **Image › Rounded** and **Image › Orange shadow** frame a single photo. The patterns **Photo hero**, **Photo strip**, **Photo and figures**, **Recap** and the whole page **Illinois Design Expo** use them. Their photos are placeholders: select one and choose **Replace** to use a real photo, and type last year's figures into the Recap.
- **Dark mode:** **Appearance › Preview in dark mode** in the page's settings shows the page as dark-mode visitors see it.
- **Features in the inserter (1.31.0):** the block inserter's **Careers & Industry** group offers only *features*, the live parts: Job board, Event calendar, Inquiry form, Eligibility check, Resume and Portfolio guides, Advising times and booking form, Meeting booking, Partner and alumni lists, Next event and Event dates for each event page, and so on. A feature brings no heading of its own: add your own heading and text blocks around it, or insert the section's pattern instead. Whole sections are no longer offered; ones already on a page keep working and editing as before.
- **The site's features among your blocks (1.23.0):** every Careers & Industry section can be placed on a page built from blocks: the job board, events lists, the spring fair, advising booking, the inquiry form, student portfolios, the partner strip, the pathways, the FAQ, the home page's path and partner cards, and the resume and portfolio guides. In the inserter, search for its name (for example "Job board" or "Questions"); it fills the page's width and works as it does on its own page, and its wording is edited in its side panel as before. Turn off **Show its heading** in the side panel to leave out its own label and heading and put your own heading blocks above it.
- A page made only of sections is drawn as before; as soon as it has any other block, WordPress draws it and each section fills its place. Without JavaScript, a feature placed among blocks shows a short note instead (the page's snapshot covers only pages made of sections). One of each feature per page.
- Pages made of the coded sections keep working as before until they're converted.
- **Converting the site's pages to blocks (1.25.0):** Appearance › **Convert pages** lists every page still made of sections.
  - **Preview** shows a page converted, without saving anything. **Convert** (or **Convert all**) saves it; the version before is kept with the page and as a revision, and **Restore** (or **Restore all**) puts back the kept version first (the revision only for a page converted before it was kept, while that revision is still there).
  - A converted page looks the same, but its page heading, text sections, lists, steps, figures, questions, tiles, partnership levels and buttons are ordinary blocks in the design system's styles: click to change the wording, move or remove blocks, swap a style, or add patterns between them.
  - **Features (1.29.0):** a part that shows live information or needs a script (the job board, events and dates, the spring fair's countdown, the eligibility check, the inquiry and booking forms, the guides, the home page's search box, student portfolios, the partner strip and alumni) becomes a *feature*: a small Careers & Industry block that holds only that live part. Its number, heading, intro text and links are ordinary blocks around it, so you can change, move or delete any of them. The feature's own wording (form labels, filter names, messages) is in its side panel under **Wording**. A list with nothing in it yet (no partners, no alumni) hides its heading too.
  - **Convert the rest:** a page converted before 1.29.0 still has those parts as whole sections. It's listed again on Appearance › Convert pages; converting it turns their headings and intros into blocks as well, and **Restore** undoes that step.
  - **Animated and drawn sections (1.30.0)** become ordinary blocks too: the home page's year-by-year path (a chapter per year), the ways to partner (tiles, smallest commitment first), the sponsored studios (timeline rows, the provide and receive lists, example projects), the Expo banner (a navy card with its figures) and day (numbered steps), the events page's Expo promo, the community example project, the exhibitions' gallery and the portfolio reviews' one-on-one box. Their motion becomes the site's simple fade-in and hover, and drawn artwork becomes an image block with a placeholder: select it and choose **Replace** to use a real photo. The home and pathways partner strips list your partners, so they stay features.
  - **Shared wording:** the ways to partner and the example projects were shared between pages (edited on Partner with us). Once those pages are converted, each page has its own copy to edit.
  - After converting, rebuild **Page snapshots** so search engines and visitors without JavaScript also see those live parts.
  - Buttons that opened the inquiry form now link to the contact page with the topic chosen (`/contact/?interest=…`), which opens the form the same way.
- **The header and footer in the Site Editor (1.24.0):** Appearance › Editor › Patterns › **Header** or **Footer** (or the links on Site Content › Site messages).
  - The band above the footer ("Part of the School of Art & Design") is ordinary blocks: click its eyebrow, heading or buttons to change them; a button's link and "open in a new tab" are in its toolbar. Buttons that open another site show ↗.
  - Select the **Site header** or **Site footer** block for its wording (Quick find, Menu, Sign in…; the footer's about line, bottom line and copyright holder) and which parts show (Quick find, the light/dark switch, the account button; the Elsewhere links, the privacy and terms links). An empty box uses the original wording.
  - The menus stay in Appearance › Menus; Quick find's page list follows the Main navigation menu.
  - Wording saved earlier on the old Header & footer screen moved into the parts when 1.24.0 first ran; that screen is now **Site messages** (page not found and the site's short messages).

## Converting the original pages to blocks

See **Converting the site's pages to blocks** above: Appearance › **Convert pages** previews, converts and restores each page.

## The site's features (section blocks)

The parts of the site that show live information or need a script are **Careers & Industry section** blocks. They belong on pages: they aren't offered for posts, and one placed in a post isn't shown. A section inside a synced pattern shows its original wording (edit a section on its own page). A page made only of sections (as every page was before 1.25.0) is edited like this:

Every page is edited in the block editor (Pages › the page):

- **Each page is a list of sections** ("Careers & Industry section" blocks) that look the way they do on the site. Click any heading, paragraph, button or list item to change it in place. Select a section to see its side panel: lists (add, reorder, remove), links, and text that only shows sometimes (empty states, confirmation messages). **Original** puts a field back to the theme's wording.
- **Sections** can be moved, removed or added from the block inserter: any page's sections, plus a plain **Text section** (eyebrow, heading, text, optional button) that can be used as often as you like. Numbered eyebrows (2.1, 2.2…) renumber themselves.
- **The big page heading is the page title**; type in it. The intro under it is part of the heading section.
- **Finding wording:** the page's settings panel has **Find wording**: type a few words or a field name to list the sections that hold it, and click one to jump to it. A section's **Wording** panel has a filter box when it has many fields.
- **Wording shared between pages** (the partnership options on Home and Partner with us; the sponsored-studio projects on Partner with us, Community and Exhibitions) is edited on **Partner with us**. On the other pages its panel says so and links there, and those pages show the Partner with us wording.
- **Search snippet:** what search results and link previews show, in the page's settings on every page. Since 1.46.0 nothing stands in for it: a page can't be published, or updated once published, without one (drafts can be saved), and the **Pages** list has a **Search snippet** column that says **Missing** for a page without one. Pages have no Excerpt box any more. On upgrading to 1.46.0, each page with an excerpt and no snippet got its excerpt as its snippet, once. News posts keep their excerpt.
- **Resume template button:** shown on the Resume guide's last step once **Last step › Template link** is set (for example to a PDF in the Media Library).
- **Portfolio guide:** each step is a **Guide step** block inside the guide section: edit it in place, reorder, add or remove steps. The "design type's own process steps" block marks where each type's process goes. The example portfolio beside the steps is editable in place too; choose which design type to show (and Website or PDF) in the guide section's side panel. Its example pages are drawn from layout data (since 1.12.0); if they ever look wrong, Careers & Industry › Settings › **Guides** switches back to the original drawing.
- **Portfolio guide › Edit layouts:** press **Edit layouts** above the Portfolio guide section (or in its side panel) to open the layout editor. Pick the design type, Website or PDF, and a page at the top (or from the thumbnails on the left).
  - **Moving:** click a block to select it (Shift-click for more), drag it to move it, and drag a handle to resize it; it snaps to an 8-unit grid, the page's edges, margins and center, and the other blocks (hold Alt to turn snapping off). Arrow keys nudge by 1 (Shift: 8), Tab goes through the blocks, and Ctrl+Z / Ctrl+Shift+Z undo and redo. The right panel has exact position and size, **Bring forward** / **Send back**, **Lock** and **Hide**; with several blocks selected, align and space them evenly.
  - **Text:** double-click a block (or **Edit text**, or Enter) and type on the page; bold and italic only, Esc or a click outside finishes. A block that doesn't fit its text, or runs off the page, is outlined in red with "Doesn't fit".
  - **Adding:** **Add** puts a new text, list, quote, stat, image (from the Media Library: then set its focal point, fill or fit, and zoom), drawing (from the drawing library), color block, or smart block (sketch progression, timeline, journey map, QR code) on the page. Smart blocks have their own settings in the panel: a sketch progression's counts and captions, a timeline's items, a journey map's stages, the address a QR code points to (a real, scannable code); a stat can have a ring with a percentage. **Duplicate**, **Copy** and paste (also onto another page; Ctrl+C, Ctrl+V, Ctrl+D) and **Remove** (Delete; removed blocks can be brought back). A block's drawings can be swapped for an image or another drawing.
  - **Pages:** with no block selected, the panel has the page's settings: **Add a page after this one** (blank, or a copy of any page's layout), move it within its step, its height (website), **Copy this page from** another design type (its matching page: the same page, or the step in the same place, replaces this one's blocks), whether it shows the master's footer line, reset it, or delete it. Steps that show a page show every page in that step.
  - **Design types** (top bar): rename them and their short names (on phones), reorder them, **hide** one (kept, with its example, but left out of the guide), and **Add design type**: a name, a short name and an example to copy, whose wording, steps and pages in both formats it starts with. Added types can be deleted (it asks first); the theme's six can be hidden but not deleted. The guide's buttons follow this list once the page is updated.
  - **Master** (top bar): the footer line on every page of the format in view, in every example: whether it shows, the name, the project's number and name, the page number, and where it sits. The PDF's is on to start, the website's off. A page can turn it off (or on, for the opening page) under This page.
  - **History** (top bar): each published version of the guide (its layouts, steps and examples' wording), who published it and when. **Restore** brings that version back into the editor, to check before Done and Update publish it; Undo takes it back.
  - **Wording:** the example pages' text is edited here, not in the side panel. If you'd changed it in the side panel before 1.14.0, the editor offers **Move the wording into the pages** once.
  - **Part names:** a selected block's **Part name** is what step pins point to (Hero image, Gallery, Title…); pick one, or give it a name of its own.
  - **Steps** (switch at the top, beside Layout): the guide's steps, in order: the shared opening steps, this design type's own steps, the shared closing steps. **Previous**, **Next** and **Play** walk through them with their pins drawn on the page. For the selected step:
    - rename it and change its heading (its paragraphs and tips stay in the side panel);
    - tick the **pages it shows** in this format, or **All the pages**; **The same pages in the Website and the PDF** applies a change to both. **Go back to its usual pages** undoes a choice; **New page for this step** adds a page after its last one;
    - **Pins:** change a label, choose what it points to, reorder or remove it; **Add a pin** and click a block (or select a block and **Pin the selected block**). A block with no part name gets one;
    - move it earlier or later, remove it, or **Add a step after this one**: on a design type's own step it's added to this example (or to every design type's, ticked) with a page of its own in both formats; on a shared step it's a shared step for every design type.
    - **Guide check** at the bottom lists what would look wrong on the site, each with **Go there**: a pin with nothing to point to on its step's pages, a step that shows no pages in one format (the whole example shows instead), a step showing the whole example with pins (they don't show then), and pages no step shows.
  - **Keyboard and screen readers:** every control has a name; the selected block, its position and size, and whether it fits are announced as they change. With the page focused: Tab and Shift+Tab move between blocks, arrows nudge, Enter edits, Delete removes, Escape clears the selection.
  - **Done** puts the changes in the page: the layouts, the steps (the Guide step blocks) and the examples' own steps ("Changes not published" shows until you update it); **Cancel**, × or Escape ask before discarding. Undo covers all of them.
- **Resume guide › Edit the resume guide:** everything about the resume guide is edited in one full-screen window, opened from the button above the section, its side panel, or a step's side panel (**Edit this step**). In the page editor itself the resume guide is a preview. The window shows the guide as the site draws it, always in light mode: its heading, the selected step's text and the example resume.
  - **Text:** click any text and type: the heading and intro, the step's heading, lead and paragraphs, the example resume, button labels. Select words for a bar with **B**, **I**, **U**, **Link** and **Clear** (Ctrl+B, Ctrl+I and Ctrl+U work too). Step names and callout labels stay plain text. Orange-outlined words in a step (such as the verbs list) are the example's own wording, filled in for each program; edit them in place too. Name, contact and section headings are shared by both examples; everything else belongs to the example you're on (switch at the top, where you can also rename it).
  - **Entries:** hover an entry in the example (a job, project, publication, research entry, award, role, skill group or school) for buttons to move it, add another below it or remove it; hover a bullet to add or remove bullets. Add skills by typing them into a skill group. A section keeps at least one entry (hide it in Layout instead).
  - **Steps:** pick a step in the list, rename it in place, move it, remove it, or **Add a step after this one**. Tick what it shows on the example (sections, or the whole resume). On Quantify impact, click OK, Better or Best to edit that version of the rewritten bullet.
  - **Callouts:** **Add a callout**, then click a part of the lit sections (or any spot; Alt-click for the exact spot even over a part). Or select words in the example and choose **Callout on this text** (or **Move** and a number, to move an existing one there). Drag a numbered pin to move it anywhere in the lit sections. In the step, click a callout's label to change it, its number to point it somewhere else, or × to remove it.
  - **Section** tab: everything in the section you last clicked (or pick it from the list): its heading, every entry's fields and bullets as text boxes with the same formatting bar, buttons to move, add and remove entries and bullets, and whether it shows (and in the side column) for this example.
  - **Layout** tab: drag sections (or use the arrows) to reorder them, untick **Show** to hide one, choose one or two columns (tick **Side column** on the sections that go on the right), and pick spacing and type size. Name and contact always come first; **Back to the original layout** undoes it. On phones, two columns show as one.
  - **Done** applies everything to the page draft (publish the page to make it live); **Cancel**, × or Escape ask before discarding.
- **Header and footer menus:** Appearance › Menus (*Main navigation*: top-level items are the menu buttons, their Description is the panel heading, child Descriptions are the line under each link, and the CSS class `see-all` marks the "see everything" link; *Footer columns*; *Footer: Elsewhere*).
- **Header and footer:** Appearance › Editor › Patterns › Header / Footer (1.24.0). The school band above the footer is ordinary blocks you edit in place; select the Site header or Site footer block for its wording and which buttons show. Links are in Appearance › Menus.
- **Page-not-found and message wording:** Site Content › Site messages (Appearance › Site messages without the Core plugin). It has a search box.
- Collections, events, advising and the job board have their own screens in the Core plugin.

**Dated copy to update each year:** the spring fair date and time (Fairs & Events page, the fair section's side panel), the Expo season, the Portfolio Review Night line on the Resume and Portfolio pages, the "Proposals due" labels, and the fair dates on the Employers and Community tiles.

## The header, footer and menus

- **Header and footer:** Appearance › Editor › Patterns › **Header** or **Footer**. The band above the footer is ordinary blocks; select the **Site header** or **Site footer** block for its wording and which buttons show. An empty box uses the original wording.
- **Menus:** Appearance › Menus. *Main navigation*: top-level items are the menu buttons, their Description is the panel heading, child Descriptions are the line under each link, and the CSS class `see-all` marks the "see everything" link. *Footer columns* and *Footer: Elsewhere* fill the footer. Quick find's page list follows the Main navigation menu.
- **Page not found and the site's short messages:** Site Content › **Site messages**.

## Page snapshots

Pages are drawn by `site.js`, so on their own they arrive with an empty `<main>`. A snapshot is the HTML `site.js` drew for a page, stored with the page and printed by the server. Search engines, link previews, screen readers and visitors whose script fails then get the real content, and `site.js` redraws it as soon as it runs.

- **Taken automatically** whenever a page is saved and published in the block editor. The editor opens the page in a hidden frame; the page draws itself as a first-time anonymous visitor would see it and stores the result.
- **After a theme update**, rebuild them at **Appearance › Page snapshots**. A reminder appears on the Dashboard and the Pages list while any are missing or out of date.
- **Live lists** (jobs, events, open advising times) show what they were when the snapshot was taken, until the script refreshes them.
- **Only when current.** A snapshot is printed only while it matches the page's current content, so an edit made outside the editor never shows old text.
- **Who can store one:** only people WordPress lets post unfiltered HTML (Administrators on a single site). The code is in `inc/snapshot.php`.
- **Pages built from blocks** are drawn by WordPress; their snapshot keeps only what each section block drew in its place.

## Jobs, events, advising, inquiries, accounts and emails

These have their own screens in the Core plugin (Careers & Industry in the admin menu). The plugin's [README](../careers-industry-core/README.md) explains each: the job feed, Events, the advising scheduler, collections, inquiries, accounts and sign-in, partners and alumni, permissions, the 118 editable emails and the background tasks. Events are explained next.

## Events

An Event is one occurrence (a workshop, a talk, an exhibition, a review night, a field trip) that you make and keep on this site: the site is the only place its details are kept. A repeat on another date is a separate Event, made with **Duplicate**; the copies stay linked as a Series. Staff run them from **Careers & Industry › Events › All events**.

The site neither reads from nor sends to the university's Webtools calendar (since 1.48.0). Enter an Event there by hand as well if you want campus reach. To show the site's Events in another calendar that accepts a subscription address (a department's shared calendar, say), add the Site calendar's address to it by hand (see *Subscribe and Add to calendar* below).

- **Make one.** **Add event** opens the editor. Write the title, then fill in the **Details** box below the content (on newer WordPress it sits in the *Meta Boxes* pane at the bottom; open it if it is folded):
  - **Date**, and **End date** for an Event that runs more than one day.
  - **From** and **To**, in Chicago time whatever the site's time zone, or tick **All day**. With no end time it lasts an hour; an end before the start is refused.
  - **Place** and **Description** (plain text; a blank line starts a new paragraph).
  - **Event Type**: Workshops, Guest Speakers, Exhibitions, Portfolio Reviews, Field Trips, or None.
  - **Audience**: students and partners, students, or partners.
  - **Sign-up**: *People can sign up* (on for a new Event) and a **Limit** (empty for none). A full Event takes a waitlist. For a Portfolio Reviews Event, **Students book Review Sessions (booking)** replaces sign-up: see [Portfolio reviews](#portfolio-reviews).
  - **Outside link** and its **Label** (*More information* if left empty), for a registration page elsewhere.
- **Repeat it with Duplicate (1.51.0).** **Duplicate** (in the Details box, or under the Event's title in All events) makes a copy and opens it, saying *Duplicated. Give this one its date, then publish it.* The copy is a Draft with the same title, free area, photo, place, description, Event Type, audience, sign-up and its limit, outside link and booking. It has no date, and its **From** and **To** already show the original's times of day, so you only pick the day. Nobody is signed up for it, and it is not Cancelled even when the original is. It can't be published until it has a date (*Give the event a date.*); then it has its own address, its own sign-ups and its own emails. A copy of an Event with booking has booking on and nobody on it: once published, its Review Event has the original's settings (Slot length, gap, Event Format, reviews per student, when booking opens and closes, *Staff approve every Reviewer*), but none of its Reviewers, Availability or Review Sessions, and no Event Zoom Link (enter the new date's on its screen).
- **A Series (1.51.0).** An Event and its copies, and copies of those, are a Series. In All events the **Series** column says *N dates*, linking to that Series alone (**Show every Event** goes back), and an Event's Details box lists the others with their date and state. **Unlink from this Series** in the Details box takes that one Event out; the others stay linked. An Event unlinked and duplicated later starts a new Series; it does not rejoin the old one. Changing one Event of a Series never changes the others.
- **What visitors see of a Series.** On a list, the upcoming Published Events of a Series that share an Event Type and an audience are one entry: the earliest one's title, photo, place, time and sign-up button, with its dates under the title (*Feb 9, Feb 16, Feb 23 and 3 more*), each date linking to its own page. Signing up from the entry signs up for the earliest date; for another date, open its page. A date for a different audience or Event Type is an entry of its own, and a Draft, Cancelled or Past Event is never among the dates. Each Event's page lists the other upcoming dates of its Series under *Other dates*.
- **The free area.** What you write in the editor's content (any blocks, the site's styles and patterns) shows on the Event's page below its facts. **Event photo** in the sidebar sets its picture; without one, the page and the lists use a drawing for its Event Type.
- **Draft, Published and Past.** A **Draft** is seen only by staff (use **Preview**); it has no address, and is never listed. **Publish** puts it on the site: on Fairs & Events, on its Event Type's page, and on its own page. Publishing needs a valid date: if the Details are refused (no date, for example), the Event stays a Draft and the editor says why. You can also schedule the publish for later. An Event is **Past** once its end has gone by: it leaves the lists and takes no more sign-ups, and its page stays up and says *This event has passed*.
- **Its address.** An Event's page is `<its Event Type's page>/<title>-<YYYY-MM-DD of its start>/`, for example `/events/workshops/resume-clinic-2027-02-09/`; with no Event Type it is directly under Fairs & Events (`/events/resume-clinic-2027-02-09/`). Two Events with the same title on the same day get `-2`, `-3`. Changing the title, the date or the Event Type changes the address, and every address it has had still arrives at the page. A real page at the same address always comes first.
- **The lists.** Fairs & Events lists every upcoming Published Event, soonest first, and each type page lists its own; each entry's **Details** opens the Event's page. An Event that has started and not ended (an exhibition that runs for weeks, say) shows as *On now, until* its last day, with no sign-up button. The Portfolio Reviews page lists the Expo's Review Event first, then the Portfolio Reviews Events; each appears once, and an Event with booking links to its own page. Fairs & Events also lists the current Illinois Design Expo, while it is public, as one entry on its day linking to the Expo page, with no sign-up (it is not on the type pages or the home page).
- **All events.** **Upcoming** (the default), **Past**, **Drafts**, **Cancelled** and **All** filter the list, and the Event Type menu narrows it; the **State** column says Draft, Published, Past or Cancelled, and the **Series** column how many dates its Series has. The **Sign-ups** column shows who has signed up out of the limit and opens **Sign-ups and check-in** for that Event. A **Trash** link appears while any Event is in the trash: a trashed Event's page is gone (not found), its sign-ups are kept, and **Restore** puts it back as it was, page included.
- **Signing up (1.49.0).** People sign up on the Event's own page or from the lists: the same button in both, offered exactly when the lists offer it (the Event is Published, not Cancelled, its sign-up is on, it has not started, and the person's account may sign up for events). A full Event takes a waitlist; when someone cancels, the next person moves up and is emailed. Someone signed out sees what the lists show them.
- **Changing an Event people signed up for (1.49.0).** While people are signed up for a Published Event that has not passed, the Details box says *N people are signed up and will be emailed about a change of time or place.* Changing the date, the times, *All day* or the place of a Published Event that has not passed moves their sign-ups with it and emails each of them once (*Changed:*, with the new details and what they were before); if the day changed, the day-before reminder (when reminders are on) goes again. Changing only the title, the description or anything else emails nobody, and their account shows the new title. Re-typing the same place with different spacing is not a change. A change to a Draft, a Past or a Cancelled Event emails nobody. Raising the **Limit** moves people off the waitlist (they get the usual *You're in* email); lowering it takes nobody off. Sign-up can't be turned off while people are signed up: cancel the Event instead. An Event that has passed can't be given a date still to come while people are signed up for it (they signed up for the day that has gone by): the save is refused with *This Event has passed and people were signed up for it. Make a new Event for the new date.* Make a new Event instead; with nobody signed up, the Event can be re-dated. In the rare case that someone was signing up at the very moment you saved, the time and place are not changed (the rest is saved) and the Details box says so: save again.
- **A refused save keeps what you typed.** When the Details are refused, the box shows what you typed, with the reason, until a save goes through; the Event keeps the details it had.
- **Cancelling (1.49.0).** **Cancel** in All events (or *Cancel this Event…* in the Details box) is offered for a Published Event that has not passed. The confirmation names the Event and its date and says how many people will be emailed (everyone signed up or on the waitlist; for an Event with booking, everyone booked, reviewing or on the waitlist, see [Portfolio reviews](#portfolio-reviews)). Cancelling emails each of them once (*Cancelled:*), closes their sign-ups, and takes the Event off the lists and out of their accounts; its page stays up and says *Cancelled*, with no sign-up. Pressing it twice, or sending the confirmation again, emails nobody. It is listed under **Cancelled**, and you can still edit it (that emails nobody). **Restore** is offered only when the cancellation emailed nobody; otherwise the screen says *People were emailed that this Event is cancelled, so it cannot be restored. Duplicate it to run it again.*
- **An Event people signed up for stays Published (1.49.0).** Switching it to Draft, Pending or Private, scheduling it for later, or moving it to the Trash, from the editor, a list or anywhere else, is refused with *N people are signed up for this Event. Cancel it instead, so they are told.* Cancel it first. (An Event with booking is held the same way while people are booked, reviewing or on the waitlist.) A Past or Cancelled Event can go to the Trash.
- **Deleting for good (1.49.0).** In the Trash, **Delete Permanently** of an Event with sign-up records opens a confirmation that says how many records go with it (they can't be recovered); **Keep it** leaves it in the Trash. **Empty Trash** and a bulk delete leave such Events (and those whose Review Event has Reviewers or Review Sessions) in the Trash and say how many they left: *N Events with sign-up or review records were kept. Delete each one from its row to confirm.* An Event with no sign-up records is deleted as WordPress deletes anything.
- **Who is emailed.** The person who signs up gets *Signed up* (or *On the waitlist*, then *Off the waitlist* when a place opens), and *Reminder the day before* when **Settings › Accounts and sign-in › Event reminders** is on. Everyone signed up or on the waitlist gets *Time or place changed* and *Event cancelled*, as above. Nothing else about an Event emails anyone: not making, publishing, duplicating or unlinking it, not a new title, and not the Site calendar. Staff are not emailed about sign-ups. All six are in **Settings › Email**, group Events; change their wording there. An Event with booking sends the Portfolio reviews emails instead (see [Portfolio reviews](#portfolio-reviews)).
- **Subscribe and Add to calendar (1.51.0).** The **Site calendar** is a calendar of the site's Events that anyone can subscribe to, at `<the site's address>/site-calendar.ics`. Fairs & Events ends with **Subscribe**, which opens it in the visitor's calendar app (Apple Calendar, Outlook), and **Copy the address**, which copies the plain `https://` address so the visitor can paste it into an app that asks for one (Google Calendar: *Other calendars › From URL*; Outlook on the web: *Add calendar › Subscribe from web*); the page says *Address copied.* (In a browser that can't copy, it opens the address instead.) It holds every Published Event until 30 days after it ends, a Cancelled one marked cancelled for 30 days after it was cancelled, and the Illinois Design Expo from when it is public until 30 days after it, as an all-day entry on its day linking to the Expo page, with its portfolio review at its own times. Each entry has the title, the time, the place, the start of the description and the page's address; never the free area, who signed up or anyone's name. Drafts, scheduled and trashed Events are never in it. A change to an Event changes its entry in every subscriber's calendar, and Cancel marks it cancelled, the next time their app checks (apps check about every hour; some take longer). An Event's page also has **Add to calendar** while it is Published, not Cancelled and not Past: it downloads a calendar file with that one Event, for someone who wants just that date.
- **Upgrading to 1.48.0.** The calendar settings screen is gone, and once, on updating, the site clears what the Webtools calendar left: every event sign-up (each was for a calendar event), every Review Event made from the calendar with its Reviewers, sessions, waitlist and survey answers, and the calendar's settings and cached copies. The Expo's Review Event and everything booked on it stay. Make the coming Events again in **All events**.

## Organizations on the site

The Employers page, the Community page and the partner strip come from Organizations (Accounts › Organizations). Each organization has a few public details and three staff choices.

- **Listed.** Tick it to show the organization on its page. An organization that isn't Listed, and any draft or private one, never shows. Nor does a Prospect, even when Listed or In the Strip (see [Relationship and Prospects](#relationship-and-prospects)).
- **In the Strip.** Tick it to add the organization's name to the strip on the home and Pathways pages (the strip shows names, not logos). It doesn't need Listed.
- **Partnership level.** Program Partner, Studio Partner, Supporter or none. Pages show the levels in that order, then each by name.
- **Details.** Website, location, summary, logo, focus area (community), industries and majors (employers). A Member can edit these on the account page's **Organization** tab; staff can edit them on the organization's screen. An alum who is a Member shows the organization's name as their company, and can't change it.
- **Ways engaged.** Tags on the organization: *Hiring*, *Illinois Design Expo*, *Portfolio reviews*, *Sponsored studio*, *Field trip*. They count the last two academic years (from 1 August of the previous academic year).
  - Hiring: a job the organization posted that went live in that time.
  - Illinois Design Expo: a confirmed Table Registration (or one asking to withdraw) for an Expo that has started.
  - Portfolio reviews: an approved Reviewer from the organization at a Review Event that has started.
  - Sponsored studio and Field trip: you tick these on the organization's screen, and untick them when they're stale.
  - Tags can take up to 12 hours to catch up. Saving the organization updates them at once.
- **Members' requests.** A Member can **Ask to be listed**. It waits in the Review queue until you approve or decline it, and they are emailed either way. Ticking **Listed** yourself while a request waits counts as approving it. **Remove us** takes the organization off the pages at once, and you get an email for information.
- **Table Registrations.** Confirming one for an organization that isn't Listed suggests listing it.

**The one-time move.** Accounts › Organizations has a move screen (`admin.php?page=cic-accounts&tab=orgs&move=1`) that turns the old Employers, Community Partners and Alumni entries into Organizations.

1. Download the alumni list (CSV). The Move button won't work until you tick that you have. Download the Employers and Community entries (CSV) too: it has every field of every entry.
2. Check each match, or choose **Create new**. The move never takes anything away from an organization: a published entry makes it Listed (a draft never unlists it), the level is only raised, In the Strip is only added, and empty fields are filled while nothing is overwritten. A note under an entry's name says what the move cuts or leaves behind (a summary over 300 characters, a location over 100, a website that isn't one, the semesters active); the CSV keeps the full text, and the activity log records what was cut.
3. Press **Move**. The old entries are deleted, and the move runs once. Then rebuild the Employers, Community and Alumni page snapshots in **Appearance › Page snapshots**: the move marks them out of date, so they aren't shown until rebuilt.

**Upgrading to 1.47.0.** On a site that already had content, updating doesn't create any Organizations, and the organizations you have aren't Listed yet. Until you run the move, the Employers and Community pages are empty, the strip on the home and Pathways pages is gone, and the Alumni page shows only Public Alumni Profiles: the old entries stay in the database but don't show. A warning on the Dashboard and the Careers & Industry screens links to the move screen until it's done. Run the move soon after updating.

### Relationship and Prospects

Each organization has a **Relationship**: Prospect, Engaged, Partner or Dormant. It is for staff only: it is never on the site, in an email or in a person's export, and only people given **Manage relationships** see it.

- **The switch.** Settings › Relationships has *Turn on relationships* (on to start with). Turning it off hides the Relationship screens; it doesn't change any rule below.
- **Giving Manage relationships.** Settings › Permissions ends with a *Manage relationships* section, one checkbox for each Administrator. Being an Administrator isn't enough: check the people who should see it, then press **Save**. Every change is in the activity log; the log shows what changed in a Relationship only to people with the permission.
- **Choosing one.** The *Relationship* box on the organization's screen (and a *Relationship* column on Accounts › Organizations) has Prospect, Engaged and Dormant. You can't choose Partner: an organization is Partner while it has a Partnership level, and goes to Engaged when the level is removed (then you can choose Dormant). You can't choose Prospect for an organization that has Members. A new organization starts at Engaged, and so does one made by an approval or a request.
- **What Prospect hides.** A Prospect is an organization we hope to work with but haven't yet. It is never shown on the site, even when Listed or In the Strip: not on the Employers or Community page, in the strip, on an Industry page or among the Expo's Exhibitors. Its Listed and In the Strip settings stay as you set them, so moving it to Engaged shows it as you left it.
- **A Member joining.** When someone becomes a Member of a Prospect, it becomes Engaged. A Dormant organization stays Dormant.
- **Upgrading.** The first time the site runs this version, every organization (drafts and trashed ones too) gets a Relationship: Partner if it has a level, Engaged if not. Nothing on the site changes.

### Contacts

A **Contact** is a person the program has a relationship with, who may or may not have an account: an Employer Partner's hiring manager, an alum, someone met at the Expo. Contacts are for staff only: they are never on the site, in the directory, in search, in a feed or in an email, and only people given **Manage relationships** (Settings › Permissions) see them. With *Turn on relationships* off (Settings › Relationships) there is no Contacts menu.

- **Where.** *Contacts* under Careers & Industry, with *Tags* beside it. The list shows Name, Email, Organization, Class year, Tags and Account. Add one with **Add Contact**; the title is the name. Deleting one is your choice: move it to the Trash, then empty the Trash yourself (the site never empties it for you). Deleting it for good also deletes the touchpoints and notes about that Contact alone; ones also about an Organization stay with the Organization.
- **What it holds.** Email, phone, LinkedIn, job title, Organization (pick from the list), the past organizations (kept for you when the Organization changes), class year, degree and address. An email can belong to only one Contact. The screen explains a refusal in a notice and saves nothing from the box: a class year later than this year or before 1950, a LinkedIn address that isn't linkedin.com, an email another Contact has (one in the Trash counts, so restoring never makes two), or the email of a student's account. **Students can't be Contacts.** A class year is for alumni.
- **Connecting.** When someone's account is approved (or its email changes, or you save the Contact's email), the site looks for the Contact. An exact match on email (capitals and spaces don't matter) connects them straight away, and the Contacts list says *Connected by matching email* until you press **Got it**. Accounts that look alike (the same name, the same address without dots or a +tag, or an email one or two letters apart) are listed in the Contact's *Account* box, and the Contacts list shows *To confirm* in its Account column: press **Connect** or **Not this person**. Students, Administrators and accounts not yet approved are never connected, and a Contact and an account connect to one each at most.
- **After connecting.** The person owns their profile. Their name, email, phone, job title, class year and degree (and the Organization, when they have one) come from their account, show as text on the Contact and can't be changed by staff; LinkedIn, address, tags and past organizations stay yours. Anything you had filled in that differed is kept in the *To review* box, with the date. If the account is deleted, or becomes an Administrator, the Contact keeps its values and is simply not connected any more.
- **Inviting.** A Contact with an email that has no account shows *Invite to sign up* in the *Account* box: choose Alumni, Employer Partner or Community Partner and press the button. It sends the usual invitation to join, and the account connects by invitation when it's approved. A Contact whose email already has an account shows "{email} has an account." instead.
- **Privacy.** A person's Export Personal Data holds their Contact's profile (not tags, values to review, matches or your notes), and Erase Personal Data by email deletes the Contact, in the Trash or not. Deleting an account doesn't delete its Contact. The activity log shows every Administrator that something happened to a Contact (what, when and who), but the details of it only to people with the permission.

### The Relationships page

**Careers & Industry › Relationships** is one screen for the program's Organizations and Contacts: who they are, when you last spoke, and what you've written about them. It's staff only. Only people given **Manage relationships** (Settings › Permissions) see it, and it is gone while *Turn on relationships* (Settings › Relationships) is off. Nothing on it is ever on the site, in a feed, in search, in an email or in a person's export of their data.

- **Two lists.** The **Organizations** tab shows each Organization with its Relationship, its Partnership level when it is a Partner, how many Contacts it has and when you last logged a touchpoint. The **Contacts** tab shows each Contact with its class, job title and Organization, its tags, an *Account* mark when it is connected to an account, and its last touchpoint. Lists show 100 rows at a time: press **Show more**.
- **Searching.** Type in the search box to look through both lists at once, by name, email, employer, website, location, job title, class year or tag. Results are grouped under Organizations and Contacts, and update as you type. A search ignores the segments and filters (the bar greys out); choosing a segment ends the search.
- **Segments and filters.** For Organizations: *Active* (Partner or Engaged, the one you start on), *Partners*, *Prospects*, *Quiet 90+ days*, *Open tasks* (it has at least one open task), *Dormant* and *All*, each with a count, and a type filter (All types, Employers, Community). *Quiet* means a Partner or Engaged Organization with no touchpoint in the last 90 days, or none at all. For Contacts: *All*, *Alumni* (has a class year), *With an account* and *To link* (people who took part in an event and might be a Contact you have; see *People who took part* below), with filters for a tag and a class year. On a phone, the segment bar scrolls sideways.
- **The panel.** Select a name to open its panel on the right (it fills the screen on a phone). Close it with the × button, the Escape key or by selecting outside it; if you've typed something you haven't saved, it asks first, and **Cancel** keeps the panel open with your text. A link such as `admin.php?page=cic-relationships#org-123` opens a panel directly, so you can share one. The top shows the name, where it is, and, for an Organization, a *Relationship* select that saves as soon as you change it (a Partner shows as Partner, with its level, until the level is removed). The buttons under it are **Log touchpoint**, **Add task** and **Add note**. Below them are folds you open and close; the page remembers which you opened.
- **Logging a touchpoint.** A **touchpoint** is one thing that happened: an email, a call, a studio visit, a portfolio review, a gift and so on (pick the *Type*). Open *Log a touchpoint*, set the date (today unless you change it; no later than today), choose the type, and write what happened. On an Organization you can say who it was *With*. Logged from a Contact who works at an Organization, it shows on both. Logging a touchpoint never changes a Relationship; you choose that yourself. **Add a follow-up task** adds *Follow-up task* and *Due*: the site logs the touchpoint and adds a task for you, about the same Organization and Contact, called “Follow up with {name}” (the Contact's name, else the Organization's) when you leave the title empty. Like the touchpoint, a follow-up logged from a Contact who has a current Organization is about both. A date that isn't a real one refuses both, so nothing is half-saved. **No follow-up** clears the two fields.
- **Tasks.** A task is a to-do for one staff member (anyone with Manage relationships), about this record. The *Tasks* fold lists the open ones, each with when it's due (*Due today*, *Due tomorrow*, *Overdue since Dec. 3*, *No due date*), an *Overdue* mark, how it repeats and, when it isn't yours, *Assigned to {name}*; then the ones done in the last 30 days, with **Reopen**. Add one with **Add task** (the *Task*, *Due*, who it's *Assigned to*, whether it *Repeats* weekly or monthly, counted from the due date or from when it's done, and *Notes*). A task from a Contact's panel is about that Contact only. **Mark done** finishes one: a repeating task then says “Done. The next one is due {date}.” and makes the next one once. Select a task's title to change it in place (**Save task**), or **Delete task**, which asks first and can't be undone.
- **My tasks.** The first tab, **My tasks**, lists the open tasks assigned to you in groups: *Overdue*, *Today*, *This week* (by the coming Sunday), *Later* and *No due date*, each with its count. Choose **Assigned to** to see everyone's, another person's, or *Needs a new owner* (tasks whose owner no longer has Manage relationships). **Add task** opens the same form as a panel's, with an *Event* select; choose a task's title to change it in place, **Mark done** to finish it (a repeating task says when the next one is due) and **Reopen** in *Done in the last 30 days* to bring one back. Each row says what it is about: the Event links to its edit screen, the Organization and Contact open their panels. On an Event's edit screen, the **Tasks** box lists its open tasks and links to **Add and change tasks in My tasks**, which opens the tab for that Event.
- **Notes.** A **note** is free text for you and your colleagues, on an Organization or a Contact. A note written on a Contact's panel stays on that Contact. Press **Edit** to change one in place. A Contact that connected to an account may show *To review*: the values you had that differed from the person's account.
- **Editing in place.** The *Details* fold changes an Organization's name, website, location and email domains, or a Contact's profile, work, contact details, address and tags, with **Save details**. A refused field shows its reason under it and nothing is saved. An Organization's *Contacts* fold edits a Contact's name, job title, email and phone, adds a Contact, or removes one (it stays a Contact, with the Organization under its past organizations). A Contact connected to an account shows the account's fields as text: only the person can change them. The Partnership level, Listed, In the Strip, type, summary and logo stay on the Organization's own edit screen, linked from the panel as **Open the full edit screen**, and so do a Contact's full screen and its Account box.
- **Deleting.** **Delete** on a touchpoint or a note asks first, then removes it for good. If the site couldn't delete it, the panel says "Something went wrong. Reload the page and try again." and nothing is logged. Besides Delete, they go only when a Contact goes: erasing a Contact deletes all of its touchpoints and notes, and deleting a Contact for good (emptying it from the Trash) deletes the ones about that Contact alone. Ones also about an Organization stay with the Organization, naming "a deleted Contact". Deleting an Organization or a staff account keeps them. Each Delete is in the activity log (*Touchpoint deleted*, *Note deleted*); its detail shows only to people with Manage relationships. A Contact's own *Contact deleted* line stands for the touchpoints and notes that went with it.
- **Import and export.** The fourth tab moves Organizations, Contacts, touchpoints, staff tasks and plan template steps in and out as CSV files. See *Importing and exporting relationships* below.
- **Plan templates.** The last tab keeps the templates that Events and Expos start their plans from. **New template** opens an empty one; choose a template’s name in the list to change it. Each step has a *Step* title, *Days from the event* (a minus sign for days before, such as -14; empty for no due date), *Assigned to* (*Whoever starts the plan*, or a staff member), *Notes*, a *Checklist* (one item per line, up to 30), *Links* (one per line: the web address, then a space and a label if you like, up to 10) and *Ticks itself when* (*Staff tick it*, or Registration opens, Exhibitors are confirmed or Reviewers are confirmed). **Move up**, **Move down** and **Remove step** change the order; **Add step** adds one at the end. **Save template** saves your changes; a refused field shows its reason under it and nothing is saved. **Delete template** asks first, and plans already made from it keep their steps. **Apply to upcoming Events** changes the open steps of every upcoming Event and Expo whose plan came from the template (finished steps stay as they are) and adds steps the plan doesn’t have yet, except a step you deleted from that plan; it is off until the template is saved, and asks first.

### People who took part

After a Review Event or an Expo is over, the site adds the people who took part to your Contacts and logs that they took part, so nobody has to type them in. It is staff only, like the rest of the page, and nobody gets an email because of it.

- **Who.** At a Review Event: its approved Reviewers. At an Expo: the Representatives of confirmed Table Registrations, the accepted Panelists and moderators of published Program items, and the approved Reviewers of the Expo's own portfolio review. Presenters aren't included. A Cancelled event is skipped. Students (an account that is a student's, pending ones too), Administrators and anyone with no email are left out: no Contact, no touchpoint, no row.
- **When.** The site's morning run looks at every event that ended in the last 30 days. Running an event again changes nothing: each person gets one touchpoint per event, and so does each Organization.
- **What it does with each person.** If their account is connected to a Contact, or a Contact has their email, that Contact is used: the site fills in its job title and Organization only where they are empty, and never changes the fields of a Contact connected to an account. If no Contact matches but one or more are close (the same name, the same email apart from dots or a +tag, an email a letter or two apart, or the same email before the @ at another address), the person waits for you under **To link**, with no Contact and no touchpoint yet. Otherwise the site creates a Contact from their name, email and job title, with a Representative's Organization from their Table Registration, or a Reviewer's when the organization they typed matches the name of exactly one Organization (else what they typed goes in the job title line).
- **The touchpoints.** Each linked or new Contact gets one touchpoint dated the event day, such as “Representative and Reviewer at Illinois Design Expo 2027.” Each Exhibitor's Organization gets “Exhibitor at {Expo}.”, and the Organization of every other person linked or created gets “Took part in {event}.” A touchpoint you delete isn't written again.
- **To link.** On the Relationships page, open **Contacts › To link** (or use the link `admin.php?page=cic-relationships&tab=contacts&seg=tolink`). The count line says how many people wait (“3 people to link”, or “Nobody to link.”). People are grouped under each event's name and date, newest first, 100 at a time. Each row shows the person, their role and Organization, and **Might be:** with each Contact the site suggests and why (“Same name”, “Same email apart from dots or a +tag”, “Email a letter or two apart”, “Same email before the @”), best first. Select a suggestion's name to open its panel.
- **Compare.** Opens the person beside each suggestion: Name, Email, Works at and Job title. On a wide screen it is a table, each suggestion headed by its name and email; on a phone, one box per suggestion. A suggestion's field that matches the person's ends with “(same)”.
- **Link, Create or Not now.** **Link to {name} ({email})** links the person to that Contact (the first suggestion's button is the blue one). **Create a new Contact** makes a Contact for them instead. Both log their touchpoint, and the Organization's, straight away, and the row says “Linked to {name}. Touchpoint logged.” or “Created a Contact for {name}. Touchpoint logged.” **Not now** takes the row away (“Not now. {name} comes back after the next run.”): the next run of that event, while it is in the last 30 days, holds them again. There is no way to link several people at once, as each row is a guess and a wrong link puts a touchpoint on the wrong person. If the site refuses (someone else is linking at that moment, say), the row stays and says why.
- **On the Expo and Review Event screens.** Each has a **People who took part** section (not the Expo's own portfolio review, whose people are on its Expo's screen, and not a Cancelled event). Before the event is over it says “Once this event is over, the people who took part are linked to Contacts and logged as touchpoints.” After, it says how many people wait (“3 people to link.”, “1 person to link.” or “Everyone who took part is linked.”), with **Link them on the Relationships page** when someone waits, and the button **Log who took part now**, which runs that event straight away instead of waiting for the morning run and says “Logged who took part: 2 linked, 1 new Contact, 0 to link.” If someone else is linking people at that moment, it says “Someone else is linking people right now. Try again in a moment.” instead, and nothing is logged: press it again. The button is refused for an event that isn't over. The morning run looks back 30 days; an event it couldn't run on its last day (someone else was linking) is logged only when you press the button. Only people with Manage relationships see the section.
- **Privacy.** Erasing a person's data by email (Tools › Erase Personal Data) also removes them from To link. Nothing in To link is in a person's export of their data.

### Staff tasks

A **staff task** is a to-do for one staff member (someone with **Manage relationships**), optionally about an Event, an Expo, an Organization and a Contact, with an optional checklist and links. Everyone with Manage relationships can see and change every task, so colleagues can cover for each other. Tasks are staff only: never on the site, in a feed, in search or in a person's export of their data.

- **My tasks.** The first tab of **Careers & Industry › Relationships** lists the open tasks assigned to you, soonest first, in groups (*Overdue*, *Today*, *This week*, *Later*, *No due date*). **Assigned to** shows someone else's, everyone's, or *Needs a new owner*. **Add task** takes a title, a due date, who it is *Assigned to*, an *Event*, *Repeats*, *Every*, *Counted from* and *Notes*. A due date is optional, except on a repeating task. Choose a task's title to change it, **Mark done** to finish it, **Reopen** to bring a done one back (the last 30 days show) and **Delete task** to remove it for good, after a confirm.
- **On a panel.** An Organization's or a Contact's panel has a *Tasks* fold with the open tasks about that record and the ones done in the last 30 days, and an **Add task** button. A task added from a Contact's panel is about that Contact only, as a note is. **Log a touchpoint** can add a follow-up task in the same step (**Add a follow-up task**); it is assigned to you and about the same records as the touchpoint, so one logged from a Contact who has a current Organization is about both. The Organizations list has an *Open tasks* segment and a count of open tasks on each row.
- **Repeats.** A task can repeat every 1 to 52 weeks or months, counted from its due date or from when it is done. When you mark a repeating task done, the site makes the next one once (same title, notes, owner, records and repeat), due on the next date after today, and says “Done. The next one is due {date}.” A late task never makes an already overdue one. A monthly task keeps its day of the month, so one due Jan. 31 comes up Feb. 28, then March 31. Reopening a task doesn't delete the next one, and finishing it again doesn't make another.
- **Who gets a task.** Only a person with Manage relationships can be assigned one. If someone loses the permission or their account is deleted, their tasks stay, they get no emails, and the tasks show under *Needs a new owner* in My tasks until you assign them to someone else. Nothing reassigns or deletes a task on its own.
- **Two emails** (Settings › Email, group *Staff tasks*; change their wording there). *Tasks this week* goes to each staff member on Mondays, once a week, with their open tasks due by Sunday and any overdue; no tasks, no email. *Task overdue* goes to the person it's assigned to the first morning after the due date passes, once for each due date, and only for a task due in the last 7 days. Both go from the site's morning run (7 a.m. Chicago time). There is no way to opt out: they are staff's own reminders and go only to staff.
- **Your calendar link.** Under the list, while *Assigned to* is you, **Your calendar link** shows a private address. Subscribe to it in Outlook (or another calendar app) and your open tasks with a due date appear as all-day entries, in a calendar called “My tasks · Careers & Industry”. **Copy link** copies it. Anyone with the link can read your tasks, so keep it to yourself; **Reset the link** makes a new one and the old one stops working. Outlook checks the link every few hours on its own schedule, so a change takes a while to show. The link stops working if you lose Manage relationships or relationships are turned off.
- **Expos, checklists and links.** The task form has an **Expo** select (*No Expo* first; it shows when there are upcoming Expos), a **Checklist** (one item per line) and **Links** (one per line: the web address, then a space and a label if you like; only addresses that start with http:// or https:// are accepted). In My tasks each checklist item is a checkbox: ticking it saves at once, and the task itself is done only when you press **Mark done**. Links open in a new tab. Opening My tasks with the Expo's link (`&expo=`) shows that Expo's tasks, with “Show tasks for every Expo” to go back.
- **Plan steps.** A task made by an Event or Expo's plan says “Step in the {template} plan”. A step set to tick itself says “Ticks itself when registration opens.” (or the other check) and, once the site has ticked it, “Ticked by the site”; you can reopen it. Plans start from the **Plan templates** tab, described above; Apply there changes the open steps only. A step stays with its Event or Expo: its *Event* and *Expo* can't be changed, and say “This step belongs to a plan, so it stays with its Event or Expo.” To take a step out of a plan, delete it; a step deleted from one plan stays deleted when you Apply.
- **On an Event.** An Event's edit screen has a **Plan** box. With a plan it lists the plan's steps and then the Event's other open tasks under *Other tasks*; without one it offers to start a plan (see *Event plans and templates* below). It links to **Change the plan in My tasks** (or **Add and change tasks in My tasks** with no plan), which opens the tab filtered to that Event. The box only lists; tasks are added and changed in My tasks.
- **Deleting.** Staff can delete a task from My tasks or a panel; it is logged (*Staff task deleted*). Erasing a Contact also deletes the tasks about it. Deleting an Event, an Organization or a staff account leaves its tasks, which then say they are about “a deleted Event” or “a deleted Organization”. You can still change such a task.
- **Importing and exporting.** Staff tasks are one of the CSV kinds on the **Import and export** tab (see below).

### Event plans and templates

A **Plan template** is a reusable list of steps, such as "Open registration" or "Confirm the room". An **Event plan** is the list an Event or an Expo gets when you start it from a template: each step becomes a staff task about that Event or Expo, so plan steps appear in My tasks, in the Monday email and in the calendar link like any other task. Templates and plans are staff only: never on the site, in a feed, in search or in an email to anyone but the step's owner.

- **Making a template.** Use the **Plan templates** tab of the Relationships page (see above). Each step can have a due date counted from the event day, an owner, notes, a checklist, links and a self-tick (below).
- **Starting a plan.** An Event or an Expo has one plan, from one template. On an Event's edit screen, choose a template in the **Plan** box under *Start a plan from a template* and save the Event; the steps are added when you save, so a new Event can start from a template at its first save. On an Expo, choose a template in the *Plan template* box of the new Expo form, or press **Start plan** in the *Plan* section of an existing Expo. Starting a plan only adds tasks. An Event or Expo that already has a plan can't start another. A copy made with **Duplicate** doesn't get the original's plan, but its Plan box already has the original's template chosen, while the copy is a Draft and the original is still in its Series. For a copy made before this was recorded, or once the original is unlinked or in the Trash, the box chooses the template of the earliest Event of the Series that has a plan.
- **Who gets each step.** A step goes to the staff member it names, or to whoever starts the plan when it names nobody. The site checks a step's owner only when the step is new or its owner changes. If a staff member who owns a step in a template loses Manage relationships, the template keeps the step as it is, and the step goes to whoever starts the plan.
- **Due dates.** A step's due date is the event day plus its days from the event (-14 is two weeks before). An Event with no date, or a step with no days, gets no due date; steps pick one up when the Event gets a date.
- **Moving a date.** When you change an Event's or Expo's day, every open step with a due date moves by the same number of days, so a due date you set yourself keeps its distance from the event. Finished steps never move, and neither do other tasks about the Event. Changing only the time of day, or removing the date, changes nothing.
- **Steps that tick themselves.** A step can be set to tick itself when *Registration opens* (an Event that is Published with sign-up or booking on, or an Expo that is Published and whose early window, if it has one, has started), *Exhibitors are confirmed* (Expos only: at least one confirmed table registration and none waiting) or *Reviewers are confirmed* (the Review Event has at least one approved Reviewer and none waiting). The site ticks the step when it checks the Event or Expo, which happens when you save it, when a registration or a Reviewer changes, and once a day; the task then says “Ticked by the site”. A step never unticks itself. You can reopen it, and it ticks again only the next time the site checks.
- **Apply to upcoming Events.** After you change a template, **Apply to upcoming Events** on its tab updates the plans made from it, on upcoming Events and Expos only (not Cancelled, not past, and not in the Trash). It overwrites each open step with the template's step: title, notes, checklist, links, check, days and due date, and the owner when the template step names one. Anything you changed by hand on an open step is lost, which is why it asks first and says how many Events and Expos it will touch. Steps you have finished stay exactly as they are. A template step the plan doesn't have yet is added, but a step deleted from one plan stays deleted when you Apply (start the plan again to get every step back). A step you removed from the template stays in the plans that have it. Nothing is deleted, and a second Apply with no change to the template changes nothing. Each Apply is in the activity log (*Plan template applied*).
- **Deleting a template.** **Delete template** asks first and is logged (*Plan template deleted*). Plans already made from it keep all their steps, whose plan line then names “a deleted template”; Apply can't reach them.
- **Moving templates in a file.** The CSV kind *Plan template steps* brings steps in from another system, one step to a row (see *Importing and exporting relationships* below).

### Importing and exporting relationships

The **Import and export** tab of the Relationships page moves Organizations, Contacts, touchpoints, staff tasks and plan template steps in and out as spreadsheet (CSV) files. It is staff only, like the rest of the page. Open it with the fourth tab, between My tasks and Plan templates, or with `admin.php?page=cic-relationships&tab=io`. A CSV export is not Export Personal Data: that gives one person their own data, and this is staff's own record of Organizations, Contacts, touchpoints, staff tasks and plan templates.

- **Exporting as CSV.** Press **Export Organizations**, **Export Contacts**, **Export touchpoints**, **Export staff tasks** or **Export plan template steps**. You get a file such as `organizations-2026-12-07.csv` (or `staff-tasks-2026-12-07.csv`, `plan-template-steps-2026-12-07.csv`) with every record of that kind, one per row. Staff tasks include everyone's, open and done. Plan template steps come one step to a row, templates by name and each template's steps in order. Contacts include every Contact the Relationships page lists, in any status except the Trash. Records in the Trash are left out. Each export is in the activity log (*Relationships exported*).
- **Template.** **Download the template**, under *Columns*, gives a file with only the column names for the kind you chose, so you can fill it in. An export has the same columns, so you can edit one and import it back: its `id` column tells the site which record each row is.
- **Importing.** Choose what the file holds, choose the file, then press **Preview**. Nothing is saved yet. The preview counts the rows that would be added, updated or skipped, and lists each row with what would change. A row with a problem says why, and nothing is written for it. If the preview looks right, press **Import**. If something changed on the site since the preview, the site says so and shows a new preview instead. The result is the same table, and the import is in the activity log (*Relationships imported*) with the file's name.
- **Files from Excel.** Save as *CSV UTF-8*. A file saved as plain *CSV* (Windows-1252) is read too, and a note says so: check accented letters in the preview. Commas, semicolons and tabs between columns all work. Dates can be 2026-12-07 or 12/7/2026. Column names ignore capitals, spaces and hyphens, and columns the site doesn't know are ignored with a note. In an export, a cell that starts with `=`, `+`, `-` or `@` has a `'` in front, so a spreadsheet doesn't run it as a formula, and an import takes the `'` off again.
- **Fill or Overwrite.** An import only fills fields that are empty on the site: a different value is left alone and the row lists it as kept. Select **Overwrite existing values** to replace the site's values with the file's. Either way, an empty cell never changes anything, and a column left out of the file is the same as empty cells, so a file with only `name` and `website` changes only websites. Overwrite replaces a whole list with the file's: a Contact's tags or past Organizations, or an Organization's domains. No record is ever deleted, and no tag is removed from the site.
- **Which record a row is.** A row with an `id` is that record. Otherwise an Organization matches by an email domain, then by its exact name; a Contact by email, or by name when the Contact has no email. Names ignore capitals and extra spaces. A row that matches two records, a domain on one Organization and a name on another, or a record in the Trash is a problem. On a row about a record, a name the record already has (its Organization, a past Organization, or a touchpoint's Organization or Contact) stays that record's, even when another record has the same name, so an export imports back unchanged. A Touchpoints file names a Contact by email, or by name only when the Contact has no email. An import never changes or restores anything in the Trash. The `name` column must be in every file, but an empty name cell only matters on a row that adds a record.
- **New records.** A row that matches nothing adds a record. A new Organization is a Prospect unless its row says Engaged or Dormant, and is never Listed or In the Strip. Partnership level, Listed, In the Strip, the summary and the logo aren't columns: change them on the Organization's own screen.
- **Contacts.** A Contact connected to an account keeps the fields the account owns; the row lists the differing values as kept. An alum row needs a class year (`alumni` yes with an empty class year is fine when the Contact already has one). When a row changes a Contact's Organization, the preview shows the past Organizations the save will produce, and the import writes that list.
- **Touchpoints are only added.** A row with the same date, kind, Organization, Contact and summary as an existing touchpoint is skipped, so importing a file twice doesn't repeat it. A touchpoint is about exactly the Organization and Contact its row names; the Contact's current Organization isn't filled in. To change a touchpoint's wording, log a new one.
- **Staff tasks.** A row with an `id` is that task. Otherwise a row with the same title, due date, Event, Organization and Contact as an existing task is that task (the first one, when several tasks share all five: use `id` when titles repeat), so importing a file twice adds nothing; those five then can't change, because they're how the row found the task (change them through the `id`). On a task it finds, `assigned_to`, `status`, `repeat` and `notes` fill or overwrite as above. A task always has an owner and a status, so moving a task to another staff member, or marking it done or open, from a file needs **Overwrite existing values**. A repeat is judged against the row's due date, or the task's own when the cell is empty. `assigned_to` is the email of a staff member with Manage relationships; empty means you, for a new task. A task stays with someone who has lost the permission until a row names another staff member. `repeat` is `every week`, `every 2 weeks`, `every month`, `every 3 months from completion` and so on, or `none` to stop a repeat; an empty cell leaves it as it is. An Event is named by its exact title; Events aren't imported, so add one on its own screen first. A new row marked done is recorded as done today. An import never makes the next task of a repeating one, even for a row marked done; finishing a task on the Relationships page makes the next one as usual.
- **Plan template steps.** Each row is one step of a Plan template, which is how templates move from another system. A row with an `id` (the template's number, a hyphen and the step's key, as exported) is that step, and its `template` cell, if filled, must be that step's template: a step can't move to another template. Otherwise the `template` cell finds the template by its exact name (capitals and extra spaces ignored), and the `title` finds the first step of it with that title that no earlier row of the file is about, so a template with two steps of the same title imports back unchanged. A row that matches no step adds one at the end of its template, in file order; a name no template has makes a new template, with the rows that name it as its steps. On a step it finds, the other cells fill or overwrite as above, but a row found by its title can't change the title (change it through the `id`). `days_from_event` is a whole number of days (-14 is two weeks before the event); `assigned_to` is the email of a staff member with Manage relationships; `ticks_when` is Registration opens, Exhibitors are confirmed or Reviewers are confirmed. With Overwrite, a `checklist` or `links` cell replaces the step's whole list. Importing steps changes the template only: plans already started from it change when you use **Apply to upcoming Events**. An import never removes a step or a template.
- **Limits.** Up to 2,000 rows and 3 MB a file; split a bigger file, including an export of more than 2,000 records before you import it back. An Organization name that contains a semicolon, or a tag that contains a semicolon or a comma, doesn't survive an export and import: the row shows as a change. A name two Organizations share (or two Contacts with no email) can't link a record to one of them: a new Contact, a new touchpoint or a changed Organization needs a name only one record has, so rename one of them first. Excel drops leading zeros from ZIP codes before the site sees them: format the column as text first. A checklist item or a link label that contains a semicolon doesn't survive an export and import either. A file with only the column names imports as an empty file.

#### The columns

Every file has the columns of its kind, in this order. The `id` is empty for a new record.

##### Organizations

| Column | What it holds | Allowed values |
|---|---|---|
| `id` | The record's number on this site. Leave it empty for a new record. | A number from an export, or empty. |
| `name` (required) | The Organization's name. | Text. Required. |
| `type` | Employer or community organization. Used only when the import adds the Organization. | employer or community. Empty means employer. |
| `relationship` | Where things stand. | Prospect, Engaged or Dormant. Partner comes from a Partnership level and can't be set here. Empty means Prospect for a new Organization. |
| `website` | The Organization's website. | A web address, such as https://example.com. |
| `location` | City and state, or where it is. | Text, up to 100 characters. |
| `domains` | Email domains its people use. Used to match the Organization. | Domains separated by semicolons, such as acme.com; acme.co.uk. |

##### Contacts

| Column | What it holds | Allowed values |
|---|---|---|
| `id` | The record's number on this site. Leave it empty for a new record. | A number from an export, or empty. |
| `name` (required) | The person's full name. | Text. Required. |
| `email` | Their email. Used to match the Contact. | One email address. |
| `phone` | Their phone number. | Text, up to 40 characters. |
| `linkedin` | Their LinkedIn profile. | A linkedin.com address. |
| `title` | Their job title. | Text, up to 120 characters. |
| `organization` | Where they work now. | An Organization's exact name on this site, or empty. |
| `past_organizations` | Where they worked before. | Exact Organization names separated by semicolons. |
| `tags` | Roles and groups, such as Advisory committee. | Tags separated by semicolons. |
| `alumni` | Whether the person is an alum. An alum needs a class year. | yes or no. Empty means no. |
| `class_year` | The year they graduated. | A four-digit year from 1950 to this year. |
| `degree` | The program they graduated from. | gd, id or other (or Graphic Design, Industrial Design, Other). |
| `street` | Their mailing address: street. | Text, up to 120 characters. |
| `city` | Their mailing address: city. | Text, up to 120 characters. |
| `region` | Their mailing address: state or region. | Text, up to 120 characters. |
| `postcode` | Their mailing address: ZIP or postal code. | Text, up to 120 characters. |
| `country` | Their mailing address: country. | Text, up to 120 characters. |

##### Touchpoints

| Column | What it holds | Allowed values |
|---|---|---|
| `id` | The record's number on this site. Leave it empty for a new record. | A number from an export, or empty. |
| `date` (required) | The day it happened. | A date such as 2026-12-07 (or 12/7/2026), no later than today. |
| `kind` (required) | What kind of touchpoint it was. | Email, Call, Meeting, Studio visit, Campus visit, Portfolio review, Career fair, Guest critique, Guest lecture, Mentoring, Sponsored project, Community project, Event, Gift or donation, Thank-you, Other (or their keys, such as studio_visit). |
| `summary` (required) | What happened, in a line or two. | Text, up to 2,000 characters. Required. |
| `organization` | The Organization it was with. | An Organization's exact name on this site. Give this, a contact or both. |
| `contact` | The Contact it was with. | The Contact's email, or their exact name if they have no email. |

##### Staff tasks

| Column | What it holds | Allowed values |
|---|---|---|
| `id` | The record's number on this site. Leave it empty for a new record. | A number from an export, or empty. |
| `title` (required) | What needs doing. | Text, up to 200 characters. Required. |
| `due` | The day it's due. | A date such as 2026-12-07 (or 12/7/2026), or empty for no due date. |
| `assigned_to` | The staff member who does it. | The email of a staff account with Manage relationships. Empty means you, for a new task. |
| `status` | Whether it's done. | open or done. Empty means open for a new task. |
| `repeat` | How often it comes back after it's done. | every 2 weeks, every month, every 3 months from completion, or none. A repeat needs a due date. |
| `notes` | Details for whoever does it. | Text, up to 5,000 characters. |
| `event` | The Event it's for. | An Event's exact title on this site, or empty. |
| `organization` | The Organization it's about. | An Organization's exact name on this site, or empty. |
| `contact` | The Contact it's about. | The Contact's email, or their exact name if they have no email. |

##### Plan template steps

| Column | What it holds | Allowed values |
|---|---|---|
| `id` | The step's ID, as exported ({template ID}-{step key}). Leave empty for a new step. | An ID from an export, such as 412-k3m9q2xa, or empty. |
| `template` (required) | The template's exact name. A new name makes a new template. | Text, up to 120 characters. Required. |
| `title` | The step. | Text, up to 200 characters. Required on a new step. |
| `days_from_event` | Whole days from the event: -14 is two weeks before, 0 the day itself. | A whole number from -730 to 730. Empty for no due date. |
| `assigned_to` | The staff member who does it. | A staff member's email. Empty for whoever starts the plan. |
| `notes` | Details for whoever does it. | Text, up to 5,000 characters. |
| `checklist` | Things to tick off along the way. | Items separated by semicolons. |
| `links` | Web pages that help with the step. | Web addresses separated by semicolons, each optionally followed by a space and a label. |
| `ticks_when` | What ticks the step by itself. | Registration opens, Exhibitors are confirmed or Reviewers are confirmed (or their keys, such as reg_open). Empty means "Staff tick it": staff mark the step done. |

## Pathways, Role Titles and Industries

Under **Site Content** there are three lists that fill the Pathways page:

- **Pathways:** the kinds of work, such as "Brand & identity". Each has a name, the majors it belongs to (the Major box: Graphic Design, Industrial Design or both) and an Order, which sets where it comes on the page.
- **Role Titles:** the job titles. Each one picks its Pathway from a list, once for Industrial Design and once for Graphic Design. Leave a list on "—" if the Role Title isn't listed for that major. Its Major is set for you from the two lists.
- **Industries:** unchanged.

Renaming a Pathway renames it everywhere. A Pathway that still has Role Titles can't be moved to the trash: open each of its Role Titles and pick another Pathway first. A Pathway set to draft, and its Role Titles under it, leave the Pathways page until it is published again.

**Upgrading to 1.53.0.** Until now each Role Title had its area typed in as text. Updating turns each different area into a Pathway by itself, the first time anyone opens the site, and the Pathways page looks the same afterwards. Two areas that differed only in capitals or spacing become one Pathway. If two names are nearly the same (a typo, say), a notice on Site Content lists them: if they are meant to be one, move the Role Titles to one of them and delete the other, then press Dismiss.

### Pathway and Industry pages

Every Pathway and every Industry can have a page of its own, so students get a real picture of the option. Each starts with no page: until you turn one on, it is only a name (and, for students, a tick box) on the Pathways page. You can turn on a few and add the rest over time.

**What you write** (Site Content, then Pathways or Industries, then the entry)

- **A Pathway:** a Summary (one or two sentences; it also shows in search results), What the work is, Skills (one per line), and a photo (Featured image).
- **An Industry:** the One-line description, a Longer description, and a photo.
- Type plain text. A blank line starts a new paragraph. Formatting typed in (bold, links, HTML) is not kept.

**What the page adds by itself**

- **A Pathway's page:** its Role Titles, with their level where one is set, and the Industries those Role Titles work in.
- **An Industry's page:** the Pathways that lead into it, and the Organizations in it.
- A part with nothing in it is left out, heading and all, so a page never shows an empty section.

**The Industries on a Pathway page, and the Pathways on an Industry page, come from each Role Title's "Related industries".** That box starts empty on every Role Title, so those two parts do not appear until you fill it in. Open a Role Title, pick the Industries it works in, and save.

**Which organizations appear on an Industry page:** Organizations that are Listed, aren't a Prospect and have that Industry chosen (Accounts, Organizations, then the organization; its Members can choose Industries too). A Prospect is skipped, even when Listed. Each name links to the Employers or Community page.

**Showing a page**

- Tick **Show its page** and save. The page is public at once, the name becomes a link to it on the Pathways page, in students' "My interests" and in the directory, and the page joins the sitemap.
- Before that, **Preview the page** (under the title, and under the name on the list) shows it to you alone, with a bar that says only staff can see it. Anyone else who has the address gets "Page not found".
- Untick it and the page, and every link to it, goes again. What you wrote is kept.

**The page address**

- It is under the Pathways page: `/pathways/brand-identity/` for a Pathway, `/pathways/industries/consumer-electronics/` for an Industry.
- It is made from the name the first time the page is shown. Renaming the Pathway or Industry later does not change it.
- You can change the last part in **Page address**. The old address then sends people to the new one, for good.
- Two entries never get the same address (a number is added), and a real page you make at the same address wins over a Pathway or Industry.

**I'm interested**

A signed-in student sees an "I'm interested" tick at the top of each page. It is the same list as their ticks on the Pathways page.

### Career Interests

Students can tick the Pathways and Industries they want to work in. It is optional, and a student can tick as many or as few as they like.

**Where students tick**

- **After setting up their account**, a new student sees one optional screen, with Save and Skip. It is shown once.
- **On the Pathways page**, a signed-in student has a tick box beside each Pathway and each Industry, with their own major's program first. Each tick is saved as it is made. Someone signed out sees "Sign in to save your interests" (once accounts are live: while they are in preview, nothing on the public pages invites a sign-in); faculty, partners, alumni and staff see the page as it always was.
- **In their account**, under Profile, "My interests" lists what they ticked, with a Remove on each and a link to the Pathways page to add more.

**Where you see them**

- **A student's account** (Accounts, then the student): a Career Interests row lists their Pathways and Industries and says whether they share them. Nothing there changes them: only the student can.
- **Reports › Career Interests**: how many students ticked each Pathway and Industry, by major and class, with a CSV. It counts every approved student, shared or not, and names nobody. It also shows how many students ticked nothing, so a low number isn't read as low interest. Students still waiting for approval are left out. The report is today's picture, so the dates at the top don't apply.
- **Reports › Profiles and sharing** has a new column, Sharing interests.

**Who else sees them**

Faculty, partners and alumni see a student's Career Interests only if the student ticks a fifth item, **My career interests**, under "Share your profile". It starts off for everyone, including students who already share other things. When it is on, the student's card in the directory shows "Pathways:" and "Industries:", and the directory's Pathway and Industry filters find them. The filters never find a student who hasn't shared their interests, for staff either: use the report or the student's account for that.

**Changing the lists**

- **Renaming** a Pathway or Industry keeps every student's tick.
- **Moving one to the trash** hides it from students' lists; restoring it brings the ticks back. If students ticked it, you are asked first, with the number.
- **Deleting one permanently** removes it from every student's list. Nobody is emailed.

**When students become alumni**

At the June conversion a student's Career Interests are kept as they were, for staff only: on their account and, by class, in the report. The alumnus or alumna can't change them, and they aren't shown in the directory or on a Public Alumni Profile.

**Add this to the Privacy Notice by hand**

The plugin never changes a Privacy Notice you have edited, so on this site add these yourself (Pages › Privacy Notice):

1. Under **Who can see it**, after the line about student profiles, add: "**Career interests** a student ticks (the Pathways and Industries they want to work in) are seen by Industry Relations staff, and by faculty, partners and alumni only if the student chooses to share them."
2. Under **What we collect**, add to the Students row: "the Pathways and Industries you tick as career interests".

Don't press "Ask everyone to agree again" for this: ticking is optional, and nothing about what people already agreed to has changed.

## Portfolio reviews

A Portfolio review is a short one-to-one session where a Reviewer (faculty, a partner or an alumnus) gives a student feedback on their portfolio. Each date is a Review Event: the Reviewers, Slots and Review Sessions of one Portfolio Reviews Event (or of the Expo). Staff run them from **Careers & Industry › Events › Portfolio reviews**.

- **Where Review Events come from (1.50.0).** A Review Event belongs to a Portfolio Reviews Event with booking on. **Add a Review Event** on the Portfolio reviews screen opens a new Event with its Event Type set to Portfolio Reviews and **Students book Review Sessions (booking)** ticked (you can also tick it on any Portfolio Reviews Event). Booking replaces the plain sign-up. A Draft has no Review Event yet (the Details box says *Publish the Event to set up its Reviewers and Slots.*); publishing makes it, and from then on the Details box links to its **Reviewers, Slots and settings**. The other Review Event is the Expo's (see [The Expo's portfolio review](#the-expos-portfolio-review-1430)), made on the Expo's screen.
- **Its page and the lists.** An Event's Review Event has no page of its own: its booking area (*Book your review*, *Volunteer to review*) is on the Event's page, below the Event's facts, and Reviewers' links, students' links and survey links all open there. The Portfolio Reviews page and Fairs & Events list it once, as its Event, linking to the Event's page. The Expo's Review Event has its own page under Portfolio Reviews, at `<title>-<YYYY-MM-DD>` (an older address of the form `<YYYY-MM-DD>-<title>` is not found); it is the only one the Portfolio Reviews page's own dates show. A published child page of Portfolio Reviews with the same address takes precedence over it, so give such a page a different address.
- **The Event decides its words and time.** Its title, place, description, date and times are the Event's: change them in the Event's Details box, and the Review Event follows with the same ID, so every Reviewer, Slot and booking stays on it. While people are booked or reviewing, the Details box says *N people are booked or reviewing and will be sent updated invites if the time or place changes.* A new date or time moves every Slot and booked review to the same time of day (Reviewers' times move with them), and each booked student and their Reviewer gets an updated invite; staff are not emailed about it. A new place sends each student with an in-person review still to come, and their Reviewer, an updated invite showing the new place (*Where your review happens has changed*); a Zoom review's invite shows the Zoom link, so it is not sent again. A new time and place in one save send one invite each, saying both. Re-typing the same place with different spacing is not a change, and a new title or description emails nobody. The Event's address changes with its title or date, and the old address still arrives, with the person's own link intact, so links in emails already sent keep working. In the rare case that someone was booking at the very moment you saved, the time and place are not changed (the rest is saved), nobody is emailed, and the Details box says *The time was not changed: its Review Event is busy right now. Save again in a moment.* (or *The place was not changed: …*, or *The time and place were not changed: …*). An Event that has passed can't be given a date still to come once its Review Event has had Reviewers or Review Sessions (they were for the day that has gone by): the save is refused with *This Event has passed and has Reviewers or Review Sessions. Make a new Event for the new date.* The Review Event's screen has no date, time, place or cancel controls; it says *Its date, time and place are the Event's. Change or cancel them there.* with **Edit the Event**. Its booking settings (below) stay on that screen.
- **What can't change while people are on it.** Once the Review Event has any Reviewer or Review Session, or anyone on its waitlist, booking can't be turned off and the Event Type can't change (*This Event has Reviewers, Review Sessions or people on its waitlist, so booking stays on and it stays a Portfolio Reviews Event. Cancel the Event instead.*): cancelling tells them. Once it has any Reviewer or Review Session, the Event can't switch between all-day and set times (*This Event has Reviewers or Review Sessions, so it cannot change between all-day and set times. Cancel it and make a new Event instead.*). With nobody on it, turning booking off removes the Review Event quietly, and it leaves the Portfolio reviews list. Booking can't be turned on while people are signed up: *People are signed up, so booking cannot be turned on. Cancel the Event instead, or leave it as it is.*
- **It stays Published, and cancelling tells everyone.** While people are booked, reviewing or on the waitlist, switching the Event to Draft or moving it to the Trash is refused with *N people are booked, reviewing or on the waitlist for this Event. Cancel it instead, so they are told.* **Cancel** says *Cancelling emails N people who are booked, reviewing or on the waitlist.*; it cancels every booked review and emails each student and Reviewer once with the portfolio-review cancellation (never the sign-ups' *Cancelled:* email). The Event's page stays up and says *Cancelled*, with no booking area; nobody can book, join the waitlist or volunteer; it leaves both lists. A Reviewer's or student's personal link to it says *This portfolio review isn’t available.* (A Draft or trashed Event's page is not found to anyone, a personal link included.) **Restore** works as for any Event: only when nobody was emailed. A Review Event is open to the public only while its Event is Published and not Cancelled.
- **Deleting for good.** Delete Permanently of a trashed Event with a Review Event opens the confirmation, which names its Reviewers and Review Sessions; confirming deletes them with the Review Event, its waitlist and survey answers.
- **What people see.** A Review Event's booking area is laid out for whoever is looking. A signed-in student sees booking first: what they want feedback on, the matching Reviewers best match first, a time, and what to share; once booked, their booking replaces it. Faculty, partners, alumni and staff see the volunteer and Availability side (their sign-up, the times they offer, withdraw; and, when the Event is in a Series, **Save and copy to the other dates**, which signs them up for the Series' other dates that are Published, not Cancelled, still to come and have booking, offering the same times of day wherever those dates have a Slot at that time; a date with no Slot at that time is skipped, and an Event taken out of the Series or Cancelled is left alone), with no booking. Someone signed out sees two ways in side by side: *Students: sign in with NetID to book* and *Faculty, partners & alumni: volunteer to review*. An account still waiting for approval is told so. On the Portfolio Reviews page, a Review Event's button goes to its page (an Event's page, for an Event's Review Event) and reads *Book a review* (students), *Volunteer to review* (faculty, partners, alumni) or *Details* (signed out); Review Events never use the plain event sign-up.
- **Settings for one event.** Open it from the list. You can set the Event Format (in person, virtual or hybrid; by default it follows the location), Slot length (20 minutes), the gap between Slots (none), reviews per student (1), when booking opens (7 days before) and when booking and Reviewer sign-up close (24 hours before). The Slot length and the gap can’t be changed once a review is booked (it would move people's times), so set them before booking opens. Reviewer sign-up opens as soon as the event appears and its opening can't be adjusted; only when it closes can.
- **Approving Reviewers.** Anyone can offer to review from the event's page. A person with an approved faculty, partner or alumni account is in at once; anyone else waits on the event's screen until you **Approve** or **Decline** them (a Reviewer with an account can also be held for approval with *Staff approve every Reviewer*). They are emailed either way. Approved Reviewers choose the times they can meet, and set where they'll be: in the room (give them a table) or on Zoom (they get a Reviewer Room number).
- **Zoom.** Virtual and hybrid events share one **Event Zoom Link** that you enter on the event's screen; there's no Zoom integration. Host that one meeting, and name its breakout rooms after the Reviewer Rooms (for example "Reviewer Room 3 (Rae Viewer)"), so a student can find their Reviewer. Changing the link emails everyone who has a Zoom review, with an updated invite. Students and Reviewers see the link only in their own account and emails, never on a public page.
- **The grid.** The *Reviewers × Slots* grid shows who is booked at each time. From it you can **move** a session to any open time, **cancel** it (the student is emailed), add a **walk-in** to an open time, and **check in** the student when they arrive. **Print run-of-show** gives a page sorted by time and room, and **Download CSV** gives the same rows for a spreadsheet.
- **Cancelling.** An Event's Review Event is cancelled by cancelling the Event (above). The Expo's is cancelled with the Expo.
- **Session Survey.** An hour after a Slot ends, the student and the Reviewer each get an email with their own link to a short survey (a reminder goes a day later to whoever hasn't answered, once). Staff check-in isn't needed, and a cancelled session isn't surveyed. Edit the questions in Settings › **Session Survey**: reword, reorder, add or delete them. The two attendance questions and the Review Notes question can be reworded and moved but not deleted, and attendance is always required. An answer keeps the wording it was given with, even if you reword the question later.
- **What staff see.** The event's screen shows each answer and a count of **Student No-shows** (the Reviewer said the student didn't attend) and **Reviewer No-shows** (the student said the Reviewer didn't). A person's count is also on their Accounts screen. A No-show never cancels or blocks anything on its own; what to do about it is yours to decide. **Review Notes** are written by the Reviewer for the student: the student is emailed and reads them in their account (Portfolio reviews tab); staff never see them, in the screens or the CSV.
- **Wording and areas.** The emails are in Settings › Email (group *Portfolio reviews*). The Expertise Areas that students and Reviewers pick from are in Settings › Expertise Areas.

## Illinois Design Expo

The Illinois Design Expo is the yearly show where Organizations take a table and meet students. Each year is an Expo with its own sponsorship packages and registrations. Staff run it from **Careers & Industry › Events › Illinois Design Expo**. Registration is per Organization: any member of the organization can register it, edit the registration or withdraw it until the Expo ends, and an organization has one registration per Expo. One that was withdrawn can be registered again while registration is open; a declined one is yours to reopen. Once a registration is Confirmed, its package can only be changed by staff (the partner is asked to contact you). After the Expo ends, partners can't change or withdraw anything, and the page no longer lists the Exhibitors.

- **Make an Expo.** **New Expo** takes a title, the start and end, the venue and address, and the intro. Table registration closes 21 days before the start, at the end of that day, Chicago time; the **Table registration closes** date is left empty to use that default, and follows the Expo's date if you move it (type a date to choose another day). The box **Copy Sponsorship Packages from** the latest Expo is ticked; untick it to start empty. A start in the past is refused, and so is a deadline on or after the Expo's day.
- **Where an Expo is.** The list shows each Expo with its counts. An Expo that has ended is read-only, except payment, table labels and the logo link; if it was marked past early, **Set back to published** reopens it.
- **Packages.** Each Sponsorship Package has a name, a price in whole dollars, the tables it includes, its **Benefits** (one on each line) and a **Limit** (leave it empty for no limit). Untick **Active** to stop offering a package; one with registrations can't be deleted. The Expo's screen shows how many are sold. A package is **sold out** when its pending, confirmed and withdrawal-requested registrations reach the limit: it stays on the page but can't be chosen, and a declined or withdrawn registration gives the place back. **Reopen** is refused if the package has sold out in the meantime.
- **Registrations.** A registration starts Pending. **Confirm** it, or **Decline** it with a note the partner receives. A partner who withdraws a Confirmed registration asks first: you choose **Approve withdrawal** or **Refuse withdrawal**. **Reopen** brings a declined or withdrawn one back to Pending. Partners and staff are emailed at each step (a free package's emails don't mention an invoice) (Settings › Email, group *Illinois Design Expo*); the staff alert for a new registration goes to the address set on the *Illinois Design Expo* line of Settings › Email.
- **Payment and tables.** Payment (**Not invoiced**, **Invoiced**, **Paid**) can be set once a registration is Confirmed; the partner's members are emailed, and the site takes no money. Give each Confirmed registration a **table label** (up to 20 characters, for example *B-12*).
- **Logos.** A partner uploads PNG, JPEG or WebP (up to 2 MB) with the registration. There is no step to link a logo: the Expo shows the organization's own logo. A confirmed registration adds *Illinois Design Expo* to the organization's Ways engaged once the Expo has started.
- **Download CSV** gives every registration, its Representatives, package, payment and table, safe to open in a spreadsheet. A card on the Careers & Industry dashboard counts the current Expo's registrations.
- **The Expo page lists no Events.** The Expo is run from this screen, not as an Event.

### Expo Attendees (1.43.0)

An **Expo Attendee** is an approved student, faculty member or alum who signed up to come to the current Expo (staff can't sign up). They sign up with the **Expo sign-up** feature or by booking a portfolio review (below), and cancel the same way.

- **The deadline.** Sign-up closes at **Attendee sign-up closes** on the Expo's screen: empty means 11:59 pm the day before the Expo, and it follows the Expo's date if you move it. It can only be set before the Expo starts. Booking a review still signs the student up.
- **Add an Expo Attendee.** In the Expo's **Expo Attendees** section, enter the person's account email. It works after the deadline too, and they are emailed as if they had signed up. The section lists everyone by group, and **Download CSV** gives the list.
- **Emails** (Settings › Email, group *Illinois Design Expo*): a confirmation with a calendar invite (.ics), a cancellation (which says if a portfolio review stays booked), a note when you move the Expo's date, and a staff alert when someone cancels their sign-up but keeps a review.
- **Attending students.** The **Attending students** feature shows the students who are Expo Attendees and share their profile through the directory. It is shown only to Exhibitors (approved members of an organization whose Table Registration is Confirmed; not while a withdrawal waits), to attending faculty and alumni, and to staff, and only to those who have the directory permission and agreed to the student terms. It stays up until 30 days after the Expo, then the list closes. Students never see it.
- **Representatives.** When a registration is Confirmed, or a Representative is added to a Confirmed one, each Representative is emailed once a link to their table (`?rep=&t=`). The **Representative's table** feature draws that page; it needs the link and shows nothing to anyone else.

### The Expo's portfolio review (1.43.0)

The Expo has its own Review Event, "Portfolio reviews at" the Expo's title, at the Expo's venue and hours. On the Expo's screen, **Create the Expo's portfolio review** makes it; once it exists, the screen links to it on Portfolio reviews. A draft Expo asks you to publish it first.

- **Its page** is under Portfolio Reviews at `<title>-<YYYY-MM-DD>` (1.50.0). Updating to 1.50.0 gives an existing one that address once; the older `<YYYY-MM-DD>-<title>` address is not found, so use the new one in anything you send.
- **Moving the Expo** moves the Review Event with it, as a Session Change (booked people get an updated invite). If a session is busy, you are told and move it from **Portfolio reviews** with **Shift**. (Shift is only for the Expo's Review Event: an Event's moves with its Event.) **Cancelling the Expo** cancels the Review Event and its sessions.
- A student who books a review is signed up for the Expo. A student who cancels their sign-up has their Review Session cancelled too, unless it is too late or busy: then the student and staff are told the review stays.

### Showing the Expo on the site

Phase 2 gives the Expo three pages under the Illinois Design Expo page: **Exhibitors**, **For partners** and **For students**. They are created when the site is upgraded, never over a page of that name, and are block pages from the start, so Convert pages doesn't offer them. Each starts with a heading and the **Expo menu**. The menu is a row of links drawn by the **Expo menu** feature from **Appearance › Menus › Illinois Design Expo menu**; it was filled once with a menu called "Expo", and you can change it like any menu.

To give the Expo page the new landing layout, use Appearance › **Convert pages** on it. It keeps the wording already there and any date or status feature you placed, and puts the parts in order: photo hero with the date and the visitor's status, the Representative's table, the Expo menu, how the day runs, Exhibitors, a part for students, sign-up, a part for partners (each part shown with **Show to**), attending students, the recap, questions and "Stay posted".

Features, in the block inserter's **Careers & Industry** group:

- **Expo date and countdown** shows the date, the venue and the days to go.
- **Expo status** says where the visitor stands (sign in, sign up, register, confirmed) with at most two buttons; staff get a link to the Expo's screen.
- **Sponsorship packages** lists each package with its price, tables and what's left. Signed out, a Register button asks people to sign in.
- **Table registration** is the form for a partner: register, edit, withdraw, upload the logo. Students, faculty and alumni who aren't employers see nothing here, and a partner whose account is still waiting for approval is told so.
- **Exhibitors** lists the Confirmed organizations with their logos. Table labels show only to Confirmed Exhibitors and staff.
- **Expo sign-up** is the Expo Attendee's sign-up and cancel button.
- **Attending students**, **Expo menu** and **Representative's table** are described above.
- **Program**, **My Expo**, **Program Pitch** and **Panel invitations** are described below.

The spring fair countdown on other pages is unrelated: that is the FAA Spring Career & Internship Fair, not the Expo.

### The Expo Schedule (1.44.0)

The day's timetable. It is on the Expo's screen (**Careers & Industry › Events › Illinois Design Expo**, then the Expo), in the **Expo Schedule** section. It is a list of **Schedule Entries**, all on the Expo's date, in Chicago time.

- **Spaces.** The rooms and halls in use: a name, an optional **Capacity** and an **Order**. Add one with **Add Space**. A Space that an entry or a table uses can't be deleted.
- **Schedule Entries.** Each has a title, start and end, a Space, who it's **For** and a **Fixed** tick. An entry that ends before it starts, or is off the Expo's date, is refused. A Program Item gets its own entry when it's published, titled by the item; give it a time and a Space here. The career fair's entry and the portfolio review's entry can't be deleted, only edited.
- **Fixed Entries.** A Fixed Entry is on the My Expo of everyone it's for, and nobody can remove it. A new Expo starts with three for everyone taking part: **Check-in** (doors open to 30 minutes later), **Career fair** (doors open to close) and **Lunch** (12:00 to 13:00; left out if that is outside the hours). Untick **Fixed** on any of them to make it optional.
- **Who an entry is for.** *Everyone taking part*, *Exhibitors* (organizations with a pending or confirmed table, and their Representatives), *Presenters and Panelists*, *Reviewers* (approved Reviewers at the Expo's portfolio review) or *Staff*. Staff see every entry.
- **Clash warnings.** **Check the schedule** lists two entries in one Space at the same time, a person in two entries at once, and a Workshop that holds more people than its Space. They are warnings; nothing is blocked.
- **Moving the Expo.** When you save a new date, every entry moves to the same time of day on it, and everyone who has it is told (a Program Item's presenters, Panelists and the people who chose it get an email; calendar files follow). Changing only the hours leaves the entries where they are and warns you about any now outside them, so you can change them.
- **The portfolio review's entry.** The Expo's Review Event has its own entry, always for Reviewers and always fixed. Moving it moves the review, its Reviewers' times and its booked sessions (everyone booked gets an updated invite). You can't change who it is for.
- **Run of show.** The **Run of show** button opens a plain page to print: the Spaces across, the day down in 15-minute rows, with each entry's presenters. **Download schedule CSV** gives a row for each entry (start, end, Space, title, kind, audience, fixed and presenters), safe to open in a spreadsheet. "Run of show" always means this printout.
- **New Expo.** Ticked **Copy Spaces and the schedule** copies the Spaces, the career fair and the other entries staff added, at the same times on the new date. Program Items and the portfolio review aren't copied. Untick it to start with Check-in, Career fair and Lunch. An Expo that has ended can't change its schedule.

### The Program (1.44.0)

The Program is the Expo's Workshops, Talks and Panels. Staff run it from the **Program** section of the Expo's screen.

- **Program Items.** **Add a Program Item** takes a **Program Format** (Workshop, Talk or Panel), a title, a description, **Who it's for** (a few words, optional), a **Capacity** (Workshops only; empty is an open Workshop), an **Image** (choose one from the Media Library, optional) and a **Status**. The list shows each item's people, time and how many have chosen it.
- **Publishing.** Only a published item is on the site: its title, format, description, presenters and image, with no time and no Space for anyone who isn't taking part. Publishing gives it an entry in the Expo Schedule. A published item can't go back to draft: **Cancel this Program Item** instead.
- **Cancelling.** Its presenters, Panelists and everyone who chose it are emailed, its entry goes and its Workshop Places are released. A cancelled item can't be changed.
- **The format is fixed once it has people.** Remove its presenters or Panelists (and nobody may have chosen it) before you change a Program Item's format.
- **Presenters.** On a Workshop or Talk, enter an **Email** and a **Name** and choose **Add presenter**. An email that belongs to an account (a partner, alum or faculty member) is linked to it and takes the account's name. Someone without an account is named by you. Presenters are shown once the item is published.
- **Time or Space changes.** When a published item's time or Space changes, its presenters, its accepted Panelists and everyone who chose it get an email with the new time.
- **Alerts.** If erasing someone's personal data leaves a published Workshop or Talk with no presenters, or a published Panel with no accepted Panelists, staff get an email.

### Program Pitches (1.44.0)

Partners and alumni suggest Workshops and Talks with the **Program Pitch** feature (on the Program page). They are listed in the **Program Pitches** section of the Expo's screen.

- **Who can pitch.** Approved members of an organization with a Table Registration (pending is enough; declined or withdrawn is not) and approved alumni. A pitch from an alum who hasn't signed up for the Expo signs them up. Faculty and students can't pitch.
- **The form.** Workshop or Talk, a title, a description, who it's for, a length of 30, 45, 60 or 90 minutes, up to four co-presenters (name and email) and anything it needs.
- **The deadline.** **Pitches close** on the Expo's screen. Empty means 30 days before the Expo, at 11:59 pm Chicago time; it moves with the Expo's date unless you type a date. After it, and once the Expo has ended, nobody can send a pitch.
- **What you can do.** **Approve** makes a draft Program Item with the pitcher and the co-presenters as presenters: publish it and give it a time and a Space. **Ask for changes** (with a note) lets the pitcher edit and send it again. **Decline** (with a note) ends it. Each emails the pitcher. A staff email tells you when a new pitch arrives (Settings › Email, group *Illinois Design Expo*).
- **Withdrawn.** A pitcher can take their pitch back. It is then shown as Declined with **Withdrawn by the pitcher**, never with a staff note.

### Panels (1.44.0)

A Panel's people are Panelists, invited by staff.

- **Invite a Panelist.** Open the Panel in the Program section and choose someone under **Invite a Panelist**. The pool is the Representatives of confirmed Exhibitors, alumni Expo Attendees and faculty Expo Attendees, each listed once, and nobody already on the Panel.
- **The invitation.** They get an email with a link to accept and a link to decline; each link is signed and opens the My Expo page (it works without signing in, and stops working if you invite them again). Someone signed in also sees their open invitations on My Expo.
- **The reminder.** One reminder goes out 5 days after the invitation if there is no answer.
- **Moderator.** **Make moderator** on one Panelist; there is at most one, and **Not the moderator** takes it back.
- **Who is shown.** Only Panelists who accepted. Staff see everyone with their status and when the invitation was sent.
- **A decline** emails staff (*Panelist declined*) and takes the moderator's role away from that person. **Send again** on someone who hasn't answered, or has declined, sends a new invitation and voids the old links. **Remove** takes them off.

### Workshop Places and the waitlist (1.44.0)

A Workshop with a **Capacity** holds Workshop Places. Talks, Panels and Workshops with no capacity just go on someone's My Expo.

- When an Expo Attendee adds a full Workshop they join its waitlist, first come, first served, and are emailed their position. When a place frees up (someone removes it, cancels their sign-up or is erased) the first on the waitlist gets it and is emailed. Someone waiting who already has a Workshop Place at that time is skipped, so the place goes to the next person in line who can take it (someone new joins the back of the line first). The skipped person keeps their position and gets the next place they can take once that clash is gone (they remove the other place, or you move the Workshop to a new time).
- A person can't hold two Workshop Places that overlap in time. A person who would clash keeps their turn on the waitlist for when the clash goes. Talks and Panels may overlap, and My Expo notes it. My Expo also notes anything that overlaps the person's own portfolio review.
- **Raising the capacity** moves the waitlist up. **Making it open** (emptying Capacity) turns every place and waitlisted person into a plain choice. **Giving an open Workshop a capacity** turns the choices into places in the order they were made and the rest into the waitlist, each emailed.
- **Lowering the capacity below the places already held** takes nobody's place away: no one is promoted until the number held is under the new capacity.
- Cancelling an Expo sign-up takes the person's choices off My Expo and releases their places, and the waitlists move up. A daily job (below) catches any that couldn't be released at the time.

### My Expo (1.44.0)

**My Expo** is one person's day at the Expo, in time order. A Program Item with no time yet is listed last as "Time to be announced".

- **Who has one.** Only people taking part: Expo Attendees, members of an organization with a pending, confirmed or withdrawal-requested table, Representatives (through their link), presenters of a published item, accepted Panelists, approved Reviewers at the Expo's portfolio review, and staff. Only they see times and Spaces; everyone else is refused.
- **What's on it.** The Fixed Entries for them, every Workshop, Talk or Panel they added (with their place or waitlist position), what they present, their portfolio review session, a Reviewer's review entry, and an Exhibitor's table (the table label once the registration is confirmed). Staff see how many have chosen each item.
- **Adding and removing.** Expo Attendees add Program Items from the Program page (**Add to My Expo**, **Reserve a place** or **Join the waitlist**) and take them off with **Remove from My Expo** (on the Program page) or **Remove** (on My Expo); giving up a Workshop Place asks first. Fixed Entries and the review session can't be removed here.
- **Calendar download.** **Add to calendar** downloads one calendar file (.ics) with one event for each entry that has a time. Each event keeps its identity, and its sequence goes up when its time or Space changes, so importing it again updates the events.
- **A Representative's day.** A Representative opens their link from the table-confirmed email and sees a read-only day for the Exhibitors, with the table and a calendar download; no account is needed.

### The Program and My Expo pages (1.44.0)

Two block pages join the Expo's pages, created when the site is upgraded and never over a page of that name:

- **Program** (under Illinois Design Expo, at `program`): the **Program** feature lists the Workshops, Talks and Panels, with places left for Workshops; the **Program Pitch** form follows it.
- **My Expo** (at `my-expo`): the **My Expo** feature, then **Panel invitations** for anyone with one to answer.

**The Expo menu** (Appearance › Menus › Illinois Design Expo menu) gains **Program** and **My Expo** once, when the upgrade runs in the dashboard, unless the menu already has them (as a page or a custom link to the page). Remove them and they stay removed. **My Expo** in the menu shows only to people taking part. On a new site the menu starts with all six pages.

On the Expo page, use Appearance › **Convert pages** to rebuild the landing: **My Expo** sits after the status line (it draws nothing for people who aren't taking part), and **Table registration** is placed once, after the two partner groups. A card **My Expo** on the account's overview links to the page for people taking part, until the Expo ends.

**Show to: Presenters.** A Group's **Advanced › Show to** also offers **Presenters**: people presenting a published Program Item and accepted Panelists. Like the others it tailors the page and is not access control.

### The new emails (1.44.0)

In Settings › Email, group *Illinois Design Expo*:

- **Program Item moved**, **Program Item cancelled** (to its people and everyone who chose it);
- **Workshop Place reserved**, **On a Workshop's waitlist**, **Workshop Place opened up**;
- **Program Pitch received**, **approved**, **declined** and **staff ask for changes** (to the pitcher), and **New Program Pitch** (to staff);
- **Panelist invitation**, **Panelist invitation reminder (after 5 days)** and **Panelist declined** (to staff);
- staff alerts: **Panel has no Panelists**, **Program Item has no presenters** and **Workshop Places not released** (sent when the Expo was too busy to release someone's places).

The staff alerts go to the address set on the *Illinois Design Expo* line of Settings › Email › Who gets notified.

### The daily job (1.44.0)

Once a day (in the morning, Chicago time) the site sends the Panel reminders (invitations unanswered 5 days after they were sent, on a published Panel of an Expo that isn't over) and releases the Workshop Places of anyone no longer signed up for the current Expo. Nothing to run by hand; deactivating the plugin removes the job.

### Cancelling an Expo (1.45.0)

**Cancel this Expo** (at the bottom of the Expo's screen, with a confirmation) is the only way to cancel; "Cancelled" is no longer a choice in the status list.

- **It is final.** A cancelled Expo can't be reopened or changed (its screen becomes read-only); to run it again, make a new Expo. You can cancel a draft or a published Expo, and only before its day ends. Pressing the button twice changes nothing and sends nothing.
- **Who is emailed.** Each person taking part gets one *Expo cancelled* email: Expo Attendees (with a calendar cancellation), members of an organization with a pending, confirmed or withdrawal-requested table (told that you'll be in touch about any payment; the site refunds nothing), Representatives, presenters and accepted Panelists. Staff aren't emailed. A person in several roles gets one email.
- **The Review Event.** The Expo's portfolio review is cancelled with it, the usual way: its Reviewers and booked students hear from the review's own emails, and someone who is only a Reviewer gets no Expo email. If the review can't be cancelled yet (a session is busy), you're told and can finish it in Portfolio reviews.
- **A cancelled draft** never showed anywhere and emails nobody.
- **On the site.** Until its day ends, a cancelled Expo stays on the Expo pages with "This year's Expo is cancelled", and every form (register, sign-up, pitch, My Expo, Panel invitation) says it is closed, so visitors don't take last year's Expo for this year's. After that the pages go back to the latest Expo that took place. An unanswered Panel invitation link says it is no longer open.

### Check-in on the day (1.45.0)

A **Check-in** button on the Expo's screen (a published or past Expo) opens a screen made for a phone.

- **When it is open.** From midnight (Chicago) on the Expo's date until the Expo Survey is sent. Before that, and for a draft or cancelled Expo, the screen says so and nothing changes.
- **Expo Attendees.** A search box (type a name, email address or organization; it filters the rows as you type) and one large **Check in** button for each person, which shows the time once done and **Undo**. Each tap reloads the page, and the search stays.
- **Tables.** Each confirmed Table Registration has **Arrived**, with Undo. The Expo Survey goes to an Exhibitor's Representatives only if their table arrived, so mark them.
- **Walk-ins.** **Add and check in** takes the email address of an approved student, faculty or alum account: they're added as an Expo Attendee (the sign-up deadline doesn't apply), emailed as if they had signed up, and checked in. Someone already attending is just checked in.
- **Reviewers** are checked in in Portfolio reviews, as before; this screen doesn't touch them.

### The report (1.45.0)

The **Report** section of the Expo's screen shows from the Expo's start (live during the day) and stays afterwards:

- Expo Attendees signed up and checked in, for students, faculty and alumni;
- tables arrived, of those confirmed;
- for each published Program Item, how many chose it (Workshop Places, Talks and Panels; not the waitlist) and how many of them checked in;
- the organizations whose table didn't arrive;
- the Program Pitch counts (submitted, changes asked for, approved, declined, withdrawn).

**Download report CSV** has the columns *Section, Label, Count, Checked in*, safe to open in a spreadsheet.

### The Expo Survey (1.45.0)

- **Who gets it.** Expo Attendees who were checked in, and the Representatives of confirmed tables marked arrived (a table that didn't arrive counts as a no-show). A person who qualifies and also presents or sits on a Panel is asked the presenter questions too; someone who only presents, and didn't check in or represent a table, gets nothing. One person gets one survey, by email address, whatever their roles. A student who had a Review Session also gets the Session Survey, a separate email.
- **When.** At 9:00 (Chicago) the day after the Expo's date, from the hourly job. It goes out only in the seven days after that, so upgrading the site never surveys an old Expo. A cancelled Expo sends none. The status line on the Expo's screen says when it goes out, or that the week has passed. A reminder goes once, three days after, to people who haven't answered, and never after the survey has closed. The link takes answers for 30 days after it was sent, then says it has closed.
- **Questions.** The starting list (six questions) is at **Expo Survey questions** on the Expos list, and a new Expo copies it; each Expo then has its own copy on its screen. A question has wording, a type (rating, yes/no, choice with 2 to 10 choices, short or long answer), *required*, and who is asked: students, faculty, alumni, Exhibitors, presenters. Each person sees only the questions for their groups, each once. Changing the global list doesn't change Expos already made, and an Expo made before 1.45.0 uses the global list until you save its own.
- **Rating Program Items.** The Expo's **Ask people to rate each Program Item on their My Expo** box is on by default. The items are the published Workshops, Talks and Panels a person chose or has a Workshop Place in (not the waitlist, not what they present).
- **Editing stops when it's sent.** You can change an Expo's questions until the survey is sent, even once the Expo is over; after that they are frozen and the section is read-only. Answers keep the wording they were given under.
- **Answering.** The link in the email opens My Expo with the survey. Answers save all at once or not at all (if something fails the person is asked to send again), and can't be changed after.
- **Results.** The Expo's screen shows how many were sent and answered, each question's summary (average for ratings, counts for yes/no and choices), each Program Item's ratings and every answer. **Download answers CSV** has one row per answer. Staff always see everything.
- **Presenters** see on My Expo the average (one decimal) and the number of ratings for each of their items, but only from 3 ratings; below that it says "Not enough ratings yet".

### The day-before email (1.45.0)

At 9:00 (Chicago) the day before the Expo, each Expo Attendee, Representative, presenter and accepted Panelist gets one *The day before the Expo* email with their day as a calendar file. A person with an account gets the My Expo link; a Representative who also attends or presents gets both links in the one email; a Representative with no account gets their own link. Reviewers get the review's own reminder. It goes once, for a published Expo (or one you marked past before its day), never for a draft or a cancelled one. If you move the Expo to a later day after it has gone, it goes again the day before the new date.

### Return Invitations (1.45.0)

At the bottom of an Expo's screen, **Return Invitations** invites last year's people to this one.

- **Who.** From the latest earlier Expo that was published or past (drafts and cancelled Expos are skipped): every approved member of an organization that was a confirmed Exhibitor there (as Exhibitors), and its Expo Attendees by the kind of account they have now (students, faculty, alumni; a former student who is now an alum is invited as an alum, anyone else not at all). Check-in isn't needed. Never listed: accounts that aren't approved, administrators, anyone who opted out, and anyone already registered or attending this Expo. Each person appears once, an Exhibitor before the attendee groups.
- **Sending.** The list is grouped, everyone ticked, with **Tick all / none** for each group. **Send** (with a confirmation) goes once, from a published Expo that isn't over, to the people still ticked. Exhibitors are linked to For partners, students to For students, faculty and alumni to the Expo page. If the invitations can't be recorded, nothing is sent and nothing is used up: press Send again.
- **Organizations with no members left** are listed with their Representatives, to follow up by hand, since the site can't email an organization nobody is left in.
- **The early window.** On the Expo's details, **Invited organizations only** (two dates; leave both empty for none) keeps table registration to invited organizations from the first date until the second. It must end by the registration deadline. Before the first date anyone can register (once the Expo is published), so set the first date to the day you publish if invited organizations should go first; after the second date everyone can, until the deadline. During the window only an organization with an Exhibitor sent a Return Invitation can register a table; others are told it isn't open to them yet, and editing a registration already made is unaffected. You're warned while the window is set but no invitations have been sent.

### Opting out of invitations (1.45.0)

Return Invitations are the site's only promotional email, and the only one people can switch off. Every other Expo email is about something the person is part of.

- Each Return Invitation has a link, and its headers make the "Unsubscribe" button of Gmail and others work in one click.
- The link opens My Expo with **Stop inviting me** and **Undo**; no sign-in is needed.
- On the account's overview (not for administrators), the box **Don't invite me to future Illinois Design Expos** does the same.
- The choice is kept even when a person's personal data is erased, so the wish outlives the data. It is exported with their data, and deleting the account removes it.

### The new emails (1.45.0)

In Settings › Email, group *Illinois Design Expo*:

- **Expo cancelled** (to everyone taking part);
- **The day before the Expo** (Attendees, Representatives, presenters and Panelists);
- **Expo Survey** and **Expo Survey reminder**;
- **Return Invitation** (staff send it from the new Expo; its opt-out link is in the body).

### The hourly job (1.45.0)

Each hour the site sends what is due: the day-before email, the Expo Survey and its reminder. Each goes once however many times the job runs. Nothing to run by hand; deactivating the plugin removes the job.

### The two features and My Expo (1.45.0)

Two features join the Features list: **Expo Survey** and **Expo invitations** (the opt-out). They draw on the My Expo page when its address carries a survey or opt-out link, and then My Expo and Panel invitations draw nothing, so the link shows one thing. The upgrade adds both to an existing My Expo page once (a revision is kept, so you can go back); remove them and they stay removed. A new site's page has them.

## Personal data and removing the plugin

- **Someone asks for their data, or for it to be erased:** Tools › **Export Personal Data** or **Erase Personal Data**, with their email address. They cover the account and profile, uploaded files (listed, not copied), consent, event sign-ups, saved and tracked jobs, advising requests, inquiries, job postings and proposals they sent, invitations, the Contact record staff keep about them (their profile, not staff's notes),  Portfolio review sign-ups, sessions, waitlists and Session Survey answers, Illinois Design Expo registrations, Representative entries, Expo sign-ups, Program Pitches (including a pitch that names them as a co-presenter), their rows on Program Items and My Expo choices, Expo Survey answers and Return Invitations, emails the site sent them, and the account activity log. Secrets (two-factor keys, sign-in codes) are never exported.
- **Erasing keeps the account** itself (name, email address, role) so it still works; an opt-out of Return Invitations stays too, so the wish outlives the data; delete the user to remove it. Job postings and proposals stay with their organization, no longer linked to the person; the activity log keeps what happened and when for its 90 days, without details. Administrators' data isn't erased this way. Upcoming advising requests are cancelled first, so the adviser and the person are emailed (a confirmed one with a calendar cancellation). Erasing a Reviewer withdraws them first, as if they had withdrawn themselves: their students are emailed and staff get one alert. If someone is booking at that Review Event at that moment, the eraser waits and WordPress runs it again until the event is free.
- **Deleting an account** (by the person on their account page, or in Users) also removes their files, sign-ups, consent, advising requests, inquiries, invitations, Portfolio review records and queued emails. A student's upcoming reviews are cancelled first, and a Reviewer's, and so are upcoming advising requests, so the other person is emailed (with a calendar cancellation) and the time is free again. Deleting an Administrator's account leaves advising requests and inquiries alone.
- **The privacy policy:** Settings › Privacy › Policy Guide has a summary of what the plugin keeps and for how long, to copy into the privacy notice.
- **Deleting the plugin** (Plugins › Delete) leaves its data in place, so reinstalling brings everything back. To remove everything it stored as well, first turn on Careers & Industry › Settings › **Personal data** › *Also delete all of its data*. WordPress user accounts and the site's pages stay either way.
