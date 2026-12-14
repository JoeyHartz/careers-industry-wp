# careers-industry-core/inc/contact.php

The Start an inquiry form's back end. The address the form sends to, the private copy of each inquiry, the emails to Industry Relations and to the person who wrote, the Settings › Inquiries screen, and the daily clean-up of old inquiries.

The site has a Start an inquiry page, where employer partners, community partners and alumni write to Industry Relations. They pick a topic, like Recruiting or Career fair, and leave their name, email address and a message.

Page: `/codebase/careers-industry-core/inc/contact/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/contact.mdx`)

Documented: 8. With facts: 8.

## `cic_inquiry_defaults`

- Id: `careers-industry-core/inc/contact.php#cic_inquiry_defaults`
- Page: `/codebase/careers-industry-core/inc/contact/#fn-cic_inquiry_defaults` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/contact.mdx`)

The inquiry settings a site starts with, before staff save their own.

- Runs when:
  - filter `sanitize_option_cic_site`: the settings' cleaning callback, registered with `register_setting` on `admin_init`, falls back to these for a field the form didn't send
- Called by:
  - `careers-industry-core/inc/contact.php#cic_site_opts`
- Assumes:
  - PURE. `confirm_copy` is off by default: a copy of the message would let the form send any text to any address.
  - Empty `inquiry_to` means the site's `admin_email`, filled in by `cic_site_opts` and `cic_inquiry_recipients`.

## `cic_inquiry_confirm_fill`

- Id: `careers-industry-core/inc/contact.php#cic_inquiry_confirm_fill`
- Page: `/codebase/careers-industry-core/inc/contact/#fn-cic_inquiry_confirm_fill` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/contact.mdx`)

Fills in the placeholders of the confirmation email's subject or message. It leaves out a name or organization that looks like a link or an email address, or is too long to be a name.

- Runs when:
  - rest `POST /ci/v1/inquiry`: from the route callback, for the confirmation's subject and for its message
  - test `dev/checks.php`: the `inquiry confirmation` checks, which lift it and run it with made-up names
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - PURE.
  - `first_name` over 40 characters, `name` or `organization` over 80, or any of them holding `:`, `/`, `@`, a backslash, `www`, or a letter or digit followed by `.` and two or more letters, becomes `''`, and `, {placeholder}` (a comma, any spaces and the placeholder) is taken out of the wording. A name like `St.Clair` is left out too.
  - `topic` and `followup` are filled in unchecked: the route gives only a topic from `cic_interests` and the site's own follow-up time.
  - It hands back plain text and escapes nothing: the route escapes each paragraph of the message with `esc_html`, and passes the subject to `cic_mail` as it is.

Known quirks:

- **text-mismatch, open** (`inquiry-confirm-fill-help-names-only-links`, found audit 2026-12-13 fixes): The settings help says only a name or organization that looks like a link or an email address is left out of the confirmation, but `cic_inquiry_confirm_fill` also leaves out a first name over 40 characters, a name or organization over 80, and any with a dot between letters (`St.Clair`), and removes only a comma before the placeholder.

  So a template like "Hi {first_name}!" becomes "Hi !" when the name is left out; the default "Thanks, {first_name}." becomes "Thanks.".

  Evidence: careers-industry-core/inc/contact.php:30-48 (the limits, the pattern `~[:/@\\\\]|www|\w\.\p{L}{2,}~iu`, and `/,\s*\{key\}/`); the help text at contact.php:316.

## `cic_site_opts`

- Id: `careers-industry-core/inc/contact.php#cic_site_opts`
- Page: `/codebase/careers-industry-core/inc/contact/#fn-cic_site_opts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/contact.mdx`)

Reads the inquiry settings, with the defaults filling any gap and the site's admin email standing in for empty recipients.

- Runs when:
  - rest `POST /ci/v1/inquiry`: from the route callback, for the confirmation email's settings
  - cron `cic_cron_advising`: the anonymous function in this file that deletes old inquiries reads `retention`
- Calls:
  - `careers-industry-core/inc/contact.php#cic_inquiry_defaults`
- Called by:
  - `careers-industry-core/inc/contact.php#cic_inquiry_recipients`
  - `careers-industry-core/inc/contact.php#cic_inquiry_settings_form`
  - `careers-industry-core/inc/contact.php#cic_interest_map`
  - `careers-industry-core/inc/site-data.php#cic_site_data`
