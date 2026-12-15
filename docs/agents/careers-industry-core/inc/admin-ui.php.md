# careers-industry-core/inc/admin-ui.php

The look of the dashboard for staff. It gives Administrators the navy Careers & Industry color scheme, puts the site's design system on the Careers & Industry screens, and lets each person choose light, dark or their device's setting.

Page: `/codebase/careers-industry-core/inc/admin-ui/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-ui.mdx`)

Documented: 3. With facts: 3.

## `cic_ui_screen`

- Id: `careers-industry-core/inc/admin-ui.php#cic_ui_screen`
- Page: `/codebase/careers-industry-core/inc/admin-ui/#fn-cic_ui_screen` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-ui.mdx`)

Says whether a screen is a Careers & Industry screen, the kind that gets the site's design system, from the screen's details.

- Runs when:
  - test `dev/checks.php`: lifted out of the file and given a list of screens
- Called by:
  - `careers-industry-core/inc/admin-ui.php#cic_ui_here`
- Assumes:
  - A menu page's name decides alone: cic- (the plugin) or ci- (the theme's tools) gets the design system.
  - The block editor never gets it; neither does a screen other than a list, an edit screen or a category screen.
  - Pure: it reads nothing but its arguments.

## `cic_ui_here`

- Id: `careers-industry-core/inc/admin-ui.php#cic_ui_here`
- Page: `/codebase/careers-industry-core/inc/admin-ui/#fn-cic_ui_here` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-ui.mdx`)

Says whether the staff screen being drawn now is a Careers & Industry screen.

- Runs when:
  - filter `admin_body_class`: adds cic-ui
  - filter `language_attributes`: adds data-cic-ui and data-theme
  - hook `admin_enqueue_scripts`: priority 5: the fonts, tokens and admin-ui.css
- Calls:
  - `careers-industry-core/inc/admin-ui.php#cic_ui_screen`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$plugin_page`: the menu page's name, empty when there is none
  - other `get_current_screen()`: the screen's base, post type and whether it is the block editor
- Assumes:
  - With no screen yet, the answer is false.

## `cic_admin_mode`

- Id: `careers-industry-core/inc/admin-ui.php#cic_admin_mode`
- Page: `/codebase/careers-industry-core/inc/admin-ui/#fn-cic_admin_mode` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin-ui.mdx`)

Gives a person's choice for the Careers & Industry screens: `light`, `dark`, or `''` to match their device.

- Runs when:
  - filter `language_attributes`: the person signed in, for data-theme
  - hook `personal_options`: the profile being shown, to tick its radio button
  - test `dev/checks.php`: only light and dark are kept
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - user-meta `cic_admin_mode`
- Assumes:
  - Only light and dark are kept; anything else means match the device.
