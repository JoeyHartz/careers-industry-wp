# careers-industry-core/inc/advising.php

The last part of advising.php. The rules that clean the settings when they are saved, the screen's buttons, and the screen itself, with its two-week grid, its list of requests and its settings form.

Page: `/codebase/careers-industry-core/inc/advising/admin-screen/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/admin-screen.mdx`)

Documented: 45. With facts: 45.

## `cic_adv_admin_page`

- Id: `careers-industry-core/inc/advising.php#cic_adv_admin_page`
- Page: `/codebase/careers-industry-core/inc/advising/admin-screen/#fn-cic_adv_admin_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/admin-screen.mdx`)

Draws the Advising screen: the next days as a grid of times, the list of requests with their buttons, the settings form, or all of them.

- Runs when:
  - test `tests/e2e/specs/11-admin-workflow.spec.js`: advising requests can be filtered and searched; weekly hours with time pickers
- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_expire_pending_throttled`
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/advising.php#cic_adv_slots`
  - `careers-industry-core/inc/advising.php#cic_adv_tz`
  - `careers-industry-core/inc/advising.php#cic_adv_org`
  - `careers-industry-core/inc/advising.php#cic_adv_self`
  - `careers-industry-core/inc/admin-menu.php#cic_admin_url`
  - `careers-industry-core/inc/helpers.php#cic_list_q`
  - `careers-industry-core/inc/helpers.php#cic_list_search`
  - `careers-industry-core/inc/helpers.php#cic_list_pager`
  - `careers-industry-core/inc/advising.php#cic_adv_req`
  - `careers-industry-core/inc/advising.php#cic_adv_is_meeting`
  - `careers-industry-core/inc/helpers.php#cic_status_line`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_advising_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_settings_hub`
- Reads:
  - option `cic_adv_log`
  - request `show`: the list filter
  - request `paged`: through `cic_list_q`
  - request `s`: the search, through `cic_list_q`
  - post `ci_adv_request`: 25 a page, by `ci_start`
  - post-meta `ci_start`
  - post-meta `ci_status`
  - post-meta `ci_name`
  - post-meta `ci_email`
  - option `cic_adv`: through `cic_adv_opts`
- Writes:
  - dom `.cic-hours-text`: the inline script hides each day's box and builds `.cic-hours-grid` time pickers that write back to it
- Sends:
  - output `the Advising screen`: `requests`: grid and list; `settings`: the form and the two buttons; '' both
- Assumes:
  - Only `manage_options` users see anything.
  - The "Optional note to them" box is offered beside Confirm, but a confirm's note is saved to `ci_reply` and never emailed.

Known quirks:

- **text-mismatch, open** (`adv-screen-names-wrong-sender`, found batch 4 (rest of the plugin)): The Advising screen says emails and invites come from the cic_adv_org() address, and Settings › Advising says the mail relay must be allowed to send as "Invites come from". But the From header of advising emails comes only from Settings › Email (`cic_mail_from`). cic_adv_org() is used only for the ORGANIZER line inside the calendar file.

  When Settings › Advising › Invites come from differs from Settings › Email › Emails come from, the email's sender and the invite's organizer differ, and the screen's claim is wrong. The same happens when Settings › Email is empty: cic_adv_org then falls back to the adviser's notify address, and the mail goes out from WordPress's default sender.

  Evidence: advising.php:1676-1677 ("Emails and invites come from <b>name <email></b>"), :1876 ("Your mail relay must be allowed to send as this address"); :777-784 cic_adv_org; :1062-1096 cic_adv_mail_confirmed passes only ical, ical_method and reply_to to cic_email (no 'from'); helpers.php:133-151 cic_mail sets From from get_option('cic_mail_from') unless $args['from'] is given.
- **bug, open** (`adv-confirm-note-never-sent`, found batch 4 (rest of the plugin)): The requests list shows an "Optional note to them" box beside Confirm + send invite. A note given when confirming is saved to `ci_reply` but never sent: the confirmed emails have no {reply} placeholder, and cic_adv_mail_confirmed passes none.

  Decline and Cancel do send the note (cic_adv_mail_declined and cic_adv_mail_cancelled use `cic_email_note( $r['reply'] )`).

  Evidence: advising.php:1780-1783 (one form with the reply box and the Confirm/Decline buttons); :1613 passes reply to cic_adv_set_status; :680-682 saves ci_reply; :989 the adv_confirmed_student body has no {reply}; :1062-1073 cic_adv_mail_confirmed's vars are mail_vars + join + cancel_url only.

## `cic_adv_details_html`

- Id: `careers-industry-core/inc/advising.php#cic_adv_details_html`
- Page: `/codebase/careers-industry-core/inc/advising/emails/#fn-cic_adv_details_html` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/emails.mdx`)

Builds the table of an appointment's details, as HTML: when, who, topic, format and notes, with each label in small orange capitals.

- Runs when:
  - hook `template_redirect`: the email links' pages, from the anonymous function in this file
  - admin `admin_init: Send me a test invite (`cic_adv_test`)`: from the anonymous function in this file that answers the Advising screen's buttons
- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_is_meeting`
  - `careers-industry-core/inc/advising.php#cic_adv_when`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_mail_vars`
  - `careers-industry-core/inc/advising.php#cic_adv_sample_details`
  - `careers-industry-core/inc/advising.php#cic_mtg_sample_details`
- Assumes:
  - Every value is escaped with `esc_html`; empty rows are skipped.

## `cic_adv_sample_details`

- Id: `careers-industry-core/inc/advising.php#cic_adv_sample_details`
- Page: `/codebase/careers-industry-core/inc/advising/emails/#fn-cic_adv_sample_details` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/emails.mdx`)

Builds a details table for a made-up student, for the preview of the advising emails on Settings › Email.

- Runs when:
  - admin `Settings › Email: an advising email's preview`: called by name, as the `details` sample of each `adv_` definition, from `cic_email_sample_vars` in `careers-industry-core/inc/emails.php`
- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_block`
  - `careers-industry-core/inc/advising.php#cic_adv_details_html`
- Called by:
  - `careers-industry-core/inc/emails.php#cic_email_sample_vars`
- Assumes:
  - Called by name as the `details` sample of each `adv_` email, only for previews.
  - `strtotime( 'next tuesday 9:00' )` is read in PHP's zone (UTC under WordPress), so the preview shows about 3 or 4 am Central.

Known quirks:

