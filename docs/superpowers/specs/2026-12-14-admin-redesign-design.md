# Admin redesign: navigation and look (proposal)

Status: approved by the owner on 2026-12-14, with the decisions below. All four steps are built: 1 (navigation), 2 (the admin design system), 3 (one Organizations list and the linked record pages) and 4 (Home). See "Step 2 as built", "Step 3 as built" and "Step 4 as built" for where they differ from this proposal.
Mockup: `2026-12-14-admin-redesign-mockup.html` next to this file (a static picture, not working code).

## The problem

Administrators run the whole program from two top-level menus.

- **Careers & Industry** holds ten items, and most of them are tabbed pages: Accounts (7 tabs), Relationships (7 tabs), Events (4 tabs), Reports (2), Settings (12) and Advising (one tab). About 35 screens sit behind ten menu links, and the left menu doesn't show which tab you're on.
- **Site Content** holds nine items. Two more site tools (Page snapshots, Convert pages) are under WordPress's Appearance menu.

Connected things are split up or shown twice:

| What | Where it shows today | The problem |
| --- | --- | --- |
| Organizations | Accounts › Organizations (a table: members, jobs, proposals, Listed, In the Strip) **and** Relationships › Organizations (a list with a side panel) | Two lists of the same records, with different columns and actions |
| Contacts | Relationships › Contacts **and** a separate Contacts menu item (the WordPress list) **and** a Tags menu item | Three entry points for one job |
| Settings for a feature | Advising hours, Inquiries, Expertise Areas, Session Survey and Relationships are tabs in the shared Settings page | You manage advising in one place and set its hours in another |
| Administrators and Permissions | Accounts › Administrators, and Settings › Permissions | Who can do what is split across two sections |
| Plan templates | Relationships › Plan templates | An Event plan is part of an Event, not of a relationship |
| The Dashboard's "Where things are" | A hand-written copy of the menu | Goes stale whenever the menu changes |

## What changes

### 1. Navigation: one menu per job, with every screen in the menu

Each section gets its own top-level menu item, and each tab becomes a real submenu item. You can see every screen from the left menu, and the menu highlights where you are. The words follow `CONTEXT.md`.

| Menu | Pages (submenu) | Comes from |
| --- | --- | --- |
| **Home** | (one page) | The Dashboard, redesigned (see 3) |
| **People** | Review queue · Accounts · Invitations · Graduating | Accounts' tabs. Clicking an account opens its own page |
| **Organizations** | Organizations · Contacts · Jobs and proposals · Knowledge · Saved jobs · Import and export | Accounts › Organizations and Relationships merged into **one** Organizations list; Contacts, its Tags and the WordPress Contacts list become one Contacts page |
| **Events** | All events · Sign-ups and check-in · Portfolio reviews · Illinois Design Expo · Plan templates | Events' tabs, plus Plan templates from Relationships |
| **Advising** | Requests and appointments · Hours and booking | Advising, plus Settings › Advising |
| **Inquiries** | Inbox · Settings | The Inquiries list, plus Settings › Inquiries |
| **Site Content** | Pages · Student portfolios · Pathways · Role Titles · Industries · Majors · Menus · Header, footer and messages · Page snapshots · Convert pages | Site Content, plus the two tools now under Appearance |
| **Reports** | Reports · Activity log | Unchanged |
| **Settings** | Accounts and sign-in · Team and access · Email · Job board feed · Analytics · Personal data · Guides | Only site-wide settings stay here. **Team and access** = Administrators + Permissions on one page |

Below these, after a divider, come WordPress's own menus (Media, Appearance, Plugins, Users, Tools, Settings). They work as before but sit out of the way.

**Feature settings sit with the feature.** For example, Portfolio reviews gets its own sub-navigation: Review Events · Expertise Areas · Session Survey. Relationships settings move into Organizations, and Contact tags into Contacts.

**Old addresses keep working.** Every current `page=…&tab=…` address redirects to its new place, as `cic-signups` and `cic-jobs` already do today. Bookmarks and the links in emails don't break.

### 2. Linked, not repeated

One record, one home, with links between homes:

- **An Organization's page** shows its Members, Contacts, jobs and proposals, Touchpoints and Events. Each one links to its own page; none is copied into another list.
- **An account's page** links to its Organization, its Advising Requests, its Event sign-ups and its Review Sessions.
- **An Event's page** links to its sign-ups, and to its Review Event or Expo when it has one.
- Counts and "needs attention" badges are worked out in one place and shown in the menu, on Home and on the page itself, so they always agree.

### 3. Home: what needs you today

Home replaces the Dashboard's four stacked sections with three:

1. **Needs attention:** the review queue, Advising Requests, new Inquiries, Table Registrations and Reviewers waiting. Each card opens the filtered list.
2. **Coming up:** the next Events, Review Events and Advising appointments, plus your own Staff tasks that are due.
3. **Is everything working?** The feeds, email and updates, collapsed to one line when all are fine.

