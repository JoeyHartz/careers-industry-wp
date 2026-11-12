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
| Resume | `/resume/` | coded guide |
| Career Advising | `/advising/` | advising scheduler |
| Pathways | `/pathways/` | Roles + Industries |
| Partner With Us | `/partners/` | coded |
| Employers / Community / Alumni | `/employers/`, `/community/`, `/alumni/` | collections + events |
| Start an Inquiry | `/contact/` | inquiry form |
| Fairs & Events | `/events/` | Illinois calendar |
| Sign In / Your Account / Create an Account | `/sign-in/`, `/account/`, `/join/` | Core plugin accounts (never cached) |
| Workshops, Guest Speakers, Exhibitions, Portfolio Reviews, Field Trips, Illinois Design Expo | `/events/…/` | Illinois calendar, by event type |

## Editing coded copy

Text that isn't a page title, excerpt or collection entry lives in `assets/js/site.js`, in the **DATA** section near the top and in each `V.<page>` function. This includes:

- FAQs
- credit steps
- partnership levels
- the year-by-year path
- the guides

**Dated copy to update each year.** Search `site.js` for `2027`:

- the spring fair countdown: `FAIR_TS`, plus "Feb 10, 2027" in the events and employers sections
- the Expo season ("Spring 2027")
- the Portfolio Review Night line on the Resume and Portfolio pages
- the "Proposals due Apr 1 / Nov 1" labels

The sample events and job listings in that file are only used when the plugin is off.

**Header and footer menus** are defined in `inc/chrome.php` → `ci_nav()`.

## Fonts

- **Fraunces** is self-hosted (`assets/fonts`, SIL Open Font License).
- **Inter Tight** loads from Google Fonts. To self-host it, add these files to `assets/fonts/` and the theme switches automatically:
  - `InterTight-Variable.woff2` and `InterTight-Italic-Variable.woff2` (or `.ttf`)

## Notes

- **Dark mode:** follows the visitor's system setting, and the toggle remembers their choice.
- **Logged-in admins:** the WordPress admin bar is accounted for in the sticky header.
- **Search engines:** the coded sections are drawn in the browser. Each page also prints its title and intro for visitors without JavaScript.
