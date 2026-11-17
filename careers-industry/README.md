# Careers & Industry: WordPress theme

Industry Relations & Careers, School of Art & Design, University of Illinois Urbana-Champaign.
Block theme built from the Careers & Industry design system and the site prototype. Requires WordPress 6.6+ and PHP 8.0+.

The theme is the design: templates, header and footer, every page's coded section, the scrolling portfolio and resume guides, Quick find and dark mode.
All live data comes from the companion plugin, **Careers & Industry Core**: jobs, events, advising, inquiries and the content collections. Install both.

## Install (fresh WordPress)

1. **Plugins › Add New › Upload:** `careers-industry-core.zip`, then Activate.
   Activation does three things:
   - Creates the content collections and loads the Pathways roles and industries.
   - Adds the five current partners, plus sample drafts.
   - Loads the jobs feed, calendar 8214 and your published Outlook calendar once.
2. **Appearance › Themes › Add New › Upload:** `careers-industry.zip`, then Activate.
   Activation creates all 19 pages and sets Home as the front page. It also sets permalinks to *Post name* and the time zone to Chicago.
3. **Email.** Install **WP Mail SMTP**, or use the campus mail relay, so these are actually delivered:
   - advising requests and invites
   - inquiries
4. **Background tasks** use WordPress Cron, so nothing needs setting up on the server. WordPress Cron runs when someone visits the site, so on a quiet day refreshes can wait for the next visit. That's fine, because:
   - **Feeds:** each feed also refreshes itself when its cached copy is older than its refresh time.
   - **Advising times:** open times are worked out fresh every time the page loads.
   - **Unanswered requests:** they're also checked whenever anyone opens Career Advising or the Advising admin page.
5. Open **Careers & Industry › Overview** to check that every feed shows ✓.

## Pages

Every page holds one *Careers & Industry section* block that draws that page.

- **Heading and intro:** the **page title** is the big heading. The intro under it is part of the page's first section; the excerpt follows it automatically (for search results and link previews) unless a **Search snippet** is set in the page's settings panel.
- **Adding other pages:** any page you add without the block (e.g. a privacy notice) uses the site's heading style plus your own content.

| Section | Page (slug) | Data |
|---|---|---|
| Home | front page | jobs feed, events, partners |
| Jobs & Internships | `/jobs/` | GitHub job feed |
| Internships for Credit | `/internship-credit/` | coded |
| Portfolio | `/portfolio/` | coded guide + Student Portfolios |
| Resume | `/resume/` | sections + guide steps |
| Career Advising | `/advising/` | advising scheduler |
| Pathways | `/pathways/` | Roles + Industries |
| Partner With Us | `/partners/` | sections |
| Employers / Community / Alumni | `/employers/`, `/community/`, `/alumni/` | collections + events |
| Start an Inquiry | `/contact/` | inquiry form |
| Fairs & Events | `/events/` | Illinois calendar |
| Sign In / Your Account / Create an Account | `/sign-in/`, `/account/`, `/join/` | Core plugin accounts (never cached) |
| Workshops, Guest Speakers, Exhibitions, Portfolio Reviews, Field Trips, Illinois Design Expo | `/events/…/` | Illinois calendar, by event type |

## Editing the site's wording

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