- Reads:
  - option `cic_site`: the inquiry settings; missing keys from `cic_inquiry_defaults`
  - option `admin_email`: only when `inquiry_to` is empty
- Assumes:
  - Despite its name, `cic_site` holds only the inquiry settings and the public contact email.

Known quirks:

- **question, open** (`site-opts-bust-before-save`, found batch 4 (rest of the plugin)): The cic_site cleaning callback clears the theme's 12-hour site data copy before WordPress saves the new settings. A page built by another request between the two can store the old topics, hints, follow-up time and public email for up to 12 hours.

  The window is very short, so this is unlikely on a quiet site. Clearing the copy on `update_option_cic_site` (after the save) instead of in the sanitize callback would close it.

  Evidence: careers-industry-core/inc/contact.php:249-251 (`cic_bust_site_data()` inside the `sanitize_callback`, which `update_option` runs before it writes); careers-industry-core/inc/site-data.php:121-146 (cic_site_data reads cic_site_opts and saves `cic_site_data` for 12 hours).

## `cic_interest_map`

- Id: `careers-industry-core/inc/contact.php#cic_interest_map`
- Page: `/codebase/careers-industry-core/inc/contact/#fn-cic_interest_map` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/contact.mdx`)

Turns the Topics setting into a list of topics, each with the hint shown under the message box.

- Calls:
  - `careers-industry-core/inc/contact.php#cic_site_opts`
- Called by:
  - `careers-industry-core/inc/contact.php#cic_interests`
  - `careers-industry-core/inc/site-data.php#cic_site_data`
- Reads:
  - option `cic_site`: `interests`, through `cic_site_opts`
- Assumes:
  - Each line is `Topic | hint`, split at the first `|`; blank lines are skipped and a repeated topic keeps the later hint.
  - Never empty: with no topic it gives `[ 'Other' => '' ]`.

## `cic_interests`

- Id: `careers-industry-core/inc/contact.php#cic_interests`
- Page: `/codebase/careers-industry-core/inc/contact/#fn-cic_interests` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/contact.mdx`)

The names of the topics, without their hints.

- Runs when:
  - rest `POST /ci/v1/inquiry`: from the route callback: a topic not in this list is saved as `Other`
- Calls:
  - `careers-industry-core/inc/contact.php#cic_interest_map`
- Called by:
  - `careers-industry-core/inc/site-data.php#cic_site_data`

## `cic_inquiry_allowed`

- Id: `careers-industry-core/inc/contact.php#cic_inquiry_allowed`
- Page: `/codebase/careers-industry-core/inc/contact/#fn-cic_inquiry_allowed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/contact.mdx`)

Says whether someone may send inquiries and see their own: everyone signed out, and every account except students and faculty.

- Runs when:
  - rest `POST /ci/v1/inquiry`: from the route callback, for whoever is sending: 403 when false
  - rest `POST /ci/v1/me/inquiry/followup`: from the route callback in `accounts/manage.php`: 404 when false
  - test `tests/e2e/specs/23-meetings.spec.js`: a student and a faculty member get 403 and no inquiries; signed out still gets 201
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_inquiries`
- Reads:
  - user-meta `wp_capabilities`: the account's roles, through `cic_user_kind`
- Assumes:
  - With no `$uid`, it asks about the signed-in account (0 when signed out, which is allowed).
  - Only `student` and `faculty` are refused; Administrators, partners, alumni, pending accounts and accounts with no role are allowed.
  - When the accounts code isn't loaded (`cic_user_kind` missing), everyone is allowed.

## `cic_inquiry_recipients`

- Id: `careers-industry-core/inc/contact.php#cic_inquiry_recipients`
- Page: `/codebase/careers-industry-core/inc/contact/#fn-cic_inquiry_recipients` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/contact.mdx`)

The email addresses inquiries go to, read from the "Send inquiries to" setting.

- Runs when:
  - rest `POST /ci/v1/inquiry`: from the route callback: the `inq_new` email's recipients, and the first one as the confirmation's Reply-To
  - rest `POST /ci/v1/me/inquiry/followup`: from the route callback in `accounts/manage.php`: the follow-up email's recipients
  - hook `all_admin_notices`: the "Sent to" note on the Inquiries list, from the anonymous function in this file
- Calls:
  - `careers-industry-core/inc/contact.php#cic_site_opts`