- **bug, open** (`adv-email-preview-time-in-utc`, found batch 4 (rest of the plugin)): The email previews' details table is built from `strtotime( 'next tuesday 9:00' )`, which WordPress reads in UTC. So the preview's When row shows about 3 or 4 am Central, while the sample {when} text says 9 am. cic_mtg_sample_details does the same.

  WordPress sets PHP's default time zone to UTC (wp-settings.php), and cic_adv_when formats in the advising zone (America/Chicago by default). This affects only the preview: real emails use the request's real start.

  Evidence: advising.php:876 and :1285 `strtotime( 'next tuesday 9:00', time() )`; :507-510 cic_adv_when uses cic_adv_tz(); the sample 'when' => 'Tuesday, December 1, 9 am–9:30 am (Central)' at :928 and elsewhere.
- **comment-mismatch, open** (`adv-mail-vars-docblock-misplaced`, found batch 4 (rest of the plugin)): Two docblocks are stacked above cic_adv_sample_details. The first, "Placeholders every advising email can use.", describes cic_adv_mail_vars, which follows with no docblock of its own.

  Evidence: advising.php:873-874 two /** */ lines before function cic_adv_sample_details at :875; :893 function cic_adv_mail_vars.

## `cic_adv_mail_vars`

- Id: `careers-industry-core/inc/advising.php#cic_adv_mail_vars`
- Page: `/codebase/careers-industry-core/inc/advising/emails/#fn-cic_adv_mail_vars` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/emails.mdx`)

Fills in the placeholders every advising email can use: the person's name and first name, the adviser, the time three ways, and the details table.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_tz`
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/advising.php#cic_adv_when`
  - `careers-industry-core/inc/emails.php#cic_email_block`
  - `careers-industry-core/inc/advising.php#cic_adv_details_html`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_mail_cancelled`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_confirmed`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_declined`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_expired`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_new`

## `cic_adv_mail_new`

- Id: `careers-industry-core/inc/advising.php#cic_adv_mail_new`
- Page: `/codebase/careers-industry-core/inc/advising/emails/#fn-cic_adv_mail_new` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/emails.mdx`)

Sends the two emails for a new request: to the adviser, with Confirm and Decline buttons, and to the person who booked, saying it isn't confirmed yet.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_req`
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_vars`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/advising.php#cic_adv_ek`
  - `careers-industry-core/inc/advising.php#cic_adv_link`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_create`
- Sends:
  - email `adv_new_adviser / mtg_new_adviser`: to `notify`, Reply-To the person, with Confirm and Decline links
  - email `adv_new_student / mtg_new_student`: to the person, with a Cancel link

## `cic_adv_mail_confirmed`

- Id: `careers-industry-core/inc/advising.php#cic_adv_mail_confirmed`
- Page: `/codebase/careers-industry-core/inc/advising/emails/#fn-cic_adv_mail_confirmed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/emails.mdx`)

Sends the invite once a request is confirmed: to the person who booked, and a copy to the adviser, either as an invitation or, when the adviser organizes, as an entry to add to their own calendar.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/advising.php#cic_adv_ics`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_vars`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/advising.php#cic_adv_ek`
  - `careers-industry-core/inc/emails.php#cic_email_block`
  - `careers-industry-core/inc/advising.php#cic_adv_link`
  - `careers-industry-core/inc/advising.php#cic_adv_self`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_set_status_locked`
- Sends:
  - email `adv_confirmed_student / mtg_confirmed_student`: with the REQUEST invite and a Cancel link
  - email `adv_confirmed_adviser_self / mtg_confirmed_adviser_self`: when `cic_adv_self()`: a PUBLISH copy
  - email `adv_confirmed_adviser / mtg_confirmed_adviser`: otherwise: the same REQUEST invite
- Assumes:
  - The adviser's note (`reply`) is not part of any confirmed email.

Known quirks:

- **text-mismatch, open** (`adv-confirm-page-says-accept-invite`, found batch 4 (rest of the plugin)): After the adviser confirms from the email link, the page says "Calendar invites are on their way to you and NAME. Accept yours so the time shows as busy". But when the adviser is the organizer (cic_adv_self), they get a PUBLISH "add to calendar" copy with nothing to accept.

  Evidence: advising.php:1500 (the template_redirect success message); :1074-1085 the cic_adv_self() branch sends adv_confirmed_adviser_self with ical_method PUBLISH; :834-839 a PUBLISH file gets no ATTENDEE lines.

## `cic_adv_mail_declined`

- Id: `careers-industry-core/inc/advising.php#cic_adv_mail_declined`
- Page: `/codebase/careers-industry-core/inc/advising/emails/#fn-cic_adv_mail_declined` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/emails.mdx`)

Tells the person the adviser can't meet at that time, with the adviser's note if they wrote one, and a button to pick another time.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_book_url`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/advising.php#cic_adv_ek`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_vars`
  - `careers-industry-core/inc/emails.php#cic_email_note`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_set_status_locked`
- Sends:
  - email `adv_declined / mtg_declined`: to the person only, with the note and the booking link (as `advising_url` and `booking_url`)

## `cic_adv_mail_expired`

- Id: `careers-industry-core/inc/advising.php#cic_adv_mail_expired`
- Page: `/codebase/careers-industry-core/inc/advising/emails/#fn-cic_adv_mail_expired` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/emails.mdx`)

Tells both people that nobody answered in time and the hold was released: the person, with a button to pick another time, and the adviser.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_book_url`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_vars`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/advising.php#cic_adv_ek`
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_set_status_locked`
- Sends:
  - email `adv_expired_student / mtg_expired_student`
  - email `adv_expired_adviser / mtg_expired_adviser`: to `notify`

## `cic_adv_mail_cancelled`

- Id: `careers-industry-core/inc/advising.php#cic_adv_mail_cancelled`
- Page: `/codebase/careers-industry-core/inc/advising/emails/#fn-cic_adv_mail_cancelled` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/emails.mdx`)

Tells both people an appointment or request is cancelled. If it was confirmed, the emails carry a calendar file that takes it out of their calendars.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/advising.php#cic_adv_ics`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_vars`
  - `careers-industry-core/inc/emails.php#cic_email`
  - `careers-industry-core/inc/advising.php#cic_adv_ek`
  - `careers-industry-core/inc/emails.php#cic_email_note`
  - `careers-industry-core/inc/advising.php#cic_adv_self`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_set_status_locked`
- Sends:
  - email `adv_cancelled_student / mtg_cancelled_student`: with a CANCEL file (seq + 1) when it was confirmed
  - email `adv_cancelled_adviser_self / mtg_cancelled_adviser_self`: when it was confirmed and `cic_adv_self()`; no file
  - email `adv_cancelled_adviser / mtg_cancelled_adviser`: otherwise; with the CANCEL file when it was confirmed

## `cic_mtg_sample_details`

- Id: `careers-industry-core/inc/advising.php#cic_mtg_sample_details`
- Page: `/codebase/careers-industry-core/inc/advising/emails/#fn-cic_mtg_sample_details` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/emails.mdx`)

Builds a details table for a made-up meeting, for the preview of the meeting emails on Settings › Email.

- Runs when:
  - admin `Settings › Email: a meeting email's preview`: called by name, as the `details` sample of each `mtg_` definition, from `cic_email_sample_vars` in `careers-industry-core/inc/emails.php`
- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_block`
  - `careers-industry-core/inc/advising.php#cic_adv_details_html`
- Called by:
  - `careers-industry-core/inc/emails.php#cic_email_sample_vars`
- Assumes:
  - Called by name as the `details` sample of each `mtg_` email, only for previews; the start is read in UTC as in `cic_adv_sample_details`.

Known quirks:

- **comment-mismatch, open** (`mtg-emails-comment-names-organization-placeholder`, found batch 4 (rest of the plugin)): The comment above the meetings' emails says their placeholders are the advising email's "plus {organization}". No {organization} placeholder is defined or filled in: the organization appears only as a row of the details table.

  Evidence: advising.php:1280-1283 comment; :893-904 cic_adv_mail_vars has no 'organization'; :1315-1319 the loop only renames advising_url to booking_url and rewrites the descriptions.

## `cic_ics_escape`

- Id: `careers-industry-core/inc/advising.php#cic_ics_escape`
- Page: `/codebase/careers-industry-core/inc/advising/invites/#fn-cic_ics_escape` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/invites.mdx`)

Makes text safe to put after a property's colon in a calendar file: line breaks become the two characters `\n`, and the characters that mean something in the file get a backslash in front.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_ics`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_entry`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_text`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_ics`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_ics`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`
- Assumes:
  - PURE. Every line break (CRLF, CR or LF) becomes the two characters `\n`; other control characters are removed; `\`, `;` and `,` get a backslash.

## `cic_ics_param`

- Id: `careers-industry-core/inc/advising.php#cic_ics_param`
- Page: `/codebase/careers-industry-core/inc/advising/invites/#fn-cic_ics_param` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/invites.mdx`)

Makes a name safe to put inside a property's settings, as in `CN="Ada Student"`. There, text is put in double quotes instead of escaped.

- Runs when:
  - test `dev/checks.php`: lifted and run through `cic_rev_ics`'s checks
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_ics`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_ics`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`
- Assumes:
  - PURE. Double quotes become single quotes and line breaks spaces, then the value is wrapped in double quotes.

## `cic_ics_fold`

- Id: `careers-industry-core/inc/advising.php#cic_ics_fold`
- Page: `/codebase/careers-industry-core/inc/advising/invites/#fn-cic_ics_fold` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/invites.mdx`)

Cuts a line longer than 74 bytes into pieces, each new piece on its own line starting with a space. Calendar files require it, and an app joins the pieces back.

- Runs when:
  - test `dev/checks.php`: lifted and run through the Site calendar's and `cic_rev_ics`'s checks
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_ics`
  - `careers-industry-core/inc/events/calendar.php#cic_event_cal_text`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_my_ics`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_ics`
  - `careers-industry-core/inc/reviews/notify.php#cic_rev_ics`
- Assumes:
  - PURE. The input is valid UTF-8: a run of 74 or more continuation bytes makes `$cut` reach 0 and the loop never ends.

Known quirks:

- **question, open** (`ics-fold-loops-on-invalid-utf8`, found batch 4 (rest of the plugin)): cic_ics_fold never ends if the 74 bytes after a line's first byte are all UTF-8 continuation bytes, which only invalid UTF-8 can have. $cut steps back to 0, nothing is consumed, and the while loop repeats for ever. Callers clean their text first; should the function guard itself?

  Evidence: advising.php:767-772 (while strlen > 74, step back while (ord & 0xC0) === 0x80 and $cut > 0, then substr( $line, $cut ) with $cut 0); events/calendar.php:20 comment: "no run of stray bytes can reach cic_ics_fold(), which steps back over them and would never end".

## `cic_adv_org`

- Id: `careers-industry-core/inc/advising.php#cic_adv_org`
- Page: `/codebase/careers-industry-core/inc/advising/invites/#fn-cic_adv_org` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/invites.mdx`)

Works out the organizer named in the invite: the address and name in Settings › Advising › Invites come from, or if empty, Settings › Email › Emails come from, or last, the adviser.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
  - `careers-industry-core/inc/advising.php#cic_adv_ics`
  - `careers-industry-core/inc/advising.php#cic_adv_self`
- Reads:
  - option `cic_adv`: `from_email`, `from_name`, `notify`, `adviser`
  - option `cic_mail_from`
- Assumes:
  - It names the invite's ORGANIZER only; the email's From header comes from `cic_mail_from` in `cic_mail`.

## `cic_adv_self`

- Id: `careers-industry-core/inc/advising.php#cic_adv_self`
- Page: `/codebase/careers-industry-core/inc/advising/invites/#fn-cic_adv_self` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/invites.mdx`)

Says whether the adviser is also the organizer: the organizer's address is the adviser's own.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_org`
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
  - `careers-industry-core/inc/advising.php#cic_adv_ics`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_cancelled`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_confirmed`

## `cic_adv_ics`

- Id: `careers-industry-core/inc/advising.php#cic_adv_ics`
- Page: `/codebase/careers-industry-core/inc/advising/invites/#fn-cic_adv_ics` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/invites.mdx`)

Writes the calendar file for one appointment: an invitation, a cancellation, or the adviser's own copy to add.

- Runs when:
  - admin `admin_init: Send me a test invite (`cic_adv_test`)`: from the anonymous function in this file that answers the Advising screen's buttons
- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/advising.php#cic_adv_org`
  - `careers-industry-core/inc/advising.php#cic_adv_is_meeting`
  - `careers-industry-core/inc/advising.php#cic_ics_escape`
  - `careers-industry-core/inc/advising.php#cic_ics_param`
  - `careers-industry-core/inc/advising.php#cic_adv_self`
  - `careers-industry-core/inc/advising.php#cic_ics_fold`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_mail_cancelled`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_confirmed`
- Reads:
  - option `cic_adv`: `vlink`, `room`, `adviser`, `notify`
- Assumes:
  - The UID is `advising-<id>-<created>@<host>`, so a CANCEL matches its REQUEST; callers raise `seq` for a cancellation.
  - Attendees are left out for PUBLISH; the adviser is an attendee only when `cic_adv_self()` is false.

## `cic_adv_fetch`