**For developers.** `site.js` draws every section (`SECTION('page.id', 'Title', fn)`), on the site from the page's blocks (`CI.blocks`, from `ci_page_blocks()` in `inc/sections.php`) and in the editor through `assets/js/editor.js`, which runs the same code. Default wording stays next to where it's used: `T('Group|Label', 'Text')`, `TD('Group|Label', [list], labels)` and `TR()` (never marked for editing) in `site.js`, and `ci_t()` in PHP. A block stores only the wording that was changed, keyed by those keys, so renaming a key loses edits saved under it. `SEC_KEYS` lists which keys each section's side panel shows. After changing any of these, run `node tools/site-text.js` to rebuild `inc/site-text.json` (the release workflow fails if it's out of date). The example resume's layout is the Resume guide block's `l` attribute (per program: `order`, `hidden`, `side`, `cols`, `spacing`, `scale`), cleaned by `ci_clean_rlayout()` and drawn by `rgDoc()` through `rsLayout()`; with nothing saved it's the original resume. Each example's sections are lists (`jobs`, `projs`, `pubs`, `ress`, `awards`, `invs`, `skills`, `edu`); examples saved before 1.11.3 (`exp`, `exp2`, `proj`, `pub`, `res`, `inv`) are converted by `rsNorm()`. A resume step's `ann` callouts point at a part tag (`role`), a point in a section (`@experience:40:62`, percent of its width and height) or a phrase (`~experience:Fathom Product Studio`), drawn by `rgPins()` on the site and in the editor. The portfolio guide's example pages are drawn from layout data (`assets/data/pg-layout-<type>.json`, saved changes in the Portfolio page's `_ci_guide_layout` meta): see `inc/guide-layout.md`. The resume and portfolio guides themselves live in `assets/js/guides.js` and `assets/css/guide.css`, which load only on pages that show a guide (`ci_needs_guides()`) and in the editor; `site.js` reaches them through `G` and passes them what they share through `CI_GUIDES()`. `tools/site-text.js` reads `guides.js` where its GUIDES note sits in `site.js`. Since 1.17.0 only the Product Design example's wording is in `site.js`; the other five are in `assets/data/pg-examples.json` (the page gets them as `CI.pgWords`, and `tools/site-text.js` reads them), and a design type added in the editor keeps its example in the guide section's wording as `Portfolio guide|Example: <code>`. After changing how they're drawn, run `node tools/guide-capture.js` against a local copy of the site to measure them again. In the guides, `{label}`-style tokens fill in from the program's example and `[pdf: …]`, `[web: …]`, `[degrees: …]`, `[exhibitions: …]` show text conditionally (`tpl()`). Pages from before 1.7 (one `ci/view` block) were switched to sections once, carrying over any Site Text edits and custom excerpts; the editor offers "Switch to sections" for any page still in the old format.

The sample events and job listings in `site.js` are only used when the plugin is off.

## Fonts

Both fonts are self-hosted from `assets/fonts` (SIL Open Font License) as trimmed variable `.woff2` files: Latin letters and punctuation only. Nothing loads from Google Fonts.

- **Fraunces:** weight and optical size axes.
- **Inter Tight:** weights 400–800, the range the site used to load from Google Fonts.

The source `.ttf` files live in `tools/fonts/src`, outside the theme, so they aren't shipped in the release zip. Rebuild the `.woff2` files with `python3 tools/fonts/build.py` (needs `pip install fonttools`) if a font is updated.

## Page snapshots (server-rendered content)

Pages are drawn by `site.js`, so on their own they arrive with an empty `<main>`. A snapshot is the HTML `site.js` drew for a page, stored with the page and printed by the server. Search engines, link previews, screen readers and visitors whose script fails then get the real content, and `site.js` redraws it as soon as it runs.

- **Taken automatically** whenever a page is saved and published in the block editor. The editor opens the page in a hidden frame; the page draws itself as a first-time anonymous visitor would see it and stores the result.
- **After a theme update**, rebuild them at **Appearance › Page snapshots**. A reminder appears on the Dashboard and the Pages list while any are missing or out of date.
- **Live lists** (jobs, events, open advising times) show what they were when the snapshot was taken, until the script refreshes them.
- **Only when current.** A snapshot is printed only while it matches the page's current content, so an edit made outside the editor never shows old text.
- **Who can store one:** only people WordPress lets post unfiltered HTML (Administrators on a single site). The code is in `inc/snapshot.php`.

## Speed

- **Minified files:** the release workflow runs `tools/build-assets.sh`, which writes `*.min.js` and `*.min.css` next to each script and stylesheet. The theme loads the `.min` file when it exists, and the original when `SCRIPT_DEBUG` is on. The `.min` files aren't kept in Git.
- **Logo:** the lockup's drawing is printed once per page and reused (`<use href="#ci-lockup">`) by the header, footer and menu.
- **Leaner head:** the emoji script, feed links, shortlink, oEmbed and API discovery links and the generator tag are removed.
- **Compression and caching** are written into `.htaccess` by the Core plugin (see its README).

## Notes

- **Dark mode:** follows the visitor's system setting, and the toggle remembers their choice.
- **Logged-in admins:** the WordPress admin bar is accounted for in the sticky header.
- **Search engines:** the coded sections are drawn in the browser. Each page also prints its title and intro for visitors without JavaScript.

## Building pages from blocks (1.22.0)

Any page can be built in the block editor from WordPress's own blocks, in the site's design system:

- **Patterns:** in the block inserter, the **Patterns** tab has **Careers & Industry** (page heading, pinned-heading section, cards, tiles, navy band, questions, facts, steps, rows, promo, tiers, image and text, callout) and **Careers & Industry: whole pages** (landing page, simple page). Start a new page with **Page heading**: it shows the page title big, with breadcrumbs, a label and an intro.
- **Styles:** select a block and open **Styles** in its sidebar. Buttons: Navy, Orange, Light (on navy), Big, Chip. Text: Eyebrow, Lede, Muted, Small, Big number. Headings: Display, Section, Aside, Card title, Orange italics, Outline. Groups: Section, Card, Navy card, Orange card, Tint card, Callout, Promo, Navy panel, Navy band, Note, Tile, Ruled, Orange shadow, Lift on hover. Columns: Split (pinned heading). Lists: Rows, Pills, Numbered, Checklist. Details: FAQ.
- **Colors, sizes, spacing and shadows** are the design system's only (no custom values), and follow light and dark mode.
- **Motion:** each block's **Advanced** panel has **Reveal on scroll**; buttons also have **Magnetic** and **No arrow**.
- **Dark mode:** **Appearance › Preview in dark mode** in the page's settings shows the page as dark-mode visitors see it.
- **The site's features among your blocks (1.23.0):** every Careers & Industry section can be placed on a page built from blocks: the job board, events lists, the spring fair, advising booking, the inquiry form, student portfolios, partner logos, the pathways, the FAQ, the home page's path and partner cards, and the resume and portfolio guides. In the inserter, search for its name (for example "Job board" or "Questions"); it fills the page's width and works as it does on its own page, and its wording is edited in its side panel as before. Turn off **Show its heading** in the side panel to leave out its own label and heading and put your own heading blocks above it.
- A page made only of sections is drawn as before; as soon as it has any other block, WordPress draws it and each section fills its place. Without JavaScript, a feature placed among blocks shows a short note instead (the page's snapshot covers only pages made of sections). One of each feature per page.
- Pages made of the coded sections keep working as before until they're converted.
- **Converting the site's pages to blocks (1.25.0):** Appearance › **Convert pages** lists every page still made of sections.
  - **Preview** shows a page converted, without saving anything. **Convert** (or **Convert all**) saves it; the version before is kept as a revision, and **Restore** (or **Restore all**) puts it back.
  - A converted page looks the same, but its page heading, text sections, lists, steps, figures, questions, tiles, partnership levels and buttons are ordinary blocks in the design system's styles: click to change the wording, move or remove blocks, swap a style, or add patterns between them.
  - Parts that show live information or need a script stay Careers & Industry section blocks, edited in their side panel as before, with their number (2.2) kept. These are the job board, events and dates, the spring fair, the eligibility check, forms, guides, partner logos, alumni, the home page's hero and path, the Expo banner and day, and the sponsored studios.
  - After converting, rebuild **Page snapshots** so search engines and visitors without JavaScript also see those live parts.
  - Buttons that opened the inquiry form now link to the contact page with the topic chosen (`/contact/?interest=…`), which opens the form the same way.
  - **For developers:** `inc/convert.php` (block helpers, wording, the engine), `inc/convert-sections.php` (one generator per section; keep it in step with that section in `assets/js/site.js`), `inc/convert-admin.php` (the screen). New block styles that match the site's own: **Big numbered steps** (list), **Figures** and **Navy bar** (group). `tests/e2e/specs/15-convert.spec.js` converts every page and checks each heading stays within a few pixels of the original.
- **The header and footer in the Site Editor (1.24.0):** Appearance › Editor › Patterns › **Header** or **Footer** (or the links on Site Content › Site messages).
  - The band above the footer ("Part of the School of Art & Design") is ordinary blocks: click its eyebrow, heading or buttons to change them; a button's link and "open in a new tab" are in its toolbar. Buttons that open another site show ↗.
  - Select the **Site header** or **Site footer** block for its wording (Quick find, Menu, Sign in…; the footer's about line, bottom line and copyright holder) and which parts show (Quick find, the light/dark switch, the account button; the Elsewhere links, the privacy and terms links). An empty box uses the original wording.
  - The menus stay in Appearance › Menus; Quick find's page list follows the Main navigation menu.
  - Wording saved earlier on the old Header & footer screen moved into the parts when 1.24.0 first ran; that screen is now **Site messages** (page not found and the site's short messages).
  - **For developers:** `parts/*.html` is what `ci_part_header_markup()` / `ci_part_footer_markup()` in `inc/parts.php` print with the original wording; keep them in step. The job drawer, Quick find and the toast print from `wp_footer`.
- **For developers:** the design tokens are in `assets/css/tokens.css` (theme.json's presets point at them), block styles in `inc/block-styles.php` + `assets/css/blocks.css`, patterns are generated by `tools/patterns.py` (edit there, then run it). `tests/e2e/parity` compares every page's screenshots with a baseline (see its config).
