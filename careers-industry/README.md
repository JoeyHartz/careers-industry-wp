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

- **Heading and intro:** the **page title** is the big heading. The **excerpt** is the intro under it.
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
- **Guides:** each resume and portfolio step is a **Guide step** block inside the guide section: edit it in place, reorder, add or remove steps. In the portfolio guide, the "design type's own process steps" block marks where each type's process goes. The example resume or portfolio beside the steps is editable in place too; choose which program or design type to show (and Website or PDF) in the guide section's side panel.
- **Resume guide › Edit the example:** select the Resume guide section and press **Edit the example** in its side panel (which also sums up each program's layout). A full-screen window shows the example resume large:
  - **Text:** click any text on the example and type. Name, contact and section headings are shared by both examples; everything else belongs to the example you're on (switch program at the top).
  - **Callouts:** pick a step under **Step**. Its sections light up and its numbered callouts sit beside the page. Click a label to change it, a callout's number and then a part of the page to point it somewhere else, or × to remove it. **Add a callout**, then click a part of the lit sections, adds one in reading order. Steps that show the whole resume have no callouts; choose the sections a step shows in that step's own side panel.
  - **Layout:** drag sections (or use the arrows) to reorder them, untick **Show** to hide one, choose one or two columns (tick **Side column** on the sections that go on the right), and pick spacing and type size. Clicking a section in the preview finds it in the list. Name and contact always come first; **Back to the original layout** undoes it. On phones, two columns show as one.
  - **Done** applies everything (publish the page to make it live); **Cancel** asks before discarding.
- **Resume guide steps** choose what they show in the step's side panel: **Shows on the example** (sections, or the whole resume) and **Pins** (numbered labels on parts of those sections, picked from a list). A step whose sections are all hidden in an example shows the whole resume there, and the panel warns about it.
- **Header and footer menus:** Appearance › Menus (*Main navigation*: top-level items are the menu buttons, their Description is the panel heading, child Descriptions are the line under each link, and the CSS class `see-all` marks the "see everything" link; *Footer columns*; *Footer: Elsewhere*).
- **Footer wording:** Appearance › Footer.
- Collections, events, advising and the job board have their own screens in the Core plugin.

**Dated copy to update each year:** the spring fair date and time (Fairs & Events page, the fair section's side panel), the Expo season, the Portfolio Review Night line on the Resume and Portfolio pages, the "Proposals due" labels, and the fair dates on the Employers and Community tiles.

**For developers.** `site.js` draws every section (`SECTION('page.id', 'Title', fn)`), on the site from the page's blocks (`CI.blocks`, from `ci_page_blocks()` in `inc/sections.php`) and in the editor through `assets/js/editor.js`, which runs the same code. Default wording stays next to where it's used: `T('Group|Label', 'Text')`, `TD('Group|Label', [list], labels)` and `TR()` (never marked for editing) in `site.js`, and `ci_t()` in PHP. A block stores only the wording that was changed, keyed by those keys, so renaming a key loses edits saved under it. `SEC_KEYS` lists which keys each section's side panel shows. After changing any of these, run `node tools/site-text.js` to rebuild `inc/site-text.json` (the release workflow fails if it's out of date). The example resume's layout is the Resume guide block's `l` attribute (per program: `order`, `hidden`, `side`, `cols`, `spacing`, `scale`), cleaned by `ci_clean_rlayout()` and drawn by `rgDoc()` through `rsLayout()`; with nothing saved it's the original resume. In the guides, `{label}`-style tokens fill in from the program's example and `[pdf: …]`, `[web: …]`, `[degrees: …]`, `[exhibitions: …]` show text conditionally (`tpl()`). Pages from before 1.7 (one `ci/view` block) were switched to sections once, carrying over any Site Text edits and custom excerpts; the editor offers "Switch to sections" for any page still in the old format.

The sample events and job listings in `site.js` are only used when the plugin is off.

## Fonts

- **Fraunces** is self-hosted (`assets/fonts`, SIL Open Font License) as trimmed `.woff2` files (Latin letters and punctuation, the weight and size axes), about a quarter of the size of the `.ttf` files, which stay as a fallback. Rebuild them with `python3 tools/fonts/build.py` if the font is updated.
- **Inter Tight** loads from Google Fonts. To self-host it, add these files to `assets/fonts/` and the theme switches automatically:
  - `InterTight-Variable.woff2` and `InterTight-Italic-Variable.woff2` (or `.ttf`)

## Speed

- **Minified files:** the release workflow runs `tools/build-assets.sh`, which writes `*.min.js` and `*.min.css` next to each script and stylesheet. The theme loads the `.min` file when it exists, and the original when `SCRIPT_DEBUG` is on. The `.min` files aren't kept in Git.
- **Logo:** the lockup's drawing is printed once per page and reused (`<use href="#ci-lockup">`) by the header, footer and menu.
- **Leaner head:** the emoji script, feed links, shortlink, oEmbed and API discovery links and the generator tag are removed.
- **Compression and caching** are written into `.htaccess` by the Core plugin (see its README).

## Notes

- **Dark mode:** follows the visitor's system setting, and the toggle remembers their choice.
- **Logged-in admins:** the WordPress admin bar is accounted for in the sticky header.
- **Search engines:** the coded sections are drawn in the browser. Each page also prints its title and intro for visitors without JavaScript.
