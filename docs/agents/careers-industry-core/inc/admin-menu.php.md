# careers-industry-core/inc/admin-menu.php

The staff menus. It adds one menu for each job (Home, Accounts, Partners, Knowledge, Jobs, Events, Advising, Inquiries, Site Content, Reports and Settings), puts them in order, marks where you are, sends old addresses to their new place, shows tabbed screens, and draws Home and the Site Content overview.

When staff sign in to WordPress, the menu down the left side of the dashboard leads to every screen. This file builds the plugin's menus, one for each job, in the order of the work:

Page: `/codebase/careers-industry-core/inc/admin-menu/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Documented: 36. With facts: 36.

## `cic_admin_url`

- Id: `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_admin_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Makes the address of a plugin screen, with an optional tab and other settings: `cic_admin_url( 'cic-settings', 'email' )` gives `…/wp-admin/admin.php?page=cic-settings&tab=email`.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_account_links`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_subs`
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_events`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_links`
  - `careers-industry-core/inc/accounts/reports.php#cic_accounts_reports`
  - `careers-industry-core/inc/admin-help.php#cic_help_tabs`
  - `careers-industry-core/inc/admin-menu.php#cic_contacts_table_moved`
  - `careers-industry-core/inc/admin-menu.php#cic_content_edit`
  - `careers-industry-core/inc/admin-menu.php#cic_content_page`
  - `careers-industry-core/inc/admin-menu.php#cic_content_recent`
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`
  - `careers-industry-core/inc/admin-menu.php#cic_home_attention_cards`
  - `careers-industry-core/inc/admin-menu.php#cic_home_coming`
  - `careers-industry-core/inc/admin-menu.php#cic_home_coming_rows`
  - `careers-industry-core/inc/admin-menu.php#cic_home_task_rows`
  - `careers-industry-core/inc/admin-menu.php#cic_hub_nav`
  - `careers-industry-core/inc/admin-menu.php#cic_org_admin_url`
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
  - `careers-industry-core/inc/emails.php#cic_email_edit_page`
  - `careers-industry-core/inc/emails.php#cic_email_settings_page`
  - `careers-industry-core/inc/events/admin.php#cic_event_cancel_screen`
  - `careers-industry-core/inc/events/admin.php#cic_event_delete_screen`
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
  - `careers-industry-core/inc/jobs-trends.php#cic_jobs_trends_page`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_admin_url`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_url`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_areas_page`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_page`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`
- Assumes:
  - PURE apart from WordPress's `admin_url`. Gives `admin.php?page=<page>`, with `tab` only when one is given, then any other arguments.

## `cic_org_admin_url`

- Id: `careers-industry-core/inc/admin-menu.php#cic_org_admin_url`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_org_admin_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Makes the address of an Organization's page: Organizations with `#org-` and its ID at the end, which opens its side panel.

- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_org_admin_link`
- Assumes:
  - PURE. The part after `#` opens the Organization's panel in the Relationships app; the address is not escaped.

## `cic_org_admin_link`

- Id: `careers-industry-core/inc/admin-menu.php#cic_org_admin_link`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_org_admin_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Writes a link to an Organization's page, with its name as the words. With no Organization, the name alone.

- Runs when:
  - test `tests/e2e/specs/43-relationships-page.spec.js`: an Organization's page and its Members' account pages link to each other
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_org_admin_url`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_one`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_subs`
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_list_page`
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
- Sends:
  - output `a link to the Organization's page`: returned, not printed; the name alone when the ID is 0

## `cic_menu_tab`

- Id: `careers-industry-core/inc/admin-menu.php#cic_menu_tab`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_menu_tab` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Makes the menu slug of a screen's tab: `cic_menu_tab( 'cic-events', 'signups' )` gives `admin.php?page=cic-events&tab=signups`.

- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_menu_current`
- Assumes:
  - PURE. Gives `admin.php?page=<page>&tab=<tab>` without the site's address, the form WordPress compares menu slugs in.

## `cic_menu_counts`

- Id: `careers-industry-core/inc/admin-menu.php#cic_menu_counts`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_menu_counts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Counts what the menu's red badges show: advising requests still pending, and accounts waiting for a decision. The counts are kept for a minute.