- Id: `careers-industry-core/inc/advising.php#cic_adv_fetch`
- Page: `/codebase/careers-industry-core/inc/advising/open-times/#fn-cic_adv_fetch` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/open-times.mdx`)

Gives the adviser's busy times for the coming days, from the published calendar. Outside the dashboard it never reads the calendar itself: it serves the last copy and asks for a fresh read in the background.

- Runs when:
  - cron `cic_adv_refresh`: a single event this function schedules; the anonymous function in this file calls it with `true`
  - cron `cic_cron_advising`: every 5 minutes (`cic_5min`), from the anonymous function in `careers-industry-core/careers-industry-core.php`, with `true`
  - admin `admin_init: Refresh calendar now (`cic_adv_refresh`)`: from the anonymous function in this file that answers the Advising screen's buttons
  - test `dev/checks.php`: reads its source: no feed read before the stale/`is_admin()` branch, and two `cic_feed_copy` reads
- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/helpers.php#cic_feed_copy`
  - `careers-industry-core/inc/helpers.php#cic_http_get`
  - `careers-industry-core/inc/ics.php#cic_ics_unsupported`
  - `careers-industry-core/inc/ics.php#cic_ics_parse`
  - `careers-industry-core/inc/ics.php#cic_ics_expand`
- Called by:
  - `careers-industry-core/careers-industry-core.php#cic_activate`
  - `careers-industry-core/inc/admin-menu.php#cic_dashboard_health`
  - `careers-industry-core/inc/advising.php#cic_adv_slots`
- Reads:
  - option `cic_adv`: `feed`, `window`, `cache`, `tz`
  - transient `cic_adv_<md5(feed|window)>`: the short copy of the busy times
  - option `cic_adv_stale`: the long copy, used up to `CIC_ADV_STALE_MAX` (6 hours)
  - transient `cic_adv_err`
- Writes:
  - transient `cic_adv_<md5(feed|window)>`: `cache` minutes (at least 2) after a good read; 3 minutes holding the long copy after a failed one; deleted when a read fails with no usable copy
  - option `cic_adv_stale`: `{ key, time, data }`, not autoloaded
  - transient `cic_adv_err`: the failure message for 5 minutes; deleted after a good read
  - option `cic_adv_log`: `{ time, ok, msg }` (and `bytes` on success), not autoloaded
  - other `cron event cic_adv_refresh`: `wp_schedule_single_event( time() )` when not forced and serving a copy or outside the dashboard
- Sends:
  - http `the adviser's published calendar (`feed`)`: `webcal://` turned into `https://`; 12-second timeout, through `cic_http_get`
- Assumes:
  - Not forced and outside wp-admin, it never reads the feed: it serves the copy (or a WP_Error) and schedules the background read.
  - A repeating entry whose rule `ics.php` can't follow makes the whole read count as failed.

## `cic_adv_ranges`

- Id: `careers-industry-core/inc/advising.php#cic_adv_ranges`
- Page: `/codebase/careers-industry-core/inc/advising/open-times/#fn-cic_adv_ranges` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/open-times.mdx`)

Reads one day's hours, written as text like `09:00-12:00, 13:00-16:00`, and turns them into pairs of minutes from midnight: `[[540, 720], [780, 960]]`.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_min`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_slots`
- Assumes:
  - PURE. A range that doesn't end after it starts (like `9-5` with no am/pm) is dropped silently.
  - The settings screen's time pickers repeat the same pattern in JavaScript inside `cic_adv_admin_page`.

## `cic_adv_min`

- Id: `careers-industry-core/inc/advising.php#cic_adv_min`
- Page: `/codebase/careers-industry-core/inc/advising/open-times/#fn-cic_adv_min` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/open-times.mdx`)

Turns an hour, minutes and an optional am or pm into minutes since midnight: 1pm is 780.

- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_ranges`
- Assumes:
  - PURE. Without am/pm the hour is read on a 24-hour clock; 12pm is noon and 12am midnight.

## `cic_adv_date_ok`

- Id: `careers-industry-core/inc/advising.php#cic_adv_date_ok`
- Page: `/codebase/careers-industry-core/inc/advising/open-times/#fn-cic_adv_date_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/open-times.mdx`)

Says whether text like `2026-11-25` is a real date. The pattern alone would let `2026-13-01` through, and reading that as a date throws an error.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
  - filter `sanitize_option_cic_adv`: the `cic_adv` settings' sanitize callback (anonymous function in this file, given to `register_setting` at `admin_init`), for each blocked-date line
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_blocked_dates`
- Assumes:
  - PURE. Exactly `YYYY-MM-DD` and a real calendar date (`checkdate`).

## `cic_adv_blocked_dates`

- Id: `careers-industry-core/inc/advising.php#cic_adv_blocked_dates`
- Page: `/codebase/careers-industry-core/inc/advising/open-times/#fn-cic_adv_blocked_dates` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/open-times.mdx`)

Reads the Blocked dates setting, one date or one range per line, and hands back every blocked day.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/advising.php#cic_adv_date_ok`
  - `careers-industry-core/inc/advising.php#cic_adv_tz`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_slots`
- Reads:
  - option `cic_adv`: `blocked`
- Assumes:
  - A line whose first or second date is impossible is skipped; a range adds at most 400 days.

## `cic_adv_holds`

- Id: `careers-industry-core/inc/advising.php#cic_adv_holds`
- Page: `/codebase/careers-industry-core/inc/advising/open-times/#fn-cic_adv_holds` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/open-times.mdx`)

Lists the requests that hold a time: pending and confirmed ones that start from a day ago on, leaving out pending ones past their release.

- Runs when:
  - test `dev/checks.php`: reads its source: a pending request past its release holds no slot
- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/advising.php#cic_adv_past_release`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_slots`
- Reads:
  - post `ci_adv_request`: private; `ci_status` pending or confirmed and `ci_start` from a day ago on
  - post-meta `ci_status`
  - post-meta `ci_start`
  - post-meta `ci_end`
  - post-meta `ci_created`
  - option `cic_adv`: `expiry`, `release`

## `cic_adv_slots`

- Id: `careers-industry-core/inc/advising.php#cic_adv_slots`
- Page: `/codebase/careers-industry-core/inc/advising/open-times/#fn-cic_adv_slots` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/open-times.mdx`)

Works out every time in the window, day by day, each with its status: open, busy, pending, confirmed, soon, full or blocked. It also says whether the calendar could be read.

- Runs when:
  - rest `POST /ci/v1/me/advising/move`: from the route callback in `careers-industry-core/inc/accounts/manage.php`
  - test `dev/checks.php`: reads its source: it never calls `cic_adv_expire_pending`
- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/advising.php#cic_adv_tz`
  - `careers-industry-core/inc/advising.php#cic_adv_fetch`
  - `careers-industry-core/inc/advising.php#cic_adv_holds`
  - `careers-industry-core/inc/advising.php#cic_adv_blocked_dates`
  - `careers-industry-core/inc/advising.php#cic_adv_ranges`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
  - `careers-industry-core/inc/advising.php#cic_adv_create_locked`
  - `careers-industry-core/inc/advising.php#cic_adv_public`
