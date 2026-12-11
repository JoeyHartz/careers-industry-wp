# careers-industry-core/inc/admin-menu.php

The staff menus. It adds the Careers & Industry and Site Content menus, puts their items in order, sends old addresses to their new place, shows tabbed screens, and draws the Dashboard and the Site Content overview.

When staff sign in to WordPress, the menu down the left side of the dashboard leads to every screen. This file builds the two menus the plugin adds, organized by job:

Page: `/codebase/careers-industry-core/inc/admin-menu/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Documented: 12. With facts: 12.

## `cic_admin_url`

- Id: `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_admin_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Makes the address of a plugin screen, with an optional tab and other settings: `cic_admin_url( 'cic-settings', 'email' )` gives `…/wp-admin/admin.php?page=cic-settings&tab=email`.

- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_page`
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_events`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_links`
  - `careers-industry-core/inc/accounts/reports.php#cic_accounts_reports`
  - `careers-industry-core/inc/admin-help.php#cic_help_tabs`
  - `careers-industry-core/inc/admin-menu.php#cic_advising_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_edit`
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_page`
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_settings_hub`
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
  - `careers-industry-core/inc/emails.php#cic_email_edit_page`
  - `careers-industry-core/inc/emails.php#cic_email_settings_page`
  - `careers-industry-core/inc/events/admin.php#cic_event_cancel_screen`
  - `careers-industry-core/inc/events/admin.php#cic_event_delete_screen`
  - `careers-industry-core/inc/events/admin.php#cic_event_details_box`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_url`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_areas_page`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_page`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_staff_alert`
- Assumes:
  - PURE apart from WordPress's `admin_url`. Gives `admin.php?page=<page>`, with `tab` only when one is given, then any other arguments.

## `cic_embed`

- Id: `careers-industry-core/inc/admin-menu.php#cic_embed`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_embed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Runs a screen that was written to stand on its own, catches what it prints, and takes off its outer box and its title, so it can sit inside a tab.

- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
- Assumes:
  - `$fn` is a function name or a closure that prints a stand-alone screen.
  - Only the first `<div class="wrap…">` becomes `cic-tabbody` (its other classes kept), and only the first `<h1>…</h1>` is removed.

## `cic_hub`

- Id: `careers-industry-core/inc/admin-menu.php#cic_hub`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_hub` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws a screen with tabs: its title, an optional sentence under it, any notice, the row of tabs, and the open tab's own screen under them.

- Calls:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_actions`
  - `careers-industry-core/inc/accounts/perms.php#cic_perms_actions`
  - `careers-industry-core/inc/accounts/convert.php#cic_convert_actions`
  - `careers-industry-core/inc/accounts/reports.php#cic_admins_actions`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/admin-menu.php#cic_embed`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_advising_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_events_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_reports_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_settings_hub`
- Reads:
  - request `$_GET[tab]`
  - request `$_GET[settings-updated]`: shows "Saved." after WordPress's settings form
  - other `settings errors`: `get_settings_errors()`: when one of type `error` is there, "Saved." is left out
  - user-meta `wp_capabilities`: `manage_options`, through `current_user_can`