- Calls:
  - `careers-industry-core/inc/accounts/admin.php#cic_pending_count`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_advising_hub`
- Reads:
  - user-meta `wp_capabilities`: `manage_options`, through `current_user_can`
  - transient `cic_menu_counts`
  - post `ci_adv_request`: private requests with `ci_status` = pending, counted
  - post-meta `ci_status`
- Writes:
  - transient `cic_menu_counts`: the two counts, for one minute
- Assumes:
  - Anyone without `manage_options` gets `[ 0, 0 ]` and runs no query.
  - Nothing clears the transient when a count changes, so a badge can be up to a minute behind.

## `cic_menu_badge`

- Id: `careers-industry-core/inc/admin-menu.php#cic_menu_badge`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_menu_badge` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Writes a menu badge: a number in WordPress's own red bubble, or nothing when the number is 0.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. Gives an empty string for 0, otherwise the number in WordPress's `awaiting-mod` and `pending-count` spans, with a space in front.

## `cic_menu_current`

- Id: `careers-industry-core/inc/admin-menu.php#cic_menu_current`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_menu_current` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Tells WordPress which menu item to highlight: the open tab's own item, the item of the tab it sits under, Accounts for one account's page, Pathways on WordPress's own Pathway, Role Title and Industry screens, Contacts on WordPress's own Contact and Contact Tags screens, and Organizations on an Organization's.

- Runs when:
  - filter `submenu_file`
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_menu_tab`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `$_GET[page]`
  - request `$_GET[tab]`
  - request `$_GET[user]`: one account's page counts as the `all` tab
  - global `$submenu`
  - other `the current screen`: `get_current_screen()`: a Pathway's, Role Title's or Industry's screen highlights Pathways, the Contact Tags and Contact screens Contacts, an Organization's screen Organizations
- Assumes:
  - A tab in `CIC_TAB_UNDER` highlights the tab it sits under.
  - It answers its own slug only when the open menu has an item with it; otherwise WordPress's choice stays.

## `cic_admin_moved`

- Id: `careers-industry-core/inc/admin-menu.php#cic_admin_moved`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_admin_moved` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Says where an old staff address lives now: the page and tab it moved to, or nothing when it hasn't moved.

- Runs when:
  - test `dev/checks.php`: the `nav:` checks, one per moved address and for addresses that stay
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE. `*` stands for any tab of a page that moved whole.
  - A `*` entry whose tab is `null` keeps the address's own tab (the old Relationships tabs).
  - An empty tab in the answer means the screen's first tab.
  - The caller keeps the address's other arguments and redirects only on a GET.

## `cic_contacts_table_moved`

- Id: `careers-industry-core/inc/admin-menu.php#cic_contacts_table_moved`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_contacts_table_moved` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Sends someone with Manage relationships who opens WordPress's plain Contacts table to Partners › Contacts instead. With anything more in the address, like the Trash, the table stays.

- Runs when:
  - hook `load-edit.php`
  - test `dev/checks.php`: the `contacts screens:` check of the plain Contacts table
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `$_GET[post_type]`: redirects only when `post_type=ci_contact` is all the address holds
- Sends:
  - redirect `Partners › Contacts`: only for Manage relationships
- Assumes:
  - The Trash, a search or a message keeps WordPress's own table, so its Undo still works.

## `cic_embed`

- Id: `careers-industry-core/inc/admin-menu.php#cic_embed`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_embed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Runs a screen that was written to stand on its own, catches what it prints, and takes off its outer box and its title, so it can sit inside a tab.

- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
- Assumes:
  - `$fn` is a function name or a closure that prints a stand-alone screen.
  - Only the first `<div class="wrap…">` becomes `cic-tabbody` (its other classes kept), and only the first `<h1>…</h1>` is removed.

## `cic_hub_nav`

- Id: `careers-industry-core/inc/admin-menu.php#cic_hub_nav`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_hub_nav` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Writes the row of tabs of a tabbed screen, and a second, smaller row for tabs that sit under another tab. A screen with only one tab gets no row: the menu already names it.

- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
- Sends:
  - output `HTML`: returned, not printed: the main row of tabs (only when there is more than one) and the second row of tabs that sit `under` the open one
- Assumes:
  - Each tab is `[ label, screen ]`, optionally with `under` (the tab it sits under) or `sub` (its label in the second row).
  - Every label and link is escaped here.

## `cic_hub`

- Id: `careers-industry-core/inc/admin-menu.php#cic_hub`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_hub` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws a screen with tabs: its title, the open tab's buttons beside it, a sentence under it, any notice, the row of tabs, and the open tab's own screen under them.