- Reads:
  - option `cic_adv`: `block`, `length`, `step`, `buffer`, `lead`, `window`, `hours`, `daily`
- Assumes:
  - Status precedence: blocked day, then inside the lead time (`soon`), then a hold's status, then `busy`, then `full`. A held time inside the lead time shows as `soon`.
  - With `$for_admin` false, blocked days are left out entirely.

Known quirks:

- **question, open** (`adv-grid-lead-time-hides-holds`, found batch 4 (rest of the plugin)): A time inside the lead time is marked 'soon' before holds are checked. So on the Advising screen's grid, a pending or confirmed appointment within the next `lead` hours (24 by default) shows as "Inside lead time", not Pending or Confirmed. Is that intended?

  Evidence: advising.php:371-380: blocked first, then `elseif ( $s < $earliest ) $status = 'soon'`, and the holds loop only in the else branch; :1663 the screen uses cic_adv_slots( true ); legend at :1683.

## `cic_adv_topics`

- Id: `careers-industry-core/inc/advising.php#cic_adv_topics`
- Page: `/codebase/careers-industry-core/inc/advising/open-times/#fn-cic_adv_topics` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/open-times.mdx`)

Gives the topics to pick from: career advising's, or for a meeting, the meeting topics.

- Runs when:
  - rest `POST /ci/v1/advising/request`: from the route callback, to check the topic sent
- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
- Called by:
  - `careers-industry-core/inc/accounts/rest.php#cic_me_data`
  - `careers-industry-core/inc/advising.php#cic_adv_public`
- Reads:
  - option `cic_adv`: `topics` or `mtopics`

## `cic_adv_formats`

- Id: `careers-industry-core/inc/advising.php#cic_adv_formats`
- Page: `/codebase/careers-industry-core/inc/advising/open-times/#fn-cic_adv_formats` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/open-times.mdx`)

Gives the ways to meet that the adviser offers: in person, virtual, or both.

- Runs when:
  - rest `POST /ci/v1/advising/request`: from the route callback, to check the format sent
- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_public`
- Reads:
  - option `cic_adv`: `in_person`, `room`, `virtual`
- Assumes:
  - With neither format ticked the list is empty and every booking fails the format check.

## `cic_adv_public`

- Id: `careers-industry-core/inc/advising.php#cic_adv_public`
- Page: `/codebase/careers-industry-core/inc/advising/open-times/#fn-cic_adv_public` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/open-times.mdx`)

Builds what the booking page is sent: only the open times, plus the topics, formats and rules the page needs. Busy, held and too-soon times never leave the server.

- Runs when:
  - rest `GET /ci/v1/advising`: from the route callback; `?type=meeting` for the meeting topics
  - test `dev/checks.php`: reads its source: no day is sent while `feed_ok` is false
  - test `tests/e2e/specs/01-public.spec.js`: the job feed, the Events and advising times come through
- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/advising.php#cic_adv_slots`
  - `careers-industry-core/inc/advising.php#cic_adv_can_book`
  - `careers-industry-core/inc/advising.php#cic_adv_topics`
  - `careers-industry-core/inc/advising.php#cic_adv_formats`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - option `cic_adv`: `length`, `adviser`, `illinois`, `backup`, `lead`, `window`
- Assumes:
  - Only open times leave the server, each as `{ ts, label, open }`; the route adds `Cache-Control: no-store`.

Known quirks:

- **comment-mismatch, open** (`spec03-confirmed-time-withheld-comment-unchecked`, found batch 8b (Checking & shipping: the end-to-end test specs)): Spec 03's comment "the time is no longer offered to the next student" doesn't match the step under it. That step only opens the confirm link again and expects "Already confirmed".

  The last step of "an advising request is held, then confirmed from the adviser's email" never reads the open times (`/ci/v1/advising`, which cic_adv_public answers, or the `.slot` buttons). So nothing here checks that a confirmed time is withheld from the next student. The note is anchored to cic_adv_public, the function that would withhold the time, because the spec has no named unit.

  Evidence: tests/e2e/specs/03-forms.spec.js:43 `// the time is no longer offered to the next student`, then :44-45 `page.goto(link)` / `toContainText(/Already confirmed|already confirmed/)`

## `cic_adv_req`

- Id: `careers-industry-core/inc/advising.php#cic_adv_req`
- Page: `/codebase/careers-industry-core/inc/advising/requests/#fn-cic_adv_req` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/requests.mdx`)

Reads one request and hands back all its details as one array, or nothing if there is no such request.

- Runs when:
  - hook `template_redirect`: the signed Confirm, Decline and Cancel links (`?cic_adv=`), from the anonymous function in this file
  - rest `POST /ci/v1/advising/request`: from the route callback, for the answer
  - rest `POST /ci/v1/me/advising/cancel`: from the route callback in `careers-industry-core/inc/accounts/manage.php`
  - rest `POST /ci/v1/me/advising/move`: from the route callback in `careers-industry-core/inc/accounts/manage.php`
- Called by:
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_advising`
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
  - `careers-industry-core/inc/advising.php#cic_adv_expire_pending`
  - `careers-industry-core/inc/advising.php#cic_adv_link`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_new`
  - `careers-industry-core/inc/advising.php#cic_adv_set_status_locked`
- Reads:
  - post `ci_adv_request`
  - post-meta `ci_type`
  - post-meta `ci_start`
  - post-meta `ci_end`
  - post-meta `ci_status`
  - post-meta `ci_name`
  - post-meta `ci_email`
  - post-meta `ci_org`
  - post-meta `ci_major`
  - post-meta `ci_year`
  - post-meta `ci_topic`
  - post-meta `ci_format`
  - post-meta `ci_notes`
  - post-meta `ci_created`
  - post-meta `ci_seq`
  - post-meta `ci_reply`
- Assumes:
  - Returns null for a missing post or one of another type.

## `cic_adv_when`

- Id: `careers-industry-core/inc/advising.php#cic_adv_when`
- Page: `/codebase/careers-industry-core/inc/advising/requests/#fn-cic_adv_when` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/requests.mdx`)

Writes a request's day and time in words, with its time zone: "Tuesday, December 1, 9–9:30 am (Central)".

- Runs when:
  - rest `POST /ci/v1/advising/request`: from the route callback, for the answer
  - rest `POST /ci/v1/me/advising/cancel`: from the route callback in `careers-industry-core/inc/accounts/manage.php`
  - rest `POST /ci/v1/me/advising/move`: from the route callback in `careers-industry-core/inc/accounts/manage.php`
  - test `dev/checks.php`: reads its source: the zone's name comes from `cic_adv_tz_label`
- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_tz`
  - `careers-industry-core/inc/advising.php#cic_adv_tz_label`
