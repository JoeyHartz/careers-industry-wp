# Careers & Industry: WordPress theme

Industry Relations & Careers, School of Art & Design, University of Illinois Urbana-Champaign.
Block theme built from the Careers & Industry design system and the site prototype. Requires WordPress 6.6+ and PHP 8.0+.

The theme is the design: templates, header and footer, every page's coded section, the scrolling portfolio and resume guides, Quick find and dark mode.
All live data comes from the companion plugin, **Careers & Industry Core**: jobs, Events, advising, inquiries and the content collections. Install both. Each Event's own page is drawn by the theme (`inc/event-page.php`), with a default image per Event Type (`assets/img/events/`) when it has no photo.

## Install (fresh WordPress)

1. **Plugins › Add New › Upload:** `careers-industry-core.zip`, then Activate.
   Activation does three things:
   - Creates the content collections and loads the Pathways roles and industries.
   - Adds the five current partners as Organizations (Listed, In the Strip), plus a sample Featured portfolios draft.
   - Loads the jobs feed and your published Outlook calendar once. Events are made on the site (Events › All events), so there is nothing to load for them.
2. **Appearance › Themes › Add New › Upload:** `careers-industry.zip`, then Activate.
   Activation creates all 19 pages and sets Home as the front page. It also sets permalinks to *Post name* and the time zone to Chicago.
3. **Email.** Install **WP Mail SMTP**, or use the campus mail relay, so these are actually delivered:
   - advising requests and invites
   - inquiries
4. **Background tasks** use WordPress Cron, so nothing needs setting up on the server. WordPress Cron runs when someone visits the site, so on a quiet day refreshes can wait for the next visit. That's fine, because:
   - **Feeds:** each feed also refreshes itself when its cached copy is older than its refresh time (the calendar in the background, so a visitor never waits on Outlook).
   - **Advising times:** open times are worked out fresh every time the page loads, and an unanswered request past its release time no longer holds its time.
   - **Unanswered requests:** they're also released whenever the Advising admin page is opened.
5. Open **Home** and check that "Is everything working?" says the job board feed, advising calendar, email and updates are all working. When one isn't, each is listed, and the ✕ line says what to fix.

## Pages

Every page starts out made of *Careers & Industry section* blocks that draw it; Site Content › **Convert pages** turns them into ordinary blocks (see [docs/editing.md](../docs/editing.md)).

- **Heading and intro:** the **page title** is the big heading. The intro under it is part of the page's first section; the excerpt follows it automatically (for search results and link previews) unless a **Search snippet** is set in the page's settings panel.
- **Adding other pages:** any page you add without the block (e.g. a privacy notice) uses the site's heading style plus your own content.

| Section | Page (slug) | Data |
|---|---|---|
| Home | front page | jobs feed, events, partners |
| Jobs & Internships | `/jobs/` | GitHub job feed |
| Internships for Credit | `/internship-credit/` | coded |
| Portfolio | `/portfolio/` | coded guide + Featured portfolios |
| Resume | `/resume/` | sections + guide steps |
| Career Advising | `/advising/` | advising scheduler |
| Pathways | `/pathways/` | Roles + Industries |
| Partner With Us | `/partners/` | sections |
| Employers / Community / Alumni | `/employers/`, `/community/`, `/alumni/` | Organizations, Public Alumni Profiles + events |
| Start an Inquiry | `/contact/` | inquiry form |
| Fairs & Events | `/events/` | Events made on the site (every upcoming Published Event; a Series as one entry with its dates; the current Expo), then Subscribe to the Site calendar |
| Sign In / Your Account / Create an Account | `/sign-in/`, `/account/`, `/join/` | Core plugin accounts (never cached) |
| Workshops, Guest Speakers, Exhibitions, Portfolio Reviews, Field Trips | `/events/…/` | the upcoming Published Events of that Event Type (Portfolio Reviews: the Expo's Review Event first) |
| Illinois Design Expo | `/events/illinois-design-expo/` | the Expo (Events › Illinois Design Expo) |
| An Event's own page | `/events/<type page>/<title>-<YYYY-MM-DD>/` | that Event, its Series' other dates and Add to calendar (see [docs/editing.md](../docs/editing.md#events)) |


## Editing and developing

- **Editing the site** (pages and blocks, the original pages and converting them, the resume and portfolio guides, the header, footer and menus, snapshots, personal data): [docs/editing.md](../docs/editing.md).
- **Working on the code** (the design system, sections and wording, converting, snapshots, fonts, speed, build and tests): [docs/developing.md](../docs/developing.md), with the theme's details in [docs/developing/site-building.md](../docs/developing/site-building.md).

**Dated copy to update each year:** the spring fair date and time (Fairs & Events page, the fair section's side panel), the Expo season, the Portfolio Review Night line on the Resume and Portfolio pages, the "Proposals due" labels, and the fair dates on the Employers and Community tiles.

## Notes

- **Dark mode:** follows the visitor's system setting, and the toggle remembers their choice.
- **Logged-in admins:** the WordPress admin bar is accounted for in the sticky header.
- **Search engines:** pages are drawn on the server from their blocks; section blocks' live parts are covered by page snapshots (Site Content › Page snapshots).