- Calls:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`
  - `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`
  - `careers-industry-core/inc/admin-menu.php#cic_embed`
  - `careers-industry-core/inc/admin-menu.php#cic_hub_nav`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_advising_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_events_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_inquiries_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_jobs_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_knowledge_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_orgs_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_reports_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_settings_hub`
- Reads:
  - request `$_GET[tab]`
  - request `$_GET[settings-updated]`: shows "Saved." after WordPress's settings form
  - other `settings errors`: `get_settings_errors()`: when one of type `error` is there, "Saved." is left out
  - user-meta `wp_capabilities`: `manage_options`, through `current_user_can`
- Sends:
  - output `HTML`: the heading with the open tab's `actions` as buttons, the open tab's `intro` or the page's, notices (a handler's `WP_Error` as an error notice, any other message as a success one, and "Saved." after a settings save that left no error), the tab rows from `cic_hub_nav` and the chosen tab's screen
- Assumes:
  - Prints nothing for anyone without `manage_options`.
  - An unknown `tab` shows the first tab.
  - The four account handlers already ran on `admin_init` for any POST and redirected when one had a message, so here each finds nothing: on a GET it returns at once, and on a POST it runs a second time with nothing to say.

Known quirks:

- **dead-code, open** (`hub-account-handler-loop-unreachable`, found batch 4 (rest of the plugin)): The account-handler loop in `cic_hub` can never produce a message, so its notices (an error for a WP_Error, a success notice otherwise) never show; on a POST to a tabbed screen it only calls each handler a second time.

  On a GET each handler returns '' at once (its POST field is empty). On a POST, admin_init has already run them before the page draws; if any had a message the request redirected, so the second calls from `cic_hub` again find nothing. The notices that follow the loop are therefore unreachable from this path. (If any handler had a branch that did work and returned '', it would do that work twice; none of the current branches do.)

  Evidence: careers-industry-core/inc/admin-menu.php#cic_hub runs "foreach ( [ 'cic_accounts_actions', 'cic_perms_actions', 'cic_convert_actions', 'cic_admins_actions' ] as $f )"; the file's `admin_init` hook runs the same four on every POST from a `manage_options` user and calls `cic_flash_back` (redirect and exit, careers-industry-core/inc/helpers.php#cic_flash_back) whenever one returns a message or WP_Error.

## `cic_advising_hub`

- Id: `careers-industry-core/inc/admin-menu.php#cic_advising_hub`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_advising_hub` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Advising, with two tabs: Requests, with the number of pending requests beside its label, and Settings.

- Runs when:
  - admin `Advising`
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_menu_counts`
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `HTML`
- Assumes:
  - The Requests tab's count is the menu badge's, so it can be a minute old.

## `cic_events_hub`

- Id: `careers-industry-core/inc/admin-menu.php#cic_events_hub`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_events_hub` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Events, with four tabs (All events, Sign-ups and check-in, Portfolio reviews and Illinois Design Expo), two more under Portfolio reviews (Expertise Areas and Session Survey), and Plan templates for people with Manage relationships.

- Runs when:
  - admin `Events`
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_page`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_areas_page`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_page`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_page`
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/page.php#cic_rel_shell`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `HTML`

## `cic_orgs_tabs`

- Id: `careers-industry-core/inc/admin-menu.php#cic_orgs_tabs`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_orgs_tabs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Lists Partners' tabs for whoever is signed in, in the menu's order: Organizations, Contacts, Tasks, Proposals, Import and export, Settings. The relationship tabs are only for people with Manage relationships.

- Runs when:
  - test `dev/checks.php`: the `rel page:`, `relationships:` and `contacts screens:` checks of the tabs, their order and the Contacts buttons
  - test `tests/e2e/specs/43-relationships-page.spec.js`: every Administrator sees the Organizations list, with Trash ({n}) while the Trash holds any; Manage relationships adds Contacts and its other tabs, and Knowledge is not among them
  - test `tests/e2e/specs/57-bulk-actions.spec.js`: Trash ({n}) opens the Organizations in the Trash
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/page.php#cic_rel_shell`
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_page`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_orgs_hub`
- Reads:
  - request `$_GET[move]`: read when the Organizations tab is drawn: the move screen instead of the list
  - post `ci_org`: how many are in the Trash, through `wp_count_posts`, for the "Trash ({n})" button
  - post `ci_contact`: how many are in the Trash, through `wp_count_posts`
  - other `CIC_REL_APP_TABS`: the Relationships app's tabs and whether each needs Manage relationships