"Where things are" goes away, because the menu now shows it. "Edit the site" and "Recently changed" move to Site Content's overview, where they belong.

### 4. The look: the site's design system in the admin

The look is clean and minimal, built from `careers-industry/assets/css/tokens.css`, so the admin feels like the same product as the site:

- **Menu:** a "Careers & Industry" admin colour scheme (navy `--navy` sidebar, `--orange` marker on the current page), registered the WordPress way and set as the default for Administrators. People can still switch back in their profile.
- **Type:** Inter Tight (`--font-sans`) for everything, and Fraunces (`--font-display`) for page titles only.
- **Page header:** the same on every screen: title, one line on what the page is for, the main action as a button on the right, and the page's sub-navigation as a quiet underlined row (it replaces WordPress's grey tab strips).
- **Surfaces:** `--paper` background, white `--card` panels, 1px `--rule` hairlines, `--radius-sm` corners, `--space-N` spacing. No stripes, no heavy borders.
- **Tables:** roomy rows, a sticky header on long lists, status shown as pills (the colours already used for advising slots), and actions shown on the row.
- **Buttons:** navy primary, outline secondary, red only for deleting.
- **Focus and accessibility:** the site's 3px `--focus` ring, WCAG 2.2 AA contrast, and 44px targets on the event-day screens (check-in already does this).
- **Scope:** the new styles apply only to Careers & Industry screens (behind a body class). The block editor and WordPress's own screens keep their own look, so plugins and updates aren't affected.

This changes a standing rule in `docs/design.md` ("Staff screens use WordPress admin's own buttons, tabs and colours"). That file would be amended with a dated banner, as its decisions table expects.

## How it would be built

Four steps, each its own pull request with its tests and docs, so each can ship on its own:

1. **Navigation:** the new menus and submenus, feature settings moved next to their features, Team and access, and the redirects from every old address. The end-to-end specs that open admin addresses (about 32) are updated to the new addresses, and a test checks every old address still redirects.
2. **Admin design system:** the colour scheme, the tokens, and one shared stylesheet of page headers, cards, tables, pills, buttons and forms, applied to every Careers & Industry screen. The accessibility spec covers it (built as `07-admin-look.spec.js`).
3. **One Organizations list, and the linked record pages:** Organizations (merged), Contacts (merged), the account page and the links between records.
4. **Home:** the new Home page, and "Edit the site" moved to Site Content.

Each step is a minor release under the project's size rules, because each is a substantial change to the user interface.

## Step 2 as built

Built on 2026-12-14: `careers-industry-core/inc/admin-ui.php`, `assets/admin-ui.css` (the `--cic-*` names, with light and dark values), `assets/admin-scheme.css`, and `tests/e2e/specs/07-admin-look.spec.js`, which checks the scheme, the screens that get the design system, each person's mode and WCAG 2 AA on every Careers & Industry screen in both modes. `docs/design.md` records the decisions. Two deviations from the proposal above:

- **The main action has not moved to the right of the page header.** Screens keep their actions where they are. Revisit in steps 3 and 4, when Home and the record pages are redrawn.
- **The colour scheme is compiled, not written by hand.** `tools/admin-scheme/build.sh` compiles `tools/admin-scheme/colors.scss` against WordPress 7.2's own scheme Sass (`wp-admin/css/colors/_admin.scss`), and the result is committed. It must be rebuilt after a WordPress update that changes the admin colours.

## Step 3 as built

Built on 2026-12-14: `careers-industry-core/inc/admin-menu.php` (`cic_orgs_tabs()`, the header actions in `cic_hub()`), `inc/relationships/page.php` (`CIC_REL_APP_TABS`, `cic_rel_app_here()`), `inc/relationships/rest.php` (the reading routes for every Administrator), `assets/relationships.js` and `assets/relationships-panel.js`, the account page and the Event screen, with spec `43-relationships-page.spec.js` and the specs that open these screens. What was decided while building:

