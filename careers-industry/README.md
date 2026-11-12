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
| Resume | `/resume/` | guide (Site Text) |
| Career Advising | `/advising/` | advising scheduler |
| Pathways | `/pathways/` | Roles + Industries |
| Partner With Us | `/partners/` | Site Text |
| Employers / Community / Alumni | `/employers/`, `/community/`, `/alumni/` | collections + events |
| Start an Inquiry | `/contact/` | inquiry form |
| Fairs & Events | `/events/` | Illinois calendar |
| Sign In / Your Account / Create an Account | `/sign-in/`, `/account/`, `/join/` | Core plugin accounts (never cached) |
| Workshops, Guest Speakers, Exhibitions, Portfolio Reviews, Field Trips, Illinois Design Expo | `/events/…/` | Illinois calendar, by event type |

## Editing the site's wording

Everything is edited in WordPress:

- **Site Text** (Careers & Industry › Site Text): every heading, paragraph, list, button and date the theme draws, grouped by page, including the FAQs, credit steps, partnership levels, the year-by-year path, the spring fair date and both guides. Lists can be added to, reordered and removed. Only edits are saved, so anything left alone keeps the theme's wording, even after a theme update changes it. Each field keeps its last five versions, and **Back to the original** undoes an edit. Search finds which field holds a sentence.
- **Page titles and intro paragraphs:** each page's title and Excerpt.
- **Header and footer menus:** Appearance › Menus. Three locations: *Main navigation* (top-level items are the menu buttons, their Description is the panel heading, child Descriptions are the line under each link, and the CSS class `see-all` marks the "see everything" link), *Footer columns*, and *Footer: Elsewhere*. They were created from the built-in navigation (`ci_nav()` in `inc/chrome.php`), which is still used for any location left empty.
- Collections, events, advising and the job board have their own screens in the Core plugin.

**Dated copy to update each year** (all in Site Text; search "2027"): the spring fair date and time (Fairs & events), the Expo season, the Portfolio Review Night line on the Resume and Portfolio pages, the "Proposals due" labels, and the fair dates on the Employers and Community tiles.

**For developers.** The default wording stays in the code next to where it's used: `T('Group|Label', 'Text')` and `TD('Group|Label', [list], labels)` in `site.js`, and `ci_t( 'Group|Label', 'Text' )` in PHP. The key is also what editors see ("Group" is the tab; "A › B" makes a subheading), so renaming a key loses any edit saved under it. After changing any of them, run `node tools/site-text.js` to rebuild `inc/site-text.json` (the release workflow fails if it's out of date). Defaults must be plain values. In the guides, `{label}`-style tokens fill in from the program's example and `[pdf: …]`, `[web: …]`, `[degrees: …]`, `[exhibitions: …]` show text conditionally (`tpl()` in `site.js`).

The sample events and job listings in `site.js` are only used when the plugin is off.

## Fonts

- **Fraunces** is self-hosted (`assets/fonts`, SIL Open Font License).
- **Inter Tight** loads from Google Fonts. To self-host it, add these files to `assets/fonts/` and the theme switches automatically:
  - `InterTight-Variable.woff2` and `InterTight-Italic-Variable.woff2` (or `.ttf`)

## Notes

- **Dark mode:** follows the visitor's system setting, and the toggle remembers their choice.
- **Logged-in admins:** the WordPress admin bar is accounted for in the sticky header.
- **Search engines:** the coded sections are drawn in the browser. Each page also prints its title and intro for visitors without JavaScript.
