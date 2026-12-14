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
- Calls:
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Its parts are named by the screens' `page` values: `cic-collections` (Home), `cic-accounts` (People), `cic-advising`, `cic-events`, `cic-reports`, `cic-settings`. A screen without a part, like `cic-orgs` or `cic-inquiries`, gets no Help tabs.
  - The Settings tab's sentence names the Settings tabs and where each feature's own settings are; it doesn't read `cic_settings_tabs`, so a new tab needs it changed by hand.
  - Home's tab calls the health table "Health" (the screen says "Is everything working?") and names only four of the Needs attention cards.
  - The "One person" tab says to open someone from "All accounts"; that tab of People is now called Accounts.
  - Falls back to `/site-calendar.ics` on the site when `cic_event_cal_url` is not defined.
  - `dev/checks.php` reads this file's text for what the Help says about the Webtools calendar.

Known quirks:

- **text-mismatch, open** (`help-dashboard-tab-names-health`, found batch 4 (rest of the plugin)): Home's Help tab calls the health table "Health", but Home heads it "Is everything working?", and its list of what Needs attention counts leaves out the Portfolio reviews and Illinois Design Expo cards.

  Staff looking for a "Health" section won't find one by that name.

  Evidence: careers-industry-core/inc/admin-help.php:15 (the Home part) against careers-industry-core/inc/admin-menu.php:666 (the heading) and admin-menu.php:518-540 (the cards, two of them conditional).
- **text-mismatch, open** (`help-one-person-says-all-accounts`, found admin redesign step 1 (2026-12-14)): The People help's "One person" tab says to open someone from "All accounts", but that tab is now called Accounts.

  In the admin redesign's step 1 the People tab and its menu item were renamed Accounts; the help kept the old name.

  Evidence: careers-industry-core/inc/admin-help.php:19 ("Open someone from <b>All accounts</b>") against careers-industry-core/inc/admin-menu.php:90 (`add_submenu_page( 'cic-accounts', 'Accounts', 'Accounts', …`).