- **One list.** Organizations › Organizations is the Relationships app's list, for every Administrator. Without Manage relationships it is the plain list: name, listing, Members, jobs and proposals, and no Relationship, level, touchpoints, Contacts or tasks. GET `rel/index` and GET `rel/org/{id}` answer any Administrator and leave those fields out; every other route still needs Manage relationships.
- **The panel is the record's page.** Choosing an Organization opens its page in the app. Every Administrator sees its Members, Jobs and proposals, Events and Details; Manage relationships adds logging a touchpoint, Tasks, Touchpoints, Saved jobs, Notes, Knowledge pages and Contacts. Each row links to its own page: a Member to their account page, a submission to Jobs and proposals filtered to that Organization (`org=`), an Event to its screen.
- **Tabs are menu items.** Organizations, Contacts, My tasks, Jobs and proposals, Knowledge, Saved jobs, Import and export, Settings. Each is its own page load; the app reads which tab it is on once (`showTab`). The tabs other than Organizations, Jobs and proposals and Settings show only with Manage relationships.
- **Plan templates moved to Events**, as Events › Plan templates.
- **Contacts merged.** Organizations › Contacts is the app's Contacts list. The WordPress Contacts list redirects there for people with Manage relationships; anyone else gets WordPress's refusal. Its header holds Add Contact, Tags, and the Trash when it holds any.
- **Linked record pages.** The account page links to its Organization's page, its Contact, its Advising Requests, its Event sign-ups and its Review Sessions. The Organization's page links back to each Member's account page. An Event's Details box links to its sign-ups, with the count.
- **The main action.** `cic_hub()` takes each tab's actions and shows them as buttons next to the page title (WordPress's `page-title-action`), not on the far right: that is where WordPress screens put it, and where the post lists already have Add New. Organizations has Add Organization; Contacts has its three.
- **Old addresses redirect** through `cic_admin_moved()`: the old Relationships page and its tabs (Plan templates to Events), Accounts › Organizations and Jobs and proposals, and Settings › Relationships.

Gaps the tests found, fixed in the same step:

- Typing in a Knowledge page and then leaving through a menu tab lost the text silently, since tabs are page loads now. A `beforeunload` guard asks first.
- The Contacts list redirect sent people without Manage relationships to a page they can't use. It now redirects only with the permission.
- The notice listing Contacts newly connected by matching email, with the button to say staff have seen them, showed only on the WordPress table, which now redirects. It shows on Organizations › Contacts too.
- A Contact with near-match accounts waiting for staff to confirm had no sign on the merged Contacts list. It now has an "Account to confirm" chip.
- The Organization select on the Review queue and an account's page had no accessible name (found by `07-admin-look` with partner accounts waiting). It now has `aria-label="Organization"`.

## Step 4 as built

Built on 2026-12-15: `careers-industry-core/inc/admin-menu.php` (`cic_dashboard_page()`, `cic_home_attention()`, `cic_home_coming_rows()`, `cic_home_coming()`, `cic_home_tasks()`, `cic_dashboard_health()`, and on Site Content `cic_content_edit()` and `cic_content_recent()`), the Home styles in `assets/admin.css`, Home's help in `inc/admin-help.php`, and spec `51-home.spec.js`. What was decided while building:

- **Needs attention** has To review, Advising Requests and New Inquiries always, and Portfolio reviews and Table Registrations only while there is a Review Event coming up or a current Expo. Each card opens the list it counts.
- **Portfolio reviews keeps its name.** The proposal said "Reviewers waiting"; the card counts both Review Events that changed and Review Events with Reviewers waiting, so its line names both.
- **Table Registrations says what it counts:** "To confirm, or asking to withdraw", because its number is both.
- **The Event sign-ups card is gone**, and so is the table of the oldest entries in the review queue under the cards. Coming up shows each Event's people instead, and the To review card opens the queue.
- **Coming up** lists, earliest first and at most 8, the next Published Events (with how many people each has, and "Review Event" when it has one), the current Expo, and the Advising appointments confirmed for the next three weeks. Each opens its own screen.
- **My tasks** is its own section beside Coming up, not part of it, and only for people with Manage relationships: their open Staff tasks overdue or due in the next 7 days, each with a pill (red overdue, orange today, blue later). This is the first screen to use `.cic-pill`.
- **Is everything working?** is one line while the job board feed, the advising calendar, email and updates all work, and opens to the table. When one fails, the table shows at once.
- **People who can edit pages but are not Administrators** see only a line pointing them to Site Content, where their work is.
- **Site Content's overview** now has Edit the site and Recently changed. Its map card for the page-not-found page and the short messages is named "Site messages", because "Header & footer" was also the name of a different link (to the Site Editor) in Edit the site on the same screen.
- **The main action** still stays where WordPress puts it, as in step 3.

Gaps the tests found, fixed in the same step:

- The test route that deletes a test Event (`relp-force-delete`) could not delete a Published upcoming Event with sign-ups, since the delete guard refuses it, so a test Event was left behind. The route now deletes that Event's sign-ups first, and spec 51 checks the cleanup worked.
- An uncounted People cell said "Not counted" through `aria-label` on a plain `span`, which screen readers may not read. It is now screen-reader text.

## Decisions (answered 2026-12-14)

1. **Organizations without Manage relationships:** yes. The merged Organizations list is open to every Administrator; the relationship columns, Touchpoints and tasks show only to people with Manage relationships.
2. **WordPress's own menus:** the site publishes no posts and takes no comments, so the Posts and Comments menus are hidden. The rest stay below a divider.
3. **Dark mode in the admin:** offer both light and dark (step 2).
4. **Phones at events:** yes. Every redesigned screen works down to the 782px admin breakpoint, and the event-day screens (check-in, the Expo floor) work on a phone.