- Called by:
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`
  - `careers-industry-core/inc/accounts/rest.php#cic_me_advising`
  - `careers-industry-core/inc/advising.php#cic_adv_details_html`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_vars`

## `cic_adv_tz_label`

- Id: `careers-industry-core/inc/advising.php#cic_adv_tz_label`
- Page: `/codebase/careers-industry-core/inc/advising/requests/#fn-cic_adv_tz_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/requests.mdx`)

Turns a time zone's name into words for a person: "Central" for America/Chicago, "Kuala Lumpur time" for Asia/Kuala_Lumpur.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_when`
- Assumes:
  - PURE. Five US zones get their usual names; a name with no `/` is used as is; any other gives its city and " time".

## `cic_adv_link`

- Id: `careers-industry-core/inc/advising.php#cic_adv_link`
- Page: `/codebase/careers-industry-core/inc/advising/requests/#fn-cic_adv_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/requests.mdx`)

Makes a signed link for an email: Confirm or Decline for the adviser, Cancel for the person who booked.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_req`
  - `careers-industry-core/inc/helpers.php#cic_sign`
- Called by:
  - `careers-industry-core/inc/accounts/dashboard.php#cic_dash_advising`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_confirmed`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_new`
- Reads:
  - post-meta `ci_created`: through `cic_adv_req`
- Assumes:
  - The signed text is `action|id|created`, the same the `template_redirect` check verifies; its docblock's `$who = adviser | student` is out of date.

Known quirks:

- **comment-mismatch, open** (`adv-link-docblock-names-who`, found batch 4 (rest of the plugin)): cic_adv_link's docblock says "$who = adviser | student", but the function has no $who argument. Its second argument is $action (confirm, decline or cancel).

  Evidence: advising.php:526-527 "/** Signed action link. $who = adviser | student. */ function cic_adv_link( $id, $action )".
- **question, open** (`spec03-forged-advising-link-never-reaches-signature`, found batch 8b (Checking & shipping: the end-to-end test specs)): Spec 03's "a forged advising link is refused" never reaches the signature check. It asks for request 1, which isn't an advising request, so the 403 comes from cic_adv_req finding nothing.

  The test asks for `/?cic_adv=confirm&r=1&s=forged`. The template_redirect handler in careers-industry-core/inc/advising.php runs `$r = cic_adv_req( $id )` and refuses with 403 when `! $r || ! in_array( $action, … ) || ! cic_verify( … )`. On the test site, post 1 is WordPress's first post, not a `ci_adv_request`, so `cic_adv_req( 1 )` returns null and the condition is true before `cic_verify` runs. The test would still pass if the signature check were removed. A stronger test would tamper with the `s` of a real link from the adviser's email, as spec 08 does for resume links. The note is anchored to cic_adv_link because the spec has no named unit and cic_adv_link makes the signature the test means to check.

  Evidence: tests/e2e/specs/03-forms.spec.js:49 `request.get('/?cic_adv=confirm&r=1&s=forged')`; careers-industry-core/inc/advising.php:1462-1463 (`$r = cic_adv_req( $id ); if ( ! $r || … || ! cic_verify(…) )`); cic_adv_req returns null unless post_type is ci_adv_request (advising.php:481-485)

## `cic_adv_create`

- Id: `careers-industry-core/inc/advising.php#cic_adv_create`
- Page: `/codebase/careers-industry-core/inc/advising/requests/#fn-cic_adv_create` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/requests.mdx`)

Holds a new request: under a lock for the whole site, it checks the time is still open and saves the request. Then, with the lock released, it sends the two emails.

- Runs when:
  - rest `POST /ci/v1/advising/request`: from the route callback
  - rest `POST /ci/v1/me/advising/move`: from the route callback in `careers-industry-core/inc/accounts/manage.php`
  - test `dev/checks.php`: reads its source: the emails go after the lock is released
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/advising.php#cic_adv_create_locked`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_new`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - other `lock adv_book`: site-wide booking lock through `cic_lock`, waiting up to 10 seconds
- Sends:
  - response `WP_Error cic_busy (503)`: when the lock can't be had

## `cic_adv_past_release`

- Id: `careers-industry-core/inc/advising.php#cic_adv_past_release`
- Page: `/codebase/careers-industry-core/inc/advising/requests/#fn-cic_adv_past_release` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/requests.mdx`)

Says whether a pending request should be let go: nobody has answered it for the expiry hours, or its time is within the release hours.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_expire_pending`
  - `careers-industry-core/inc/advising.php#cic_adv_holds`
  - `careers-industry-core/inc/advising.php#cic_adv_open_for`
- Assumes:
  - PURE. Past release when now is more than `expiry` hours after creation, or less than `release` hours before the start.

## `cic_adv_open_for`

- Id: `careers-industry-core/inc/advising.php#cic_adv_open_for`
- Page: `/codebase/careers-industry-core/inc/advising/requests/#fn-cic_adv_open_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/requests.mdx`)

Lists an email address's waiting requests: pending ones not yet past their release.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/advising.php#cic_adv_past_release`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_create_locked`
- Reads:
  - post `ci_adv_request`
  - post-meta `ci_email`
  - post-meta `ci_status`
  - post-meta `ci_created`
  - post-meta `ci_start`
- Assumes:
  - Only `pending` requests count: a confirmed appointment doesn't stop another booking.

## `cic_adv_create_locked`

- Id: `careers-industry-core/inc/advising.php#cic_adv_create_locked`
- Page: `/codebase/careers-industry-core/inc/advising/requests/#fn-cic_adv_create_locked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/requests.mdx`)

The checks and the saving for a new request, run while `cic_adv_create` holds the lock: one waiting request per email, the calendar was read, the time is offered and still open. Then it saves the request as pending.

- Runs when:
  - test `dev/checks.php`: reads its source: one-open check before `wp_insert_post`, no `cic_adv_mail_` call, `ci_user` saved when signed in
- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/advising.php#cic_adv_open_for`
  - `careers-industry-core/inc/advising.php#cic_adv_slots`
  - `careers-industry-core/inc/advising.php#cic_adv_tz`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_create`
- Writes:
  - post `ci_adv_request`: private, titled with the name and time ("Meeting: " first for a meeting)
  - post-meta `ci_start`
  - post-meta `ci_end`
  - post-meta `ci_status`
  - post-meta `ci_created`
  - post-meta `ci_seq`
  - post-meta `ci_type`
  - post-meta `ci_name`
  - post-meta `ci_email`
  - post-meta `ci_org`
  - post-meta `ci_major`
  - post-meta `ci_year`
  - post-meta `ci_topic`
  - post-meta `ci_format`
  - post-meta `ci_notes`
  - post-meta `ci_user`: only when someone is signed in
- Sends:
  - response `WP_Error cic_dupe (409)`
  - response `WP_Error cic_slot (409 or 503)`
- Assumes:
  - The caller holds the `adv_book` lock.
  - `topic` and `format` were checked against the lists by the caller; here they are only cleaned.
  - It reads the settings (`cic_adv_opts`) but never uses them.

Known quirks:

- **dead-code, open** (`adv-create-locked-unused-opts`, found batch 4 (rest of the plugin)): cic_adv_create_locked reads the settings into $o with cic_adv_opts() and never uses them.

  Evidence: advising.php:589 `$o  = cic_adv_opts();`; no later use of $o in :590-648.

## `cic_adv_set_status`

- Id: `careers-industry-core/inc/advising.php#cic_adv_set_status`
- Page: `/codebase/careers-industry-core/inc/advising/requests/#fn-cic_adv_set_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/requests.mdx`)