- Assumes:
  - The tab names are the old Relationships screen's, so its old addresses keep their tab.
  - Proposals and Settings name their screens as strings (`cic_accounts_subs`, `cic_rel_settings_page`), run later by `cic_embed`.
  - Knowledge is not a Partners tab: it has its own menu, drawn by `cic_knowledge_hub`.

## `cic_orgs_hub`

- Id: `careers-industry-core/inc/admin-menu.php#cic_orgs_hub`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_orgs_hub` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Partners: one list of every Organization, each opening its own page, and the other tabs of `cic_orgs_tabs`.

- Runs when:
  - admin `Partners`
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_orgs_tabs`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `HTML`

## `cic_knowledge_hub`

- Id: `careers-industry-core/inc/admin-menu.php#cic_knowledge_hub`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_knowledge_hub` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Knowledge, the staff's Knowledge pages, for people with Manage relationships only.

- Runs when:
  - admin `Knowledge`
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
  - `careers-industry-core/inc/relationships/page.php#cic_rel_shell`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_rel_manage`: Manage relationships, through `cic_rel_can`
- Sends:
  - output `HTML`
  - response `403 "Sorry, you are not allowed to access this page."`: `wp_die`, for anyone without Manage relationships
- Assumes:
  - The `admin_menu` code adds the Knowledge menu only for people with Manage relationships; this check covers a typed address.

## `cic_jobs_tabs`

- Id: `careers-industry-core/inc/admin-menu.php#cic_jobs_tabs`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_jobs_tabs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Lists Jobs' tabs for whoever is signed in: Active and Closed for every Administrator, Saved and New prospects for people with Manage relationships, then Application tracking, Trends and Settings, where the job board reads its postings, for every Administrator.

- Runs when:
  - test `dev/checks.php`: the `nav:` check that Jobs is Active and Closed, then Saved and New prospects only with Manage relationships, then Settings; the `jobs screens` check of the tab order; and the `application tracking` check that its tab is for every Administrator, before Settings; and the `trends` check that Trends is after Application tracking and before Settings
  - test `tests/e2e/specs/48-saved-jobs.spec.js`: the Jobs menu with the permission (Active, Closed, Saved, New prospects, Application tracking, Trends, Settings), and Active, Closed, Application tracking, Trends and Settings without it
  - test `tests/e2e/specs/06-admin.spec.js`: the plain Administrator's Jobs menu: Active, Closed, Application tracking, Trends and Settings, opening on Active
  - test `tests/e2e/specs/54-application-tracking.spec.js`: the Application tracking tab, before Trends and Settings
  - test `tests/e2e/specs/55-trends.spec.js`: the Trends tab, after Application tracking
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/page.php#cic_rel_shell`
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_active_page`
  - `careers-industry-core/inc/jobs-admin.php#cic_jobs_closed_page`
  - `careers-industry-core/inc/jobs-tracking.php#cic_jobs_tracking_page`
  - `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_jobs_hub`
- Reads:
  - user-meta `cic_rel_manage`: Manage relationships, through `cic_rel_can`
- Assumes:
  - It names the screen functions without calling them; the tab that opens is run by `cic_hub`.
  - Saved and New prospects are both the Relationships app's `saved` tab: `relationships.js` tells them apart by the address's `tab`.
  - Active is first, so the Jobs menu opens on it.

## `cic_jobs_hub`

- Id: `careers-industry-core/inc/admin-menu.php#cic_jobs_hub`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_jobs_hub` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Jobs, with the tabs `cic_jobs_tabs` lists: the jobs on the board and the ones that closed, what students saved, the employers who could become partners, what students are applying to, what the jobs ask for, when they're posted and what they pay, and the job board's settings.

- Runs when:
  - admin `Jobs`
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_jobs_tabs`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `HTML`

## `cic_inquiries_hub`

