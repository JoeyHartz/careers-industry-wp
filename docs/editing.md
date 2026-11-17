# Editing the site

How to change the Careers & Industry site in WordPress, as its editor. For working on the code, see [developing.md](developing.md).

- [Building and changing pages](#building-and-changing-pages)
- [Converting the original pages to blocks](#converting-the-original-pages-to-blocks)
- [The site's features (section blocks)](#the-sites-features-section-blocks)
- [The header, footer and menus](#the-header-footer-and-menus)
- [Page snapshots](#page-snapshots)
- [Jobs, events, advising, inquiries, accounts and emails](#jobs-events-advising-inquiries-accounts-and-emails)
- [Personal data and removing the plugin](#personal-data-and-removing-the-plugin)

## Building and changing pages

Any page can be built in the block editor (Pages › Add New, or open a page) from WordPress's own blocks, in the site's design system.

Any page can be built in the block editor from WordPress's own blocks, in the site's design system:

- **Patterns:** in the block inserter, the **Patterns** tab has **Careers & Industry** (page heading, pinned-heading section, cards, tiles, navy band, questions, facts, steps, rows, promo, tiers, image and text, callout) and **Careers & Industry: whole pages** (landing page, simple page). Start a new page with **Page heading**: it shows the page title big, with breadcrumbs, a label and an intro.
- **Every section as a pattern (1.31.0):** the **Patterns** tab also has one group per page (**Careers & Industry: Home**, **…: Internships for Credit**, **…: Event pages** and so on) with every section of the site as a pattern: its heading, text, lists, cards and buttons as ordinary blocks, and a feature where it shows something live. Insert one as a starting point, then change, move or delete anything in it. The numbers (2.1, 01) are the ones it has on its own page; change or delete them.
- **Motion (1.32.0):** the site's movement comes from block styles, so it stays on standard blocks you can edit. Choose them in a block's **Styles**:
  - **Heading › Rising headline**: each line rises in; italic text gets the orange swash underline. Put each line on its own line (Shift+Enter).
  - **Columns › Year by year**: the pinned-heading layout where the left column shows a big step number, its label, a progress rail and buttons for each step, following the groups in the right column (each group's eyebrow, like "01 · First year", names its step).
  - **Group › Stack on scroll**: the cards inside stack as you scroll, smallest first. A card whose eyebrow ends "commitment 3 of 5" shows the commitment bar. Each card is drawn as the site's own: its text on the left and its link (or buttons) as a button on the right; beside a heading the cards are a little smaller, as on the partners page.
  - **List › Timeline**: each item, written "**when** **step** text", becomes a step on a line that draws when it comes into view.
  - **List › Marquee**: the items scroll across the page.
  - **List › Big numbered steps** draws a line down its numbers and lights each one as you scroll; **Paragraph › Big number** counts up to its figure ("30+", "3.3").
  - **Advanced › Floating shapes** (on a group) adds the Expo's drifting orange circle and quarter circle; **Reveal on scroll** and **Magnetic** are there too.
  - Placeholder images show the site's drawn artwork until you replace them with a photo.
  - The editor shows the still version; the motion plays on the page, and not for visitors who turn motion off. Pages converted before 1.32.0 get it back on their own.
- **Styles:** select a block and open **Styles** in its sidebar. Buttons: Navy, Orange, Light (on navy), Big, Chip. Text: Eyebrow, Lede, Muted, Small, Big number. Headings: Display, Section, Aside, Card title, Orange italics, Outline. Groups: Section, Card, Navy card, Orange card, Tint card, Callout, Promo, Navy panel, Navy band, Note, Tile, Ruled, Orange shadow, Lift on hover. Columns: Split (pinned heading). Lists: Rows, Pills, Numbered, Checklist. Details: FAQ.
- **Colors, sizes, spacing and shadows** are the design system's only (no custom values), and follow light and dark mode.
- **Motion:** each block's **Advanced** panel has **Reveal on scroll**; buttons also have **Magnetic** and **No arrow**.
- **Dark mode:** **Appearance › Preview in dark mode** in the page's settings shows the page as dark-mode visitors see it.
- **Features in the inserter (1.31.0):** the block inserter's **Careers & Industry** group offers only *features*, the live parts: Job board, Event calendar, Inquiry form, Eligibility check, Resume and Portfolio guides, Advising times and booking form, Partner and alumni lists, Next event and Event dates for each event page, and so on. A feature brings no heading of its own: add your own heading and text blocks around it, or insert the section's pattern instead. Whole sections are no longer offered; ones already on a page keep working and editing as before.
- **The site's features among your blocks (1.23.0):** every Careers & Industry section can be placed on a page built from blocks: the job board, events lists, the spring fair, advising booking, the inquiry form, student portfolios, partner logos, the pathways, the FAQ, the home page's path and partner cards, and the resume and portfolio guides. In the inserter, search for its name (for example "Job board" or "Questions"); it fills the page's width and works as it does on its own page, and its wording is edited in its side panel as before. Turn off **Show its heading** in the side panel to leave out its own label and heading and put your own heading blocks above it.
- A page made only of sections is drawn as before; as soon as it has any other block, WordPress draws it and each section fills its place. Without JavaScript, a feature placed among blocks shows a short note instead (the page's snapshot covers only pages made of sections). One of each feature per page.
- Pages made of the coded sections keep working as before until they're converted.
- **Converting the site's pages to blocks (1.25.0):** Appearance › **Convert pages** lists every page still made of sections.
  - **Preview** shows a page converted, without saving anything. **Convert** (or **Convert all**) saves it; the version before is kept as a revision, and **Restore** (or **Restore all**) puts it back.
  - A converted page looks the same, but its page heading, text sections, lists, steps, figures, questions, tiles, partnership levels and buttons are ordinary blocks in the design system's styles: click to change the wording, move or remove blocks, swap a style, or add patterns between them.
  - **Features (1.29.0):** a part that shows live information or needs a script (the job board, events and dates, the spring fair's countdown, the eligibility check, the inquiry and booking forms, the guides, the home page's search box, student portfolios, partner logos and alumni) becomes a *feature*: a small Careers & Industry block that holds only that live part. Its number, heading, intro text and links are ordinary blocks around it, so you can change, move or delete any of them. The feature's own wording (form labels, filter names, messages) is in its side panel under **Wording**. A list with nothing in it yet (no partners, no alumni) hides its heading too.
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
- **Search snippet:** what search results and link previews show. Empty, it's the page's intro.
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

These have their own screens in the Core plugin (Careers & Industry in the admin menu). The plugin's [README](../careers-industry-core/README.md) explains each: the feeds, the advising scheduler, collections, inquiries, accounts and sign-in, partners and alumni, permissions, the 48 editable emails and the background tasks.

## Personal data and removing the plugin

- **Someone asks for their data, or for it to be erased:** Tools › **Export Personal Data** or **Erase Personal Data**, with their email address. They cover the account and profile, uploaded files (listed, not copied), consent, event sign-ups, saved and tracked jobs, advising requests, inquiries, job postings and proposals they sent, invitations, emails the site sent them, and the account activity log. Secrets (two-factor keys, sign-in codes) are never exported.
- **Erasing keeps the account** itself (name, email address, role) so it still works; delete the user to remove it. Job postings and proposals stay with their organization, no longer linked to the person; the activity log keeps what happened and when for its 90 days, without details. Administrators' data isn't erased this way.
- **Deleting an account** (by the person on their account page, or in Users) also removes their files, sign-ups, consent, advising requests, inquiries, invitations and queued emails.
- **The privacy policy:** Settings › Privacy › Policy Guide has a summary of what the plugin keeps and for how long, to copy into the privacy notice.
- **Deleting the plugin** (Plugins › Delete) leaves its data in place, so reinstalling brings everything back. To remove everything it stored as well, first turn on Careers & Industry › Settings › **Personal data** › *Also delete all of its data*. WordPress user accounts and the site's pages stay either way.
