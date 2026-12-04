# careers-industry-core/inc/admin.php

Three small jobs for the staff screens. It registers the "Emails come from" setting, loads the plugin's own styles and script on its screens, and answers whether a mail plugin is installed.

This file is small, and most of what it once held has moved to other files. Three things are left. It tells WordPress about one setting, the name and address emails come from. It loads the plugin's own CSS and JavaScript on the plugin's staff screens. And it holds `cic_smtp_ready`, which the Dashboard screen asks whether email is likely to arrive.

Page: `/codebase/careers-industry-core/inc/admin/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin.mdx`)

Documented: 2. With facts: 2.

## `cic_smtp_ready`

- Id: `careers-industry-core/inc/admin.php#cic_smtp_ready`
- Page: `/codebase/careers-industry-core/inc/admin/#fn-cic_smtp_ready` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin.mdx`)

Guesses whether a mail plugin is installed that sends the site's email through a proper mail server, so the Dashboard can warn staff when there isn't one.

- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`
- Reads:
  - global `$wp_filter`: whether anything has joined `phpmailer_init` (`has_action`)
  - other `wp_mail_smtp(), PostmanOptions, FLUENTMAIL, EasyWPSMTP`: whether a known mail plugin defined these names
- Assumes:
  - Any code joined to `phpmailer_init` counts as a mail plugin, whatever it does there.
  - `cic_mail` adds its own `phpmailer_init` code only while it sends, so it never makes this true on the Dashboard.

Known quirks:

- **question, open** (`smtp-ready-counts-any-phpmailer-hook`, found batch 4 (rest of the plugin)): `has_action( 'phpmailer_init' )` is true for any plugin that hooks `phpmailer_init` for any reason, so the Dashboard can say "An SMTP mailer is active" when no SMTP mailer is set up.

  The first four tests look for named mail plugins. The fifth counts any hook on `phpmailer_init`: a plugin that only logs mail or adds a header would make the Dashboard report working SMTP.

  Evidence: careers-industry-core/inc/admin.php:30; the Dashboard's Email line is built at careers-industry-core/inc/admin-menu.php:477. Nothing in this repository adds a lasting phpmailer_init hook (cic_mail adds and removes its own around each send).

## `cic_site_settings_page`

- Id: `careers-industry-core/inc/admin.php#cic_site_settings_page`
- Page: `/codebase/careers-industry-core/inc/admin/#fn-cic_site_settings_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/admin.mdx`)

An old name for the Settings › Email screen, which hands the work to `cic_email_settings_page` in `emails.php`.

- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_settings_page`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `HTML`: the whole Settings › Email screen, through `cic_email_settings_page`
- Assumes:
  - Nothing in the repository calls it: the Email tab of Settings calls `cic_email_settings_page` directly.

Known quirks:

- **dead-code, open** (`site-settings-page-never-called`, found batch 4 (rest of the plugin)): `cic_site_settings_page` is never called: the Settings › Email tab calls `cic_email_settings_page` directly.

  The comment above it (admin.php:33) says the screen moved to inc/emails.php in 1.20.0. The wrapper was left behind.

  Evidence: careers-industry-core/inc/admin.php:34-36 defines it; a grep of careers-industry, careers-industry-core, dev, tests and tools finds no caller. careers-industry-core/inc/admin-menu.php:293 maps the 'email' tab to 'cic_email_settings_page'.