- Called by:
  - `careers-industry-core/inc/contact.php#cic_inquiry_settings_form`
- Reads:
  - option `cic_site`: `inquiry_to`, through `cic_site_opts`
  - option `admin_email`: when no valid address is left
- Assumes:
  - Splits at any run of spaces, line breaks, commas or semicolons and keeps only pieces `is_email` accepts.
  - Never empty: falls back to `admin_email`.

Known quirks:

- **question, open** (`inquiry-copy-save-unchecked`, found batch 4 (rest of the plugin)): The inquiry route never checks whether `wp_insert_post` saved the private copy. If saving fails, Industry Relations is still emailed and the visitor still gets 201, and no copy is kept, although the file says the copy is there in case an email goes missing.

  The route is an anonymous function, so this note sits on the recipients function it emails. Logging the failure, or passing `true` as `wp_insert_post`'s second argument and acting on the `WP_Error`, would make a lost copy visible.

  Evidence: careers-industry-core/inc/contact.php:162-172 (the result of `wp_insert_post` is ignored); contact.php:2-4 (the file comment: keeps a private copy "in case an email goes missing"); contact.php:184-197 and 220-228 (email and 201 follow either way).

## `cic_inquiry_settings_form`

- Id: `careers-industry-core/inc/contact.php#cic_inquiry_settings_form`
- Page: `/codebase/careers-industry-core/inc/contact/#fn-cic_inquiry_settings_form` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/contact.mdx`)

Draws Careers & Industry › Settings › Inquiries: where inquiries go, the topics, the confirmation email, and how long inquiries are kept.

- Runs when:
  - admin `Careers & Industry › Settings › Inquiries`: the `inquiries` tab listed in `cic_settings_hub`
- Calls:
  - `careers-industry-core/inc/contact.php#cic_site_opts`
  - `careers-industry-core/inc/contact.php#cic_inquiry_recipients`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_settings_hub`
- Reads:
  - user-meta `wp_capabilities`: `manage_options`, through `current_user_can`
  - option `cic_site`: through `cic_site_opts`
  - post `ci_inquiry`: the number of private inquiries, through `wp_count_posts`
- Sends:
  - output `HTML`: the settings form, posting to `options.php` in the settings group `cic_inquiries`
- Assumes:
  - Prints nothing for anyone without `manage_options`.
  - What is saved is decided by the `sanitize_callback` registered on `admin_init` in this file, not by this form.

Known quirks:

- **question, open** (`inquiry-cleanup-200-a-day`, found batch 4 (rest of the plugin)): The clean-up deletes at most 200 old inquiries a day. The settings screen says "Older inquiries are deleted automatically", but a backlog of more than 200 (for example after staff shorten "Keep inquiries for") takes several days to clear.

  The transient is set for a whole day even when a run found exactly 200, so the next 200 wait a day. Is the cap meant? If personal data must be gone by the stated time, the run could go again while it keeps finding 200. The note sits on the settings screen, whose help text makes the promise, because the clean-up is an anonymous function.

  Evidence: careers-industry-core/inc/contact.php:309-334 (`numberposts` 200, guarded by the one-day transient `cic_inq_purged`, set before the query); contact.php:290 (the help text). The hook `cic_cron_advising` runs every 5 minutes (careers-industry-core/careers-industry-core.php:100); the transient makes the clean-up daily.
- **comment-mismatch, open** (`inquiry-route-comment-old-sender-label`, found batch 4 (rest of the plugin)): A comment in the inquiry route says the confirmation comes from the "Personal emails come from" address. No setting has that name: the setting is "Emails come from" in Settings › Email, which is what this screen's own help text says.

  The code is right: cic_mail uses the option `cic_mail_from`. Only the comment uses an old label (the same old label is in comments in accounts/core.php and accounts/external.php). The route is an anonymous function, so this note sits on the settings screen, whose text names the real label.

  Evidence: careers-industry-core/inc/contact.php:198 (the comment) against contact.php:288 ("Sent from Settings › Email › Emails come from.") and careers-industry-core/inc/emails.php:316 (the label "Emails come from").