Changes a request's status, under a lock for that request, so an adviser confirming and a student cancelling at the same moment can't both succeed.

- Runs when:
  - hook `template_redirect`: the signed Confirm, Decline and Cancel links (`?cic_adv=`), from the anonymous function in this file
  - admin `admin_init: Confirm, Decline or Cancel (`cic_adv_act`)`: from the anonymous function in this file that answers the Advising screen's buttons
  - rest `POST /ci/v1/me/advising/cancel`: from the route callback in `careers-industry-core/inc/accounts/manage.php`
  - rest `POST /ci/v1/me/advising/move`: from the route callback in `careers-industry-core/inc/accounts/manage.php`
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/advising.php#cic_adv_set_status_locked`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_expire_pending`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Writes:
  - other `lock adv_req_<id>`: per-request lock, waiting up to 10 seconds
  - other `object cache post_meta/<id>`: `wp_cache_delete`, so the status is read fresh
- Assumes:
  - The emails for the change are sent while the lock is held.

## `cic_adv_set_status_locked`

- Id: `careers-industry-core/inc/advising.php#cic_adv_set_status_locked`
- Page: `/codebase/careers-industry-core/inc/advising/requests/#fn-cic_adv_set_status_locked` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/requests.mdx`)

Checks the change is allowed from the request's current status, saves it, and sends the emails for it.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_req`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_confirmed`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_declined`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_expired`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_cancelled`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_set_status`
- Reads:
  - post-meta `ci_status`: through `cic_adv_req`
- Writes:
  - post-meta `ci_status`
  - post-meta `ci_decided`
  - post-meta `ci_reply`: only when a note is given
- Assumes:
  - Allowed: confirmed, declined and expired from pending; cancelled from pending or confirmed. Any other status is refused.

Known quirks:

- **bug, open** (`adv-confirm-after-release-double-books`, found batch 4 (rest of the plugin)): A pending request that is past its release, but that cic_adv_expire_pending has not yet marked expired, can still be confirmed, even though its time may already have been given to another student.

  `cic_adv_set_status_locked` allows `confirmed` from any `pending` request and never asks `cic_adv_past_release`. But `cic_adv_holds` stops counting a pending request as soon as it is past its release, so `cic_adv_slots` can offer that time as open again. That happens when the request was released by the expiry hours (48 to start with) and its start is still past the lead time. Another student can then book it. Only `cic_adv_expire_pending` changes the status to `expired`. It runs from the `cic_cron_advising` job every 5 minutes (WordPress cron, which runs only when someone visits) and when staff open an Advising screen (through `cic_adv_expire_pending_throttled`, at most once a minute). The Confirm link from the email (the `template_redirect` handler) doesn't run it first. Neither do the Confirm button on the Requests and open times tab (the `admin_init` handler for `cic_adv_act`) or the Confirm links on a staff member's Advising & inquiries account tab (built by `cic_dash_advising`, which lists every pending request still to come). An adviser who presses Confirm in that gap confirms an appointment whose time may already be held by someone else, giving two overlapping appointments. They can also confirm one that is inside the release hours before its start.

  Evidence: advising.php: in `cic_adv_set_status_locked`, `'confirmed' => [ 'pending' ]` with no release check. `cic_adv_holds` has `if ( 'pending' === $status && cic_adv_past_release( ... ) ) { continue; }`. Expiry runs only from the `cic_cron_advising` hook (careers-industry-core.php: `cic_adv_fetch( true ); cic_adv_expire_pending();`) and from `cic_adv_admin_page` (`cic_adv_expire_pending_throttled()`). The template_redirect handler checks only `$r['status'] !== 'pending'` and `$r['start'] < time()` before calling `cic_adv_set_status`. accounts/dashboard.php `cic_dash_advising` adds `cic_adv_link( $id, 'confirm' )` for every pending request whose start is still to come.

## `cic_adv_expire_pending_throttled`

- Id: `careers-industry-core/inc/advising.php#cic_adv_expire_pending_throttled`
- Page: `/codebase/careers-industry-core/inc/advising/requests/#fn-cic_adv_expire_pending_throttled` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/requests.mdx`)

Runs `cic_adv_expire_pending` at most once a minute, outside the background task.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_expire_pending`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
- Reads:
  - transient `cic_adv_expiry_ran`
- Writes:
  - transient `cic_adv_expiry_ran`: one minute

## `cic_adv_expire_pending`

- Id: `careers-industry-core/inc/advising.php#cic_adv_expire_pending`
- Page: `/codebase/careers-industry-core/inc/advising/requests/#fn-cic_adv_expire_pending` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/requests.mdx`)

Marks expired every pending request nobody answered in time, which emails both people. Once a day it also deletes requests whose time is older than the keep-for setting.

- Runs when:
  - cron `cic_cron_advising`: every 5 minutes, from the anonymous function in `careers-industry-core/careers-industry-core.php`
- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/advising.php#cic_adv_req`
  - `careers-industry-core/inc/advising.php#cic_adv_past_release`
  - `careers-industry-core/inc/advising.php#cic_adv_set_status`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_expire_pending_throttled`
- Reads:
  - post `ci_adv_request`
  - post-meta `ci_status`
  - post-meta `ci_start`
  - transient `cic_adv_purged`
  - option `cic_adv`: `expiry`, `release`, `retention`
- Writes:
  - transient `cic_adv_purged`: one day
  - post `ci_adv_request`: up to 200 a day, any status, whose start is more than `retention` days ago, deleted for good
- Assumes:
  - Each expiry emails both people through `cic_adv_set_status`.

## `cic_adv_page`

- Id: `careers-industry-core/inc/advising.php#cic_adv_page`
- Page: `/codebase/careers-industry-core/inc/advising/routes-and-links/#fn-cic_adv_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/routes-and-links.mdx`)

Draws a small page of its own, with the site's name, a heading, some content and a link back, then stops WordPress. The email links use it for every answer.