- Id: `careers-industry-core/inc/admin-menu.php#cic_inquiries_hub`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_inquiries_hub` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Inquiries › Settings, titled "Inquiry settings": where inquiries go, the topics, and the confirmation email.

- Runs when:
  - admin `Inquiries › Settings`
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
  - `careers-industry-core/inc/contact.php#cic_inquiry_settings_form`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `HTML`
- Assumes:
  - One tab, so no row of tabs is drawn.

## `cic_reports_hub`

- Id: `careers-industry-core/inc/admin-menu.php#cic_reports_hub`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_reports_hub` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Reports, with two tabs: Reports and the Activity log.

- Runs when:
  - admin `Reports`
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
  - `careers-industry-core/inc/accounts/reports.php#cic_accounts_reports`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_activity`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `HTML`

## `cic_settings_tabs`

- Id: `careers-industry-core/inc/admin-menu.php#cic_settings_tabs`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_settings_tabs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Lists the tabs of Settings: only what changes how the whole site works. It adds Guides at the end when the theme offers it.

- Calls:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`
  - `careers-industry-core/inc/admin-menu.php#cic_settings_team`
  - `careers-industry-core/inc/emails.php#cic_email_settings_page`
  - `careers-industry-core/inc/analytics.php#cic_analytics_settings_form`
  - `careers-industry-core/inc/privacy.php#cic_privacy_settings`
  - `careers-industry/inc/guide-layout.php#ci_guide_settings_form`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_settings_hub`
- Assumes:
  - The Guides tab is there only when the theme defines `ci_guide_settings_form`.
  - It names the screen functions without calling them; the tab that opens is run by `cic_hub`.

## `cic_settings_team`

- Id: `careers-industry-core/inc/admin-menu.php#cic_settings_team`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_settings_team` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Settings › Administration: who the Administrators are, then what each group of people may do.

- Runs when:
  - admin `Settings › Administration`
- Calls:
  - `careers-industry-core/inc/accounts/reports.php#cic_accounts_admins`
  - `careers-industry-core/inc/accounts/perms.php#cic_accounts_perms`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_settings_tabs`
- Sends:
  - output `HTML`: the Administrators, then the Permissions

## `cic_settings_hub`

- Id: `careers-industry-core/inc/admin-menu.php#cic_settings_hub`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_settings_hub` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Settings, with the tabs `cic_settings_tabs` lists, and a sentence saying where each feature's own settings are.

- Runs when:
  - admin `Settings`
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_settings_tabs`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `HTML`

## `cic_dash_card`

- Id: `careers-industry-core/inc/admin-menu.php#cic_dash_card`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_dash_card` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Writes one card of Home's "Needs attention" row: a big number, a label, a short line under it, and a link.

- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_home_attention`
- Assumes:
  - PURE apart from escaping. A card gets `is-due` only when `$n` is not 0 and `$due` is true.

## `cic_dashboard_page`

- Id: `careers-industry-core/inc/admin-menu.php#cic_dashboard_page`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_dashboard_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Home: what needs you today. For Administrators, Needs attention, Coming up beside My tasks, and Is everything working?; for anyone else, a link to Site Content.

- Runs when:
  - admin `Home`
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_home_attention`
  - `careers-industry-core/inc/admin-menu.php#cic_home_coming`
  - `careers-industry-core/inc/admin-menu.php#cic_home_tasks`
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `wp_capabilities`: `manage_options`, through `current_user_can`
- Sends:
  - output `HTML`: for Administrators: Needs attention, Coming up, My tasks (with Manage relationships) and Is everything working?; for anyone else, a link to Site Content
- Assumes:
  - Anyone who opens it has `edit_posts`: the menu item asks for it.

## `cic_home_attention_cards`