- Sends:
  - output `HTML`: the heading, intro, notices (a handler's `WP_Error` as an error notice, any other message as a success one, and "Saved." after a settings save that left no error), tabs and the chosen tab's screen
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

Draws Careers & Industry › Advising: one tab, "Requests and open times", with the number of pending requests beside its label.

- Runs when:
  - admin `Careers & Industry › Advising`
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_adv_request`: private requests with `ci_status` = pending, counted
  - post-meta `ci_status`
- Sends:
  - output `HTML`

## `cic_events_hub`

- Id: `careers-industry-core/inc/admin-menu.php#cic_events_hub`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_events_hub` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Careers & Industry › Events, with four tabs: All events, Sign-ups and check-in, Portfolio reviews, and Illinois Design Expo.

- Runs when:
  - admin `Careers & Industry › Events`
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
  - `careers-industry-core/inc/events/admin.php#cic_events_admin_page`
  - `careers-industry-core/inc/accounts/admin.php#cic_signups_page`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_page`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_page`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `HTML`

## `cic_reports_hub`

- Id: `careers-industry-core/inc/admin-menu.php#cic_reports_hub`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_reports_hub` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Careers & Industry › Reports, with two tabs: Reports and the Activity log.

- Runs when:
  - admin `Careers & Industry › Reports`
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
  - `careers-industry-core/inc/accounts/reports.php#cic_accounts_reports`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_activity`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `HTML`

## `cic_settings_hub`

- Id: `careers-industry-core/inc/admin-menu.php#cic_settings_hub`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_settings_hub` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Careers & Industry › Settings, with a tab for each part of the site staff can change, and a Guides tab when the theme offers one.

- Runs when:
  - admin `Careers & Industry › Settings`
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`
  - `careers-industry-core/inc/accounts/perms.php#cic_accounts_perms`
  - `careers-industry-core/inc/relationships/admin.php#cic_rel_settings_page`
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
  - `careers-industry-core/inc/contact.php#cic_inquiry_settings_form`
  - `careers-industry-core/inc/emails.php#cic_email_settings_page`
  - `careers-industry-core/inc/analytics.php#cic_analytics_settings_form`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_areas_page`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_page`
  - `careers-industry-core/inc/jobs.php#cic_jobs_settings_page`
  - `careers-industry-core/inc/privacy.php#cic_privacy_settings`
  - `careers-industry/inc/guide-layout.php#ci_guide_settings_form`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `HTML`
- Assumes:
  - The Guides tab shows only when the theme defines `ci_guide_settings_form`.

Known quirks:

- **comment-mismatch, open** (`admin-menu-header-misses-tabs`, found batch 4 (rest of the plugin)): The file's header comment lists the Settings tabs without Analytics, Expertise Areas, Session Survey and Guides.

  The header's Settings line names accounts & sign-in, permissions, relationships, advising hours, inquiries, email, job board feed and personal data.

  Evidence: the header comment of careers-industry-core/inc/admin-menu.php ("Settings         accounts & sign-in · permissions · relationships") against the tabs in careers-industry-core/inc/admin-menu.php#cic_settings_hub ("'analytics'     => [ 'Analytics', 'cic_analytics_settings_form' ]", "'review-areas'  => [ 'Expertise Areas'", "+ $guides").

## `cic_dash_card`

- Id: `careers-industry-core/inc/admin-menu.php#cic_dash_card`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_dash_card` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Writes one card of the Dashboard's "Needs attention" row: a big number, a label, a short line under it, and a link.

- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_page`
- Assumes:
  - PURE apart from escaping. A card gets `is-due` only when `$n` is not 0 and `$due` is true.

## `cic_dashboard_page`

- Id: `careers-industry-core/inc/admin-menu.php#cic_dashboard_page`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_dashboard_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Careers & Industry › Dashboard: what needs attention, whether the feeds and email work, links to edit the site, and a map of where things are.

- Runs when:
  - admin `Careers & Industry › Dashboard`
- Calls:
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_queue`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_inquiries`
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_events`
  - `careers-industry-core/inc/inquiries-admin.php#cic_inq_new_count`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_dash`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_dash`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
  - `careers-industry-core/inc/admin-menu.php#cic_dash_card`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_edit`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `wp_capabilities`: `manage_options`, through `current_user_can`
- Sends:
  - output `HTML`: Needs attention cards and the oldest 6 waiting items (Administrators), health, Edit the site, and the Where things are map
- Assumes:
  - The Needs attention part shows only to Administrators and only when `cic_dash_queue` exists.
  - The Event sign-ups card counts the Events `cic_dash_events` hands back, at most 12, and calls them "upcoming events".
  - The Expo card's count is `cic_expo_dash()[need]`, which also counts requests to withdraw, but the card says "table registrations to confirm".

Known quirks:

- **text-mismatch, open** (`dashboard-cards-miscount`, found batch 4 (rest of the plugin)): Two Dashboard cards miscount: the Expo card says "table registrations to confirm" but also counts requests to withdraw, and the Event sign-ups card says "N upcoming events" where N is at most 12 Events that have sign-up records.

  Staff would read the Expo number as pending Table Registrations only. The sign-ups card's subtitle is neither all upcoming Events nor an uncapped count.

  Evidence: careers-industry-core/inc/admin-menu.php:334 uses $xp['need'], which careers-industry-core/inc/expo/admin.php:2135 sets to pending + withdraw_req. admin-menu.php:321 uses count( cic_dash_events() ); careers-industry-core/inc/accounts/dashboard.php:173 groups sign-up rows from 6 hours ago on with LIMIT 12.
- **text-mismatch, open** (`dashboard-settings-line-misses-tabs`, found batch 4 (rest of the plugin)): The Dashboard's "Where things are" Settings line lists only six Settings tabs, leaving out Relationships, Analytics, Expertise Areas, Session Survey, Personal data and Guides.

  The line predates the Relationships, Analytics, Portfolio review and privacy tabs.

  Evidence: careers-industry-core/inc/admin-menu.php#cic_dashboard_page ("Accounts and sign-in, permissions, advising hours, inquiries, email, job board feed.") against the tabs in careers-industry-core/inc/admin-menu.php#cic_settings_hub ('relationships', 'analytics', 'review-areas', 'review-survey', 'data', and 'guides' when the theme defines ci_guide_settings_form).

## `cic_dashboard_edit`

- Id: `careers-industry-core/inc/admin-menu.php#cic_dashboard_edit`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_dashboard_edit` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

The Dashboard's "Edit the site" part: a link to each public page's editor and to the site-wide wording, then a table of what was changed most recently.

- Calls:
  - `careers-industry-core/inc/collections.php#cic_fields`
  - `careers-industry-core/inc/emails.php#cic_email_saved`
  - `careers-industry-core/inc/emails.php#cic_email_defs`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_page`
- Reads:
  - option `ci_pages`: the site's page IDs by view
  - post `page, ci_role, ci_industry and the collections' post types`: the 8 most recently changed, published, draft or pending
  - post-meta `_edit_last`: who changed it last
  - option `cic_emails`: edited emails with when and by whom, through `cic_email_saved`
  - user-meta `wp_capabilities`: `edit_pages`, `edit_theme_options`, `manage_options`
  - other `users`: the display name of who changed each item (`get_userdata`)
- Sends:
  - output `HTML`: Edit the site links and the Recently changed table
- Assumes:
  - Prints nothing for anyone without `edit_pages`.
  - Skips the account, sign-in and join pages, and pages that are not published.

## `cic_content_page`

- Id: `careers-industry-core/inc/admin-menu.php#cic_content_page`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_content_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

Draws Site Content › Overview: links to the Pages, Menus and header and footer screens, and a table of the collections with how many of each are published and how many are Drafts.

- Runs when:
  - admin `Site Content › Overview`
- Calls:
  - `careers-industry-core/inc/accounts/org-move.php#cic_org_move_pending`
  - `careers-industry-core/inc/accounts/admin.php#cic_acct_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_portfolio, ci_pathway, ci_role, ci_industry`: published and draft counts (`wp_count_posts`)
  - other `ci_major terms`: how many (`wp_count_terms`)
  - user-meta `wp_capabilities`: `manage_options`
- Sends:
  - output `HTML`
- Assumes:
  - The Header & footer box shows only when the theme defines `ci_footer_page`.

Known quirks:

- **text-mismatch, open** (`site-content-card-says-header-footer`, found batch 5 (theme PHP)): Site Content's card that links to the theme's `ci-footer` screen is titled "Header & footer" and says "Header buttons, the footer, the page-not-found page and the site’s messages", but that screen is "Site messages" and edits only the page-not-found page and the messages; the header and footer are edited in the Site Editor.

  Evidence: careers-industry-core/inc/admin-menu.php:434-436; careers-industry/inc/site-text.php:217-219 (menu title "Site messages"), :263 (`<h1>Site messages</h1>`), :269 ("The header and footer are edited in the Site Editor"), :254-257 (`CI_SITEWIDE_TEXT` holds only `Not found` and `Messages`).

## `cic_dashboard_health`

- Id: `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`
- Page: `/codebase/careers-industry-core/inc/admin-menu/#fn-cic_dashboard_health` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-menu.mdx`)

The Dashboard's "Is everything working?" table: one line each for the job board feed, the advising calendar, email, and updates, each green or red with what it found.

- Calls:
  - `careers-industry-core/inc/jobs.php#cic_jobs_fetch`
  - `careers-industry-core/inc/advising.php#cic_adv_fetch`
  - `careers-industry-core/inc/helpers.php#cic_status_line`
  - `careers-industry-core/inc/admin.php#cic_smtp_ready`
  - `careers-industry-core/inc/updater.php#CI_GitHub_Updater::status`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_page`
- Reads:
  - option `cic_jobs_last_error`
  - option `cic_adv_log`
- Sends:
  - output `HTML`: the Is everything working? table
  - http `job board feed, advising calendar, GitHub releases`: through the functions it calls: the job feed and the calendar only when there is no young-enough last good copy and no failure in the last 5 minutes; GitHub when its saved release has run out; each waits up to 12 seconds
- Assumes:
  - Called only for Administrators, by `cic_dashboard_page`.

Known quirks:

- **performance, open** (`dashboard-health-waits-on-feeds`, found batch 4 (rest of the plugin)): Opening the Dashboard can wait on up to three outside requests, one after another, each with a 12-second timeout.

  Each is cached. The job feed and the calendar read synchronously only when there is no young-enough last good copy (cic_feed_copy) and no failure recorded in the last 5 minutes; otherwise they serve the copy and refresh in the background. GitHub is asked when its saved release has run out. In the worst case an Administrator's Dashboard can take over 30 seconds while slow feeds time out.

  Evidence: careers-industry-core/inc/admin-menu.php:464-465 call cic_jobs_fetch() and cic_adv_fetch(), which read their feeds with cic_http_get( …, 12 ) (jobs.php:76, advising.php:183); admin-menu.php:479 calls CI_GitHub_Updater::status(), whose release() uses wp_remote_get with a 12-second timeout (updater.php).