- Runs when:
  - hook `template_redirect`: the signed Confirm, Decline and Cancel links (`?cic_adv=`), from the anonymous function in this file
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - header `nocache_headers()`: WordPress's no-cache headers, not `cic_no_store`
  - response `status code`: 200, or 403 for an invalid link
  - output `a standalone branded HTML page`: `noindex`; `$body` printed as given
- Assumes:
  - Every caller builds `$body` from escaped parts; it ends the request with `exit`.

Known quirks:

- **security, open** (`adv-link-pages-not-no-store`, found batch 4 (rest of the plugin)): The email-link pages show the person's name, email and notes, usually to someone who isn't signed in. But cic_adv_page sends only nocache_headers(), not cic_no_store(), whose own comment says older supported WordPress (6.6) sends no-store and private only to signed-in users.

  Evidence: advising.php:1512 nocache_headers(); :1468, :1474, :1481, :1487, :1504 pass cic_adv_details_html( $r ); helpers.php:56-67 cic_no_store and its docblock.

## `cic_adv_opts`

- Id: `careers-industry-core/inc/advising.php#cic_adv_opts`
- Page: `/codebase/careers-industry-core/inc/advising/settings/#fn-cic_adv_opts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/settings.mdx`)

Hands back every advising setting: what the adviser saved, with the starting value filled in for anything they didn't.

- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
  - `careers-industry-core/inc/advising.php#cic_adv_blocked_dates`
  - `careers-industry-core/inc/advising.php#cic_adv_create_locked`
  - `careers-industry-core/inc/advising.php#cic_adv_expire_pending`
  - `careers-industry-core/inc/advising.php#cic_adv_fetch`
  - `careers-industry-core/inc/advising.php#cic_adv_formats`
  - `careers-industry-core/inc/advising.php#cic_adv_holds`
  - `careers-industry-core/inc/advising.php#cic_adv_ics`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_cancelled`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_confirmed`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_expired`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_new`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_vars`
  - `careers-industry-core/inc/advising.php#cic_adv_open_for`
  - `careers-industry-core/inc/advising.php#cic_adv_org`
  - `careers-industry-core/inc/advising.php#cic_adv_public`
  - `careers-industry-core/inc/advising.php#cic_adv_self`
  - `careers-industry-core/inc/advising.php#cic_adv_slots`
  - `careers-industry-core/inc/advising.php#cic_adv_topics`
  - `careers-industry-core/inc/advising.php#cic_adv_tz`
  - `careers-industry-core/inc/emails.php#cic_email_settings_page`
  - `careers-industry-core/inc/emails.php#cic_notify_to`
  - `careers-industry/inc/setup.php#ci_front_data`
- Reads:
  - option `cic_adv`
  - option `admin_email`: when `notify` is empty
- Assumes:
  - Saved settings are laid over `CIC_ADV_DEFAULTS` one level deep (`wp_parse_args`): a saved `hours` replaces the whole default `hours`.
  - `dev/checks.php` defines its own stand-in for this function (for `cic_adv_blocked_dates`), so the real one is not tested.

## `cic_adv_tz`

- Id: `careers-industry-core/inc/advising.php#cic_adv_tz`
- Page: `/codebase/careers-industry-core/inc/advising/settings/#fn-cic_adv_tz` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/settings.mdx`)

Hands back the advising time zone, the one in Settings › Advising, America/Chicago unless changed.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_opts`
  - `careers-industry-core/inc/helpers.php#cic_tz`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
  - `careers-industry-core/inc/advising.php#cic_adv_blocked_dates`
  - `careers-industry-core/inc/advising.php#cic_adv_create_locked`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_vars`
  - `careers-industry-core/inc/advising.php#cic_adv_slots`
  - `careers-industry-core/inc/advising.php#cic_adv_when`
- Reads:
  - option `cic_adv`: `tz`, through `cic_adv_opts`
- Assumes:
  - An unknown zone name falls back to America/Chicago inside `cic_tz`.

## `cic_adv_can_book`

- Id: `careers-industry-core/inc/advising.php#cic_adv_can_book`
- Page: `/codebase/careers-industry-core/inc/advising/settings/#fn-cic_adv_can_book` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/settings.mdx`)

Says whether someone may book career advising or a meeting. Students and people who aren't signed in may book career advising. Signed-in employer partners, community partners and alumni may book meetings. Administrators may book both, and faculty neither.

- Runs when:
  - rest `POST /ci/v1/advising/request`: from the route callback, before any other check after the hidden field
- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_user_kind`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_public`
- Reads:
  - user-meta `wp_capabilities`: the account's roles, through `cic_user_kind`
- Assumes:
  - Anything but `meeting` is treated as `advising`.
  - Signed out (uid 0) may book advising, never a meeting; `admin` may book both; `faculty` neither; any other kind (student, pending…) may book advising only.

## `cic_adv_is_meeting`

- Id: `careers-industry-core/inc/advising.php#cic_adv_is_meeting`
- Page: `/codebase/careers-industry-core/inc/advising/settings/#fn-cic_adv_is_meeting` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/settings.mdx`)

Says whether a request is a meeting rather than career advising.

- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_admin_page`
  - `careers-industry-core/inc/advising.php#cic_adv_book_url`
  - `careers-industry-core/inc/advising.php#cic_adv_details_html`
  - `careers-industry-core/inc/advising.php#cic_adv_ek`
  - `careers-industry-core/inc/advising.php#cic_adv_ics`
- Assumes:
  - PURE. Only `type` === `meeting` is a meeting; a missing `type` is advising.

## `cic_adv_ek`

- Id: `careers-industry-core/inc/advising.php#cic_adv_ek`
- Page: `/codebase/careers-industry-core/inc/advising/settings/#fn-cic_adv_ek` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/settings.mdx`)

Picks which email to send for a request: the advising email itself, or for a meeting, the meetings' copy of it.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_is_meeting`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_mail_cancelled`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_confirmed`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_declined`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_expired`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_new`
- Assumes:
  - PURE. `$id` starts with the three letters `adv`; they are swapped for `mtg` for a meeting, and that `mtg_` email must have been defined by the loop in this file.

## `cic_adv_book_url`

- Id: `careers-industry-core/inc/advising.php#cic_adv_book_url`
- Page: `/codebase/careers-industry-core/inc/advising/settings/#fn-cic_adv_book_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/advising/settings.mdx`)

Gives the page to book again from: the Career Advising page, or for a meeting, the Start an Inquiry page at its meeting form.

- Calls:
  - `careers-industry-core/inc/advising.php#cic_adv_is_meeting`
  - `careers-industry/inc/pages.php#ci_page_url`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_mail_declined`
  - `careers-industry-core/inc/advising.php#cic_adv_mail_expired`
- Assumes:
  - Without the theme (`ci_page_url` missing) it gives the home page.
