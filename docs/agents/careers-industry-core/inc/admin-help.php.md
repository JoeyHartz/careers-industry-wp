# careers-industry-core/inc/admin-help.php

The Help tab at the top right of each of the plugin's staff screens. It holds the help text for those screens, and adds the right panels when a screen opens.

Every staff screen in WordPress can have a Help button at its top right. Pressing it opens a panel with tabs of advice. This file writes that advice for the plugin's staff screens: what each screen is for, and how to do the common things there. Keeping the advice in the Help panel lets the forms themselves stay short.

Page: `/codebase/careers-industry-core/inc/admin-help/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-help.mdx`)

Documented: 1. With facts: 1.

## `cic_help_tabs`

- Id: `careers-industry-core/inc/admin-help.php#cic_help_tabs`
- Page: `/codebase/careers-industry-core/inc/admin-help/#fn-cic_help_tabs` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-help.mdx`)

Holds the help text for the plugin's screens: for each screen, a list of tab titles, each with its text written as HTML.

- Runs when:
  - hook `current_screen`: the anonymous function in this file calls it on every staff screen, then keeps the part for `$_GET[page]`
  - test `dev/checks.php`: the `application tracking` check that a help tab named Application tracking exists
  - test `dev/checks.php`: the `trends` check that a help tab named Trends exists
  - test `dev/checks.php`: the `bulk:` check that Partners › Organizations has a help tab, Organizations, that explains Bulk actions and the Trash
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Its parts are named by the screens' `page` values: `cic-collections` (Home), `cic-accounts` (Accounts), `cic-orgs` (Partners), `cic-advising`, `cic-events`, `cic-reports`, `cic-jobs`, `cic-pathways`, `cic-settings`. A screen without a part, like `cic-knowledge` or `cic-inquiries`, gets no Help tabs. A part shows on every tab of its screen, so Partners' Organizations tab shows on Contacts, Tasks and Settings too.
  - The Settings tab's sentence names the Settings tabs and where each feature's own settings are; it doesn't read `cic_settings_tabs`, so a new tab needs it changed by hand. The Jobs tabs name Jobs' tabs and Application tracking's and Trends' views the same way, without reading `cic_jobs_tabs`, and the Pathways tab names the Pathways screen's tabs and buttons in its own words.
  - Home's tab names the Needs attention cards and Home's sections in its own words; it doesn't read them, so a card or section added or renamed needs it changed by hand.
  - The "One person" tab says to open someone from All accounts, the Accounts tab that lists every account.
  - The Partners tab describes the Organizations list's Bulk actions, row actions and Trash in its own words; it doesn't read `relationships-bulk.js` or `bulk.php`, so a change there needs it changed by hand.
  - Falls back to `/site-calendar.ics` on the site when `cic_event_cal_url` is not defined.
  - `dev/checks.php` reads this file's text for what the Help says about the Webtools calendar.

Known quirks:

- **question, open** (`help-orgs-tab-on-every-partners-tab`, found bulk actions phase 1, docs close-out (2026-12-17)): The Partners Help tabs "Organizations" and "Contacts", about each list's Bulk actions and Trash, both show on every Partners tab: Organizations, Contacts, Tasks, Proposals, Import and export and Settings, also to an Administrator without Manage relationships, who can't open the Contacts list.

  The `current_screen` code picks the help by the address's `page` alone, and every Partners tab is `page=cic-orgs`. Staff on Tasks or Proposals read about the lists' checkboxes, and an Administrator without Manage relationships reads the Contacts tab about a list they can't open (the plan's builder ruled this acceptable in bulk actions phase 2, since the text names no record). Keying the part by `page` and `tab`, or by capability, would avoid it.

  Bulk actions phase 2 (2026-12-17) added the Contacts tab and gave the Contacts list its checkboxes, so the Contacts tab no longer reads only about a list it doesn't have; the rest still holds.

  Evidence: careers-industry-core/inc/admin-help.php (the `current_screen` closure reads only `$_GET['page']`; `cic_help_tabs()['cic-orgs']` with 'Organizations' and 'Contacts'), careers-industry-core/inc/admin-menu.php#cic_orgs_tabs (every tab under `cic-orgs`).