- Id: `careers-industry-core/inc/admin-menu.php#cic_home_attention_cards`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_home_attention_cards` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

The cards of Home's "Needs attention" as data: one for each list that waits for staff, with how many wait, a line under the number, and where it leads. Home and the account page's Overview both show these.

- Runs when:
  - rest `GET /ci/v1/me/admin`: from the route callback, given the `$queue` and `$advising` it read, for the `attention` key
- Calls:
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`
  - `careers-industry-core/inc/inquiries-admin.php#cic_inq_new_count`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_dash`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_dash`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_home_attention`
- Assumes:
  - Called only for Administrators: by `cic_home_attention` on Home, and by the `me/admin` route, which only Administrators may open.
  - `$queue` and `$adv`, when given, are what `cic_dash_queue` and `cic_dash_advising` hand back.
  - The Table Registrations card's count is `cic_expo_dash()[need]`: those to confirm and the requests to withdraw, as its line says.

## `cic_home_attention`

- Id: `careers-industry-core/inc/admin-menu.php#cic_home_attention`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_home_attention` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Home's "Needs attention": draws each card of cic_home_attention_cards, with how many wait, each card opening its list.

- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_home_attention_cards`
  - `careers-industry-core/inc/admin-menu.php#cic_dash_card`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_page`
- Sends:
  - output `HTML`: the Needs attention heading and its cards
- Assumes:
  - Called only for Administrators, by `cic_dashboard_page`.

## `cic_home_coming_rows`

- Id: `careers-industry-core/inc/admin-menu.php#cic_home_coming_rows`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_home_coming_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

What Home's "Coming up" lists: the next Events, the current Expo and the Advising appointments of the next three weeks, earliest first, each with its day and time already written. The account page's Overview lists the same rows.

- Runs when:
  - rest `GET /ci/v1/me/admin`: from the route callback, with 8 and the `$advising` it read, for `coming.rows`
- Calls:
  - `careers-industry-core/inc/events/store.php#cic_events_query`
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/store.php#cic_event_people`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_current`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_home_coming`
- Reads:
  - post `ci_event`: the next `$max` Published Events not yet over and not Cancelled
- Assumes:
  - Each source is cut to `$max` before they are merged, so the merged list is the earliest `$max` of them.
  - `$adv`, when given, is what `cic_dash_advising` hands back.

## `cic_home_coming`

- Id: `careers-industry-core/inc/admin-menu.php#cic_home_coming`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_home_coming` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Home's "Coming up" table: when, what and how many people, for each row of cic_home_coming_rows, each opening its own screen.

- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_home_coming_rows`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_page`
- Sends:
  - output `HTML`: the Coming up table, or a line saying nothing is coming up

## `cic_home_task_rows`

- Id: `careers-industry-core/inc/admin-menu.php#cic_home_task_rows`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_home_task_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Home's "My tasks" as data: your open Staff tasks that are overdue or due in the next 7 days, soonest first, each with when it is due, how urgent, and a link to it on Partners › Tasks. The account page's Overview lists the same tasks.

- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_list`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_due_line`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_task_rows_decoded`
  - `careers-industry-core/inc/admin-menu.php#cic_home_tasks`
- Reads:
  - post `ci_task`: the signed-in person's open Staff tasks, through `cic_task_list`
- Assumes:
  - The caller has checked the person has Manage relationships: `cic_dashboard_page` and the `me/admin` route call it only when `cic_rel_can()` says so.

## `cic_home_tasks`

- Id: `careers-industry-core/inc/admin-menu.php#cic_home_tasks`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_home_tasks` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Home's "My tasks": draws the tasks of cic_home_task_rows as a table, each with a colored pill saying when it is due.

- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_home_task_rows`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_page`
- Sends:
  - output `HTML`: at most 6 tasks with a due pill, and a link to Partners › Tasks
- Assumes:
  - Called only for people with Manage relationships, by `cic_dashboard_page`.

## `cic_content_page`

- Id: `careers-industry-core/inc/admin-menu.php#cic_content_page`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_content_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Site Content › Overview: links to the Pages, Menus and Site messages screens, Edit the site, a table of the collections with how many of each are published and how many are Drafts, and Recently changed.

- Runs when:
  - admin `Site Content › Overview`
- Calls:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_pending`
  - `careers-industry-core/inc/pathways-admin.php#cic_pw_admin_url`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/admin-menu.php#cic_content_edit`
  - `careers-industry-core/inc/admin-menu.php#cic_content_recent`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_portfolio, ci_pathway, ci_role, ci_industry`: published and draft counts (`wp_count_posts`)
  - other `ci_major terms`: how many (`wp_count_terms`)
  - user-meta `wp_capabilities`: `manage_options`
- Sends:
  - output `HTML`
- Assumes:
  - The Header & footer box shows only when the theme defines `ci_footer_page`.

## `cic_content_edit`

- Id: `careers-industry-core/inc/admin-menu.php#cic_content_edit`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_content_edit` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Site Content's "Edit the site": a link to each public page's editor, and to the site-wide wording and the emails.

- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_content_page`
- Reads:
  - option `ci_pages`: the site's page IDs by view
  - user-meta `wp_capabilities`: `edit_pages`, `edit_theme_options`, `manage_options`
- Sends:
  - output `HTML`: the Edit the site heading and links
- Assumes:
  - Prints nothing for anyone without `edit_pages`.
  - Skips the account, sign-in and join pages, and pages that are not published.

## `cic_content_recent`

- Id: `careers-industry-core/inc/admin-menu.php#cic_content_recent`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_content_recent` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Site Content's "Recently changed": the 8 latest changes to pages, the collections and the emails, newest first, with who made each.

- Calls:
  - `careers-industry-core/inc/collections.php#cic_fields`
  - `careers-industry-core/inc/emails.php#cic_email_saved`
  - `careers-industry-core/inc/emails.php#cic_email_defs`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_content_page`
- Reads:
  - post `page, ci_role, ci_industry and the collections' post types`: the 8 most recently changed, published, draft or pending
  - post-meta `_edit_last`: who changed it last
  - option `cic_emails`: edited emails with when and by whom, through `cic_email_saved`
  - user-meta `wp_capabilities`: `edit_pages`, `manage_options`
  - other `users`: the display name of who changed each item (`get_userdata`)
- Sends:
  - output `HTML`: the Recently changed table, when anything was changed
- Assumes:
  - Prints nothing for anyone without `edit_pages`.

## `cic_dashboard_health`

- Id: `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_dashboard_health` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Home's "Is everything working?": the job board's jobs, the advising calendar, email and updates. One line while all of them work, which opens to the table; the table itself, each line green or red with what it found, when any doesn't.

- Calls:
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_state`
  - `careers-industry-core/inc/jobs-store.php#cic_jobs_active`
  - `careers-industry-core/inc/advising.php#cic_adv_fetch`
  - `careers-industry-core/inc/helpers.php#cic_status_line`
  - `careers-industry-core/inc/admin.php#cic_smtp_ready`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::status`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_page`
- Reads:
  - option `cic_jobs_last_error`: through `cic_jobs_state`
  - option `cic_jobs_import`: through `cic_jobs_state`
  - post `ci_job`: the Active records not hidden, through `cic_jobs_active`
  - option `cic_adv_log`
- Sends:
  - output `HTML`: the Is everything working? heading, then the table of the checks, or, when every check works, one line that opens to it
  - http `job board feed, advising calendar, GitHub releases`: through the functions it calls: the job feed only on a site with no import yet (the first import), the calendar only when there is no young-enough last good copy and no failure in the last 5 minutes; GitHub when its saved release has run out; each waits up to 12 seconds
- Assumes:
  - Called only for Administrators, by `cic_dashboard_page`.

Known quirks:

- **performance, open** (`dashboard-health-waits-on-feeds`, found batch 4 (rest of the plugin)): Opening Home can wait on outside requests, one after another, each with a 12-second timeout: the advising calendar and GitHub's releases, and the job feed only on a site that has never imported it.

  Each is cached. Since IA phase 4 (2026-12-15) the job feed row reads the stored jobs (cic_jobs_active, cic_jobs_state), which fetch the feed only for the first import, on a site that has none yet. The calendar reads synchronously only when there is no young-enough last good copy (cic_feed_copy) and no failure recorded in the last 5 minutes; otherwise it serves the copy and refreshes in the background. GitHub is asked when its saved release has run out. So an Administrator's Home normally waits on two outside requests at most, and on a site that has never imported the feed, three, which can take over 30 seconds while slow feeds time out.

  Evidence: careers-industry-core/inc/admin-menu.php#cic_dashboard_health (lines 3-6) calls cic_jobs_state(), cic_jobs_active() (whose cic_jobs_first_import() calls cic_jobs_fetch() only while the option cic_jobs_import is unset, jobs-store.php) and cic_adv_fetch(), which reads its feed with cic_http_get( …, 12 ) (advising.php); its line 18 calls CI_GitHub_Updater::status(), whose release() uses wp_remote_get with a 12-second timeout (updater.php).
